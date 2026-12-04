<?php

namespace App\Http\Controllers;

use App\Actions\Users\AcceptInvitation;
use App\Actions\Users\SendInvitation;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Http\Requests\Users\AcceptInvitationRequest;
use App\Http\Requests\Users\StoreInvitationRequest;
use App\Models\Invitation;
use App\Models\Staff;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user() ?? abort(401);

        return Inertia::render('users/invite', [
            'roles' => array_values(array_filter(
                [Role::Staff, Role::Admin, Role::SuperAdmin],
                fn (Role $role): bool => $user->can('create', [Invitation::class, $role]),
            )),
            'staff' => Staff::withoutAccount(),
            'hours' => Invitation::VALID_HOURS,
        ]);
    }

    public function store(StoreInvitationRequest $request, SendInvitation $action): RedirectResponse
    {
        $invitation = $action->handle(
            $request->user() ?? abort(401),
            $request->validated('email'),
            Role::from($request->validated('role')),
            $request->filled('staff_id') ? $request->integer('staff_id') : null,
        );

        return $this->done('ui.users.invitation_sent', $invitation);
    }

    public function resend(Invitation $invitation, SendInvitation $action): RedirectResponse
    {
        $action->again($invitation);

        return $this->done('ui.users.invitation_sent', $invitation);
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        DB::transaction(function () use ($invitation): void {
            $invitation->forceFill(['revoked_at' => now()])->save();
            Audit::record(AuditEvent::InvitationRevoked, $invitation);
        });

        return $this->done('ui.users.invitation_revoked', $invitation);
    }

    /** The page behind the link in the email. */
    public function show(Request $request, string $token): Response
    {
        $invitation = $this->find($request, $token);

        return Inertia::render('auth/accept-invitation', [
            'invitation' => $invitation === null ? null : [
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'name' => $invitation->staff?->full_name,
                'url' => $request->getRequestUri(),
            ],
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function accept(AcceptInvitationRequest $request, string $token, AcceptInvitation $action): RedirectResponse
    {
        $invitation = $this->find($request, $token);

        // Back to the same page, which explains that the link no longer works.
        if ($invitation === null) {
            return redirect($request->getRequestUri());
        }

        $action->handle($invitation, $request->validated('name'), $request->validated('password'));

        return to_route('login')->with('status', __('account.invitation_accepted'));
    }

    private function find(Request $request, string $token): ?Invitation
    {
        return $request->hasValidRelativeSignature()
            ? Invitation::query()->open()->with('staff')->where('token_hash', Invitation::hash($token))->first()
            : null;
    }

    private function done(string $message, Invitation $invitation): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['email' => $invitation->email])]);

        return to_route('users.index');
    }
}
