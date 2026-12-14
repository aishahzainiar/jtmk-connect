<?php

namespace App\Http\Requests\ActionPlans;

use App\Enums\EmploymentStatus;
use App\Models\ActionPlan;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/** Everything about a program, for a Super Admin. */
class ActionPlanRequest extends ActionPlanProgressRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $plan = $this->route('plan');
        // Somebody who left can stay on a program of the past.
        $current = $plan instanceof ActionPlan ? $plan->staff->modelKeys() : [];

        return [
            ...parent::rules(),
            'title' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before:2100-01-01'],
            'session' => ['nullable', 'string', 'max:100'],
            'committee' => ['nullable', 'string', 'max:255'],
            'kpi' => ['nullable', 'string', 'max:255'],
            'budget' => ['nullable', 'string', 'max:255'],
            'needs_proposal' => ['nullable', 'boolean'],
            'needs_report' => ['nullable', 'boolean'],
            'staff_ids' => ['nullable', 'array', 'max:50'],
            'staff_ids.*' => ['integer', 'distinct', Rule::exists('staff', 'id')->where(fn (Builder $q) => $q->where(fn (Builder $inner) => $inner
                ->where(fn (Builder $active) => $active->where('employment_status', EmploymentStatus::Active->value)->whereNull('deleted_at'))
                ->orWhereIn('id', $current)))],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(?ActionPlan $plan = null): array
    {
        return [
            ...Arr::only($this->validated(), ['title', 'start_date', 'session', 'committee', 'kpi', 'budget']),
            'end_date' => $this->validated('end_date') ?? $this->validated('start_date'),
            'needs_proposal' => $this->boolean('needs_proposal'),
            'needs_report' => $this->boolean('needs_report'),
            ...$this->progress($plan),
        ];
    }

    /**
     * @return list<int>
     */
    public function staffIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('staff_ids') ?? []));
    }
}
