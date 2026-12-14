<?php

namespace App\Models;

use App\Enums\ActionPlanStatus;
use App\Enums\PlanDocumentKind;
use App\Enums\PlanDocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One program in the yearly action plan of the department.
 *
 * @property int $id
 * @property string $title
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property string|null $session
 * @property string|null $committee
 * @property string|null $kpi
 * @property string|null $budget
 * @property ActionPlanStatus $status
 * @property CarbonImmutable|null $postponed_to
 * @property string|null $note
 * @property bool $needs_proposal
 * @property bool $needs_report
 * @property CarbonImmutable|null $proposal_hardcopy_at
 * @property CarbonImmutable|null $report_hardcopy_at
 */
#[Fillable(['title', 'start_date', 'end_date', 'session', 'committee', 'kpi', 'budget', 'status', 'postponed_to', 'note', 'needs_proposal', 'needs_report', 'proposal_hardcopy_at', 'report_hardcopy_at', 'created_by'])]
class ActionPlan extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
            'postponed_to' => 'immutable_date',
            'status' => ActionPlanStatus::class,
            'needs_proposal' => 'boolean',
            'needs_report' => 'boolean',
            'proposal_hardcopy_at' => 'immutable_datetime',
            'report_hardcopy_at' => 'immutable_datetime',
        ];
    }

    /**
     * The people in charge.
     *
     * @return BelongsToMany<Staff, $this>
     */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class)->withTrashed()->orderBy('full_name');
    }

    /** @return HasMany<ActionPlanDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(ActionPlanDocument::class);
    }

    public function document(PlanDocumentKind $kind): ?ActionPlanDocument
    {
        return $this->documents->firstWhere('kind', $kind);
    }

    /** A cancelled program has nothing to send. */
    public function needs(PlanDocumentKind $kind): bool
    {
        return $this->status !== ActionPlanStatus::Cancelled
            && ($kind === PlanDocumentKind::Proposal ? $this->needs_proposal : $this->needs_report);
    }

    public function hardcopyAt(PlanDocumentKind $kind): ?CarbonImmutable
    {
        return $kind === PlanDocumentKind::Proposal ? $this->proposal_hardcopy_at : $this->report_hardcopy_at;
    }

    /** Whether the day of the program is over. A program that waits for a new date is not. */
    public function isOver(): bool
    {
        return match ($this->status) {
            ActionPlanStatus::Done => true,
            ActionPlanStatus::Cancelled => false,
            ActionPlanStatus::Postponed => $this->postponed_to?->isBefore(today()) ?? false,
            ActionPlanStatus::Planned => $this->end_date->isBefore(today()),
        };
    }

    /**
     * What the people in charge have to do now: send a document, or say how the program went.
     *
     * @return list<string>
     */
    public function tasks(): array
    {
        $tasks = [];

        foreach (PlanDocumentKind::cases() as $kind) {
            $status = $this->document($kind)?->status;
            // The report is written after the program.
            $isDue = $kind === PlanDocumentKind::Proposal || $this->isOver();

            if ($this->needs($kind) && ($status === PlanDocumentStatus::Returned || ($status === null && $isDue))) {
                $tasks[] = $kind->value;
            }
        }

        if ($this->isOver() && $this->status !== ActionPlanStatus::Done) {
            $tasks[] = 'status';
        }

        return $tasks;
    }
}
