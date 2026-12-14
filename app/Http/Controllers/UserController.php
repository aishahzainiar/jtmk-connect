<?php

namespace App\Http\Controllers;

use App\Actions\Users\ChangeUserRole;
use App\Actions\Users\ChangeUserStatus;
use App\Actions\Users\CreateUser;
use App\Actions\Users\DeleteUser;
use App\Actions\Users\UpdateUser;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Http\Requests\Users\StoreUserRequest;
use App\Http\Requests\Users\UpdateUserRequest;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Staff;
use App\Models\User;
use App\Support\Audit;
use App\Support\AuditPresenter;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $request->user() ?? abort(401);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(Role::class)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
        $like = Sql::contains($filters['search'] ?? '');
        $role = $filters['role'] ?? null;
        $status = $filters['status'] ?? null;

        return Inertia::render('users/index', [
            'filters' => ['search' => $filters['search'] ?? null, 'role' => $role, 'status' => $status],
            'accountForm' => $actor->can('create', Invitation::class) ? [
                'roles' => Invitation::rolesFor($actor),
                'staff' => Staff::withoutAccount(),
                'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
                'hours' => Invitation::VALID_HOURS,
            ] : null,
            'invitations' => Invitation::query()->waiting()->with(['staff', 'inviter'])->latest('id')->get()
                ->map(fn (Invitation $invitation): array => [
                    'id' => $invitation->id, 'email' => $invitation->email, 'role' => $invitation->role->value,
                    'staff_name' => $invitation->staff?->full_name, 'invited_by' => $invitation->inviter->name,
                    'expires_at' => $invitation->expires_at->format('Y-m-d H:i'), 'is_expired' => $invitation->expires_at->isPast(),
                    'can_manage' => $actor->can('update', $invitation),
                ]),
            'users' => User::query()->with(['roles', 'staff'])
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->when($role, fn ($q) => $q->role($role))
                ->when($status, fn ($q) => $q->where('is_active', $status === 'active'))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()
                ->through(fn (User $user): array => [
                    ...$this->details($user),
                    'can' => ['update' => $actor->can('update', $user), 'role' => $actor->can('changeRole', $user), 'delete' => $actor->can('delete', $user)],
                ]),
        ]);
    }

    public function store(StoreUserRequest $request, CreateUser $action): RedirectResponse
    {
        $user = $action->handle(
            $request->validated('name'),
            $request->validated('email'),
            $request->validated('password'),
            Role::from($request->validated('role')),
            $request->filled('staff_id') ? $request->integer('staff_id') : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.users.created', ['name' => $user->name])]);

        return back(fallback: route('users.index'));
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $action): RedirectResponse
    {
        $action->handle(
            $user,
            $request->validated('name'),
            $request->validated('email'),
            $request->filled('staff_id') ? $request->integer('staff_id') : null,
            $request->filled('role') ? Role::from($request->validated('role')) : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.users.updated', ['name' => $user->name])]);

        return back(fallback: route('users.index'));
    }

    public function destroy(User $user, DeleteUser $action): RedirectResponse
    {
        $action->handle($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.users.deleted', ['name' => $user->name])]);

        return back(fallback: route('users.index'));
    }

    public function show(Request $request, User $user): Response
    {
        $actor = $request->user() ?? abort(401);

        return Inertia::render('users/show', [
            'user' => $this->details($user),
            'can' => [
                'role' => $actor->can('changeRole', $user),
                'status' => $actor->can('changeStatus', $user),
                'staff' => $actor->can('linkStaff', $user),
                'password' => $actor->can('sendPasswordReset', $user),
                'two_factor' => $actor->can('resetTwoFactor', $user),
            ],
            'staff' => $actor->can('linkStaff', $user) ? Staff::withoutAccount($user->staff_id) : [],
            // What this person did, and what was done to their account.
            'activity' => $actor->can('audit.view')
                ? AuditLog::query()->with('causer')
                    ->where(fn ($q) => $q
                        ->where(fn ($by) => $by->where('causer_type', $user->getMorphClass())->where('causer_id', $user->id))
                        ->orWhere(fn ($on) => $on->where('subject_type', $user->getMorphClass())->where('subject_id', $user->id)))
                    ->latest('id')->paginate(15)->through(AuditPresenter::entry(...))
                : null,
        ]);
    }

    public function updateRole(Request $request, User $user, ChangeUserRole $action): RedirectResponse
    {
        $request->validate(['role' => ['required', Rule::enum(Role::class)]]);
        $action->handle($user, Role::from($request->string('role')->toString()));

        return $this->saved($user, 'ui.users.role_saved');
    }

    public function updateStatus(Request $request, User $user, ChangeUserStatus $action): RedirectResponse
    {
        $request->validate(['is_active' => ['required', 'boolean']]);
        $active = $request->boolean('is_active');
        $action->handle($user, $active);

        return $this->saved($user, $active ? 'ui.users.activated' : 'ui.users.deactivated');
    }

    public function updateStaff(Request $request, User $user): RedirectResponse
    {
        $request->validate(['staff_id' => [
            'nullable', 'integer',
            Rule::exists('staff', 'id')->whereNull('deleted_at'),
            Rule::unique(User::class, 'staff_id')->ignore($user->id),
        ]]);

        DB::transaction(function () use ($request, $user): void {
            $old = $user->staff?->full_name;
            $user->forceFill(['staff_id' => $request->filled('staff_id') ? $request->integer('staff_id') : null])->save();

            if ($user->wasChanged('staff_id')) {
                Audit::record(AuditEvent::StaffLinked, $user, ['staff' => $old], ['staff' => $user->load('staff')->staff?->full_name]);
            }
        });

        return $this->saved($user, 'ui.users.staff_saved');
    }

    public function sendPasswordReset(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages(['password' => __($status)]);
        }

        Audit::record(AuditEvent::PasswordResetSent, $user);

        return $this->saved($user, 'ui.users.password_sent');
    }

    public function resetTwoFactor(User $user, DisableTwoFactorAuthentication $disable): RedirectResponse
    {
        // The change is recorded by the listener in AppServiceProvider.
        $disable($user);

        return $this->saved($user, 'ui.users.two_factor_reset');
    }

    /**
     * @return array<string, mixed>
     */
    private function details(User $user): array
    {
        return [
            'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $user->getRoleNames()->first(),
            'staff_id' => $user->staff_id, 'staff_name' => $user->staff?->full_name, 'is_active' => $user->is_active,
            'two_factor' => $user->hasEnabledTwoFactorAuthentication(),
            'last_login_at' => $user->last_login_at?->format('Y-m-d H:i'),
        ];
    }

    private function saved(User $user, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['name' => $user->name])]);

        return to_route('users.show', $user);
    }
}
