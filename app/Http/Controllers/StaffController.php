<?php

namespace App\Http\Controllers;

use App\Actions\Staff\CreateStaff;
use App\Enums\EmploymentStatus;
use App\Http\Requests\Staff\StoreStaffRequest;
use App\Models\Staff;
use App\Models\Unit;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'integer'],
            'designation' => ['nullable', 'string', 'max:255'],
        ]);
        $isManager = $request->user()?->can('staff.update') ?? false;
        $search = $filters['search'] ?? null;

        // Staff who left or transferred are visible to administrators only.
        $base = fn () => Staff::query()->unless($isManager, fn ($q) => $q->active());

        $staff = $base()->with(['unit', 'user'])
            ->when($search, fn ($q) => $q->where(fn ($inner) => $inner
                ->where('full_name', 'like', Sql::contains((string) $search))
                ->orWhere('staff_no', 'like', Sql::contains((string) $search))))
            ->when($filters['unit'] ?? null, fn ($q, $unit) => $q->where('unit_id', $unit))
            ->when($filters['designation'] ?? null, fn ($q, $designation) => $q->where('designation', $designation))
            ->orderBy('full_name')->orderBy('id')
            ->paginate(20)->withQueryString()
            ->through(fn (Staff $person): array => [
                'staff_no' => $person->staff_no,
                'full_name' => $person->full_name,
                'designation' => $person->designation,
                'position' => $person->position,
                'unit' => $person->unit->name,
                'email' => $person->email,
                'phone' => $person->phone,
                ...($isManager ? [
                    'employment_status' => $person->employment_status->value,
                    'account' => $person->user === null ? 'none' : ($person->user->is_active ? 'active' : 'inactive'),
                ] : []),
            ]);

        return Inertia::render('staff/index', [
            'filters' => ['search' => $search, 'unit' => $filters['unit'] ?? null, 'designation' => $filters['designation'] ?? null],
            'units' => Unit::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'designations' => $base()->distinct()->orderBy('designation')->pluck('designation'),
            'isManager' => $isManager,
            'canCreate' => $request->user()?->can('create', Staff::class) ?? false,
            'statuses' => array_column(EmploymentStatus::cases(), 'value'),
            'staff' => $staff,
        ]);
    }

    public function store(StoreStaffRequest $request, CreateStaff $action): RedirectResponse
    {
        $staff = $action->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('ui.staff.created', ['name' => $staff->full_name])]);

        return back(fallback: route('staff.index'));
    }
}
