<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\PlanDocumentKind;
use App\Enums\PlanDocumentStatus;
use App\Http\Requests\ActionPlans\PlanDocumentRequest;
use App\Models\ActionPlan;
use App\Models\ActionPlanDocument;
use App\Services\Notifier;
use App\Support\Audit;
use App\Support\DocumentFiles;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The proposal and the report of a program: the people in charge send them, and a Super Admin verifies them. */
class ActionPlanDocumentController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function show(ActionPlan $plan, PlanDocumentKind $kind): StreamedResponse
    {
        $document = $plan->document($kind) ?? abort(404);

        return DocumentFiles::respond($document, inline: DocumentFiles::isViewable($document));
    }

    /** A new file replaces the old one, until it is verified. */
    public function store(PlanDocumentRequest $request, ActionPlan $plan, PlanDocumentKind $kind): RedirectResponse
    {
        $file = $request->file('file');

        return $this->change($plan, $kind, 'document_sent', function (ActionPlan $plan, ?ActionPlanDocument $old) use ($request, $kind, $file): void {
            $problem = match (true) {
                $old?->status === PlanDocumentStatus::Verified => 'already_verified',
                ! $plan->needs($kind) => 'not_needed',
                default => null,
            };

            if ($problem !== null) {
                throw ValidationException::withMessages(['file' => __("ui.action_plans.{$problem}")]);
            }

            $document = $plan->documents()->updateOrCreate(['kind' => $kind], [
                ...Arr::except(DocumentFiles::describe($file), 'stored_path'),
                'status' => PlanDocumentStatus::Submitted, 'version' => ($old->version ?? 0) + 1, 'return_note' => null,
                'uploaded_by' => $request->user()?->id, 'uploaded_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null,
            ]);
            DocumentFiles::put($document, $file);
            Audit::record(AuditEvent::PlanDocumentSubmitted, $plan, new: ['plan_document' => $kind->label(), 'plan_file' => $document->original_name]);
            $this->notifier->planSubmitted($plan, $kind);
        });
    }

    public function verify(Request $request, ActionPlan $plan, PlanDocumentKind $kind): RedirectResponse
    {
        $request->validate(['version' => ['required', 'integer']]);

        return $this->change($plan, $kind, 'document_verified', function (ActionPlan $plan, ?ActionPlanDocument $document) use ($request, $kind): void {
            $this->review($request, $document, PlanDocumentStatus::Verified);
            Audit::record(AuditEvent::PlanDocumentVerified, $plan, new: ['plan_document' => $kind->label()]);
            $this->notifier->planReviewed($plan, $kind, isVerified: true);
        });
    }

    /** Asks for a better file. This also undoes a verification that was a mistake. */
    public function sendBack(Request $request, ActionPlan $plan, PlanDocumentKind $kind): RedirectResponse
    {
        $request->validate(
            ['version' => ['required', 'integer'], 'return_note' => ['required', 'string', 'max:500']],
            ['return_note.required' => __('ui.action_plans.reason_required')],
        );

        return $this->change($plan, $kind, 'document_returned', function (ActionPlan $plan, ?ActionPlanDocument $document) use ($request, $kind): void {
            $this->review($request, $document, PlanDocumentStatus::Returned);
            Audit::record(AuditEvent::PlanDocumentReturned, $plan, new: ['plan_document' => $kind->label(), 'plan_note' => $request->input('return_note')]);
            $this->notifier->planReviewed($plan, $kind, isVerified: false);
        });
    }

    /** Whether the printed copy was received. */
    public function hardcopy(Request $request, ActionPlan $plan, PlanDocumentKind $kind): RedirectResponse
    {
        $request->validate(['received' => ['required', 'boolean']]);
        $received = $request->boolean('received');

        return $this->change($plan, $kind, 'hardcopy_saved', function (ActionPlan $plan) use ($kind, $received): void {
            $plan->update([$kind->value.'_hardcopy_at' => $received ? now() : null]);
            Audit::record(AuditEvent::PlanUpdated, $plan, new: ['plan_document' => $kind->label(), 'plan_hardcopy' => __($received ? 'ui.common.yes' : 'ui.common.no')]);
        });
    }

    private function review(Request $request, ?ActionPlanDocument $document, PlanDocumentStatus $status): void
    {
        $from = $status === PlanDocumentStatus::Verified ? [PlanDocumentStatus::Submitted] : [PlanDocumentStatus::Submitted, PlanDocumentStatus::Verified];

        // Another tab decided already, or the file was replaced after this page was opened.
        if ($document === null || ! in_array($document->status, $from, true) || $document->version !== $request->integer('version')) {
            throw ValidationException::withMessages(['version' => __('ui.action_plans.changed')]);
        }

        $document->update([
            'status' => $status,
            'return_note' => $status === PlanDocumentStatus::Returned ? $request->input('return_note') : null,
            'reviewed_by' => $request->user()?->id,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * @param  Closure(ActionPlan, ActionPlanDocument|null): void  $save
     */
    private function change(ActionPlan $plan, PlanDocumentKind $kind, string $message, Closure $save): RedirectResponse
    {
        DB::transaction(function () use ($plan, $kind, $save): void {
            // One change at a time for each program.
            $plan = ActionPlan::query()->lockForUpdate()->findOrFail($plan->id);
            $save($plan, $plan->document($kind));
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => __("ui.action_plans.{$message}", ['document' => $kind->label(), 'title' => $plan->title])]);

        return back(fallback: route('action-plans.index'));
    }
}
