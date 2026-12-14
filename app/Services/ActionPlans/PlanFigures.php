<?php

namespace App\Services\ActionPlans;

use App\Enums\ActionPlanStatus;
use App\Enums\PlanDocumentKind;
use App\Enums\PlanDocumentStatus;
use App\Models\ActionPlan;
use App\Models\ActionPlanDocument;
use App\Models\Staff;
use App\Models\User;
use App\Support\DocumentFiles;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;

/** The programs of one year, as the page and the PDF show them. */
class PlanFigures
{
    /**
     * @return Collection<int, ActionPlan>
     */
    public function ofYear(int $year): Collection
    {
        return ActionPlan::query()->with(['staff', 'documents.uploader'])
            ->whereBetween('start_date', ["{$year}-01-01", "{$year}-12-31"])
            ->orderBy('start_date')->orderBy('id')->get()->toBase();
    }

    /**
     * @param  Collection<int, ActionPlan>  $plans
     * @return array<string, mixed>
     */
    public function summary(Collection $plans): array
    {
        return [
            'total' => $plans->count(),
            'statuses' => $this->statuses($plans),
            'months' => $plans->groupBy(fn (ActionPlan $plan): string => $plan->start_date->format('Y-m'))
                ->map(fn (Collection $some, string $month): array => ['month' => $month, 'statuses' => $this->statuses($some)])
                ->values()->all(),
            'documents' => array_map(function (PlanDocumentKind $kind) use ($plans): array {
                $needed = $plans->filter(fn (ActionPlan $plan): bool => $plan->needs($kind));
                $with = fn (PlanDocumentStatus $status): int => $needed->filter(fn (ActionPlan $plan): bool => $plan->document($kind)?->status === $status)->count();

                return [
                    'kind' => $kind->value,
                    'needed' => $needed->count(),
                    'verified' => $with(PlanDocumentStatus::Verified),
                    'submitted' => $with(PlanDocumentStatus::Submitted),
                    'hardcopy' => $needed->filter(fn (ActionPlan $plan): bool => $plan->hardcopyAt($kind) !== null)->count(),
                ];
            }, PlanDocumentKind::cases()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function row(ActionPlan $plan, User $reader): array
    {
        return [
            'id' => $plan->id,
            'title' => $plan->title,
            'start_date' => $plan->start_date->toDateString(),
            'end_date' => $plan->end_date->toDateString(),
            'session' => $plan->session,
            'committee' => $plan->committee,
            'kpi' => $plan->kpi,
            'budget' => $plan->budget,
            'status' => $plan->status->value,
            'postponed_to' => $plan->postponed_to?->toDateString(),
            'note' => $plan->note,
            'staff' => $plan->staff->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name])->all(),
            'needs_proposal' => $plan->needs_proposal,
            'needs_report' => $plan->needs_report,
            'tasks' => $plan->tasks(),
            'can_respond' => $reader->can('respond', $plan),
            'documents' => array_map(fn (PlanDocumentKind $kind): array => [
                'kind' => $kind->value,
                'is_needed' => $plan->needs($kind),
                'has_hardcopy' => $plan->hardcopyAt($kind) !== null,
                'file' => $this->file($plan->document($kind)),
            ], PlanDocumentKind::cases()),
        ];
    }

    /**
     * @param  Collection<int, ActionPlan>  $plans
     * @return array<string, int>
     */
    private function statuses(Collection $plans): array
    {
        $counts = [];

        foreach (ActionPlanStatus::cases() as $status) {
            $counts[$status->value] = $plans->where('status', $status)->count();
        }

        return $counts;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function file(?ActionPlanDocument $document): ?array
    {
        return $document === null ? null : [
            'name' => $document->original_name,
            'size' => Number::fileSize($document->size_bytes),
            'status' => $document->status->value,
            'version' => $document->version,
            'return_note' => $document->return_note,
            'uploaded_by' => $document->uploader?->name,
            'uploaded_at' => $document->uploaded_at->toIso8601String(),
            'opens' => DocumentFiles::isViewable($document),
        ];
    }
}
