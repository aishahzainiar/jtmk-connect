<?php

namespace App\Http\Requests\ActionPlans;

use App\Enums\ActionPlanStatus;
use App\Models\ActionPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** How a program went. The route checks who may say so. */
class ActionPlanProgressRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $needsReason = in_array($this->input('status'), [ActionPlanStatus::Postponed->value, ActionPlanStatus::Cancelled->value], true);

        return [
            'status' => ['required', Rule::enum(ActionPlanStatus::class)],
            // It can be empty while the new date is not known.
            'postponed_to' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'note' => [Rule::requiredIf($needsReason), 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * The columns to save. A program keeps its new date once it is done.
     *
     * @return array<string, mixed>
     */
    public function progress(?ActionPlan $plan = null): array
    {
        $status = ActionPlanStatus::from($this->validated('status'));

        return [
            'status' => $status,
            'note' => $this->validated('note'),
            'postponed_to' => match ($status) {
                ActionPlanStatus::Postponed => $this->validated('postponed_to'),
                ActionPlanStatus::Done => $plan?->postponed_to,
                default => null,
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['note.required' => __('ui.action_plans.note_required')];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'status' => __('ui.common.status'),
            'postponed_to' => __('ui.action_plans.postponed_to'),
            'note' => __('ui.action_plans.note'),
            'title' => __('ui.action_plans.title'),
            'start_date' => __('ui.action_plans.start_date'),
            'end_date' => __('ui.action_plans.end_date'),
            'session' => __('ui.action_plans.session'),
            'committee' => __('ui.action_plans.committee'),
            'kpi' => __('ui.action_plans.kpi'),
            'budget' => __('ui.action_plans.budget'),
            'staff_ids' => __('ui.action_plans.staff'),
            'staff_ids.*' => __('ui.action_plans.staff'),
        ]);
    }
}
