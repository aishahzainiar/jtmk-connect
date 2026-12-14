<?php

namespace App\Http\Controllers;

use App\Enums\ActionPlanStatus;
use App\Enums\AuditEvent;
use App\Enums\PlanDocumentStatus;
use App\Http\Requests\ActionPlans\ActionPlanProgressRequest;
use App\Http\Requests\ActionPlans\ActionPlanRequest;
use App\Models\ActionPlan;
use App\Models\Staff;
use App\Services\ActionPlans\PlanFigures;
use App\Services\Notifier;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The action plan of the department: a Super Admin keeps the list, and the people in charge report on their programs. */
class ActionPlanController extends Controller
{
    public function __construct(private readonly Notifier $notifier, private readonly PlanFigures $figures) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'year' => ['nullable', 'integer', 'between:2000,2099'],
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::enum(ActionPlanStatus::class)],
            'show' => ['nullable', Rule::in(['tasks', 'waiting'])],
        ]);
        $user = $request->user() ?? abort(401);
        $year = (int) ($filters['year'] ?? now()->year);
        $seesEvery = $user->can('viewEvery', ActionPlan::class);
        $isManager = $user->can('create', ActionPlan::class);
        $search = Str::lower($filters['search'] ?? '');

        $all = $this->figures->ofYear($year)->filter(fn (ActionPlan $plan): bool => $user->can('view', $plan));
        $plans = $all
            ->filter(fn (ActionPlan $plan): bool => $search === '' || Str::contains(Str::lower("{$plan->title} {$plan->committee} {$plan->kpi} {$plan->staff->implode('full_name', ' ')}"), $search))
            ->filter(fn (ActionPlan $plan): bool => ! isset($filters['status']) || $plan->status->value === $filters['status'])
            ->filter(fn (ActionPlan $plan): bool => match ($filters['show'] ?? null) {
                'tasks' => $plan->tasks() !== [],
                'waiting' => $plan->documents->contains('status', PlanDocumentStatus::Submitted),
                default => true,
            });

        $first = ActionPlan::query()->min('start_date');
        $last = ActionPlan::query()->max('start_date');

        return Inertia::render('action-plans/index', [
            'filters' => ['year' => (string) $year, 'search' => $filters['search'] ?? null, 'status' => $filters['status'] ?? null, 'show' => $filters['show'] ?? null],
            'years' => range(max($year, now()->year, (int) substr((string) $last, 0, 4)), min($year, now()->year, (int) substr((string) ($first ?? now()->year), 0, 4))),
            'seesEvery' => $seesEvery,
            'isManager' => $isManager,
            'summary' => $seesEvery ? $this->figures->summary($all) : null,
            'staff' => $isManager ? Staff::query()->active()->orderBy('full_name')->get()->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name]) : [],
            'plans' => $plans->map(fn (ActionPlan $plan): array => $this->figures->row($plan, $user))->values(),
        ]);
    }

    /** The browser makes the PDF from this. */
    public function report(Request $request, Settings $settings): JsonResponse
    {
        $year = (int) $request->validate(['year' => ['required', 'integer', 'between:2000,2099']])['year'];
        $user = $request->user() ?? abort(401);
        $plans = $this->figures->ofYear($year);
        Audit::record(AuditEvent::PlanExported, new: ['plan_year' => $year]);

        return response()->json([
            'year' => $year,
            'department' => $settings->get('department_name'),
            'made_by' => $user->name,
            'made_at' => now()->toIso8601String(),
            'summary' => $this->figures->summary($plans),
            'plans' => $plans->map(fn (ActionPlan $plan): array => $this->figures->row($plan, $user))->values(),
        ]);
    }

    public function store(ActionPlanRequest $request): RedirectResponse
    {
        $plan = DB::transaction(function () use ($request): ActionPlan {
            $plan = ActionPlan::query()->create([...$request->details(), 'created_by' => $request->user()?->id]);
            $plan->staff()->sync($request->staffIds());
            Audit::record(AuditEvent::PlanCreated, $plan, new: array_filter($this->snapshot($plan)));
            $this->notifier->planAssigned($plan, $request->staffIds());

            return $plan;
        });

        return $this->done($plan, 'created');
    }

    public function update(ActionPlanRequest $request, ActionPlan $plan): RedirectResponse
    {
        DB::transaction(function () use ($request, $plan): void {
            $before = $this->snapshot($plan);
            $plan->update($request->details($plan));
            $changes = $plan->staff()->sync($request->staffIds());
            $this->log($plan, $before);
            $this->notifier->planLeft($plan, array_values(array_map(intval(...), $changes['detached'])));
            $this->notifier->planAssigned($plan, array_values(array_map(intval(...), $changes['attached'])));
        });

        return $this->done($plan, 'updated');
    }

    /** From the people in charge: it took place, it has a new date, or it was cancelled. */
    public function progress(ActionPlanProgressRequest $request, ActionPlan $plan): RedirectResponse
    {
        DB::transaction(function () use ($request, $plan): void {
            $before = $this->snapshot($plan);
            $plan->update($request->progress($plan));

            if ($this->log($plan, $before)) {
                $this->notifier->planProgress($plan);
            }
        });

        return $this->done($plan, 'updated');
    }

    public function destroy(ActionPlan $plan): RedirectResponse
    {
        DB::transaction(function () use ($plan): void {
            $plan->delete();
            Audit::record(AuditEvent::PlanDeleted, $plan);
            $this->notifier->planDeleted($plan);
        });

        return $this->done($plan, 'deleted');
    }

    /**
     * @param  array<string, string|null>  $before
     * @return bool Whether anything changed
     */
    private function log(ActionPlan $plan, array $before): bool
    {
        $after = $this->snapshot($plan->unsetRelations());
        $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

        if ($changed === []) {
            return false;
        }

        Audit::record(AuditEvent::PlanUpdated, $plan, Arr::only($before, $changed), Arr::only($after, $changed));

        return true;
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(ActionPlan $plan): array
    {
        $yes = fn (bool $value): string => __($value ? 'ui.common.yes' : 'ui.common.no');

        return [
            'plan_title' => $plan->title,
            'plan_date' => $plan->start_date->format('d/m/Y').' - '.$plan->end_date->format('d/m/Y'),
            'plan_session' => $plan->session,
            'plan_committee' => $plan->committee,
            'plan_kpi' => $plan->kpi,
            'plan_budget' => $plan->budget,
            'plan_staff' => $plan->staff->implode('full_name', ', '),
            'plan_status' => __("ui.action_plans.status.{$plan->status->value}"),
            'plan_postponed_to' => $plan->postponed_to?->format('d/m/Y'),
            'plan_note' => $plan->note,
            'plan_needs_proposal' => $yes($plan->needs_proposal),
            'plan_needs_report' => $yes($plan->needs_report),
        ];
    }

    private function done(ActionPlan $plan, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("ui.action_plans.{$message}", ['title' => $plan->title])]);

        return back(fallback: route('action-plans.index'));
    }
}
