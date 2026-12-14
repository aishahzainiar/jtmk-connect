<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\EmploymentStatus;
use App\Http\Requests\AttendanceReportFilterRequest;
use App\Http\Requests\AttendanceReportRequest;
use App\Http\Requests\SignAttendanceReportRequest;
use App\Models\AttendanceReport;
use App\Models\AttendanceReportFile;
use App\Models\Staff;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Audit;
use App\Support\DocumentFiles;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Attendance reports: staff upload them, the head of department signs them, and a Super Admin manages and prints them. */
class AttendanceReportController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function index(AttendanceReportFilterRequest $request, Settings $settings): Response
    {
        $user = $request->user() ?? abort(401);
        $seesEvery = $user->can('viewEvery', AttendanceReport::class);
        $isManager = $user->can('attendance.update');
        $reports = $request->reports()->with(['staff', 'files'])->orderByDesc('month')->orderByDesc('id')->paginate(25)->withQueryString();

        return Inertia::render('attendance-reports/index', [
            'filters' => ['search' => $request->validated('search'), 'month' => $request->validated('month'), 'status' => $request->validated('status')],
            'seesEvery' => $seesEvery,
            'isManager' => $isManager,
            'archives' => $user->can('export', AttendanceReport::class) ? $this->archives($request) : null,
            // What stands in the way of signing. Only a Super Admin can solve it.
            'signer' => $isManager ? $this->signer($settings) : null,
            'options' => $isManager || $user->staff?->employment_status === EmploymentStatus::Active ? [
                'staff' => $isManager ? Staff::query()->active()->orderBy('full_name')->get()->map(fn (Staff $staff): array => ['id' => $staff->id, 'name' => $staff->full_name]) : null,
                'month' => now()->format('Y-m'),
            ] : null,
            // What is written under the signature. Only the head of department receives it.
            'stamp' => $user->can('sign', new AttendanceReport) ? [
                'name' => $user->staff?->full_name,
                'position' => (string) $user->staff?->position,
                'department' => $settings->get('department_name'),
                'line' => __('ui.attendance_reports.stamp', ['date' => now()->format('d/m/Y')]),
            ] : null,
            'reports' => $reports->through(fn (AttendanceReport $report): array => [
                'id' => $report->id,
                'staff' => ['id' => $report->staff_id, 'name' => $report->staff->full_name],
                'month' => $report->month,
                'note' => $report->note,
                'uploaded_at' => $report->created_at->toIso8601String(),
                'size' => Number::fileSize($report->currentFile()->size_bytes),
                'signed' => $report->signed_at === null ? null : ['name' => $report->signed_name, 'position' => $report->signed_position, 'at' => $report->signed_at->toIso8601String()],
                // Of the file to sign, or null for everyone who cannot sign it.
                'fingerprint' => $user->can('sign', $report) ? $report->currentFile()->fingerprint : null,
            ]),
        ]);
    }

    public function view(AttendanceReport $report): StreamedResponse
    {
        return DocumentFiles::respond($report->currentFile(), inline: true);
    }

    /** The file as it was uploaded, also after it was signed. */
    public function original(AttendanceReport $report): StreamedResponse
    {
        return DocumentFiles::respond($report->files->where('is_signed', false)->firstOrFail(), inline: false);
    }

    public function download(AttendanceReport $report): StreamedResponse
    {
        return DocumentFiles::respond($report->currentFile(), inline: false);
    }

    public function store(AttendanceReportRequest $request): RedirectResponse
    {
        $report = DB::transaction(function () use ($request): AttendanceReport {
            $report = AttendanceReport::query()->create([...Arr::except($request->validated(), 'file'), 'uploaded_by' => $request->user()?->id]);
            $this->attach($report, $request->file('file'));
            Audit::record(AuditEvent::ReportCreated, $report, new: $this->snapshot($report));
            $this->notifier->reportWaiting($report);

            return $report;
        });

        return $this->done($report, 'created');
    }

    /** A signature belongs to one file of one person and month. When any of these change, it is removed. */
    public function update(AttendanceReportRequest $request, AttendanceReport $report): RedirectResponse
    {
        $wasSigned = DB::transaction(function () use ($request, $report): bool {
            $before = $this->snapshot($report);
            $file = $request->file('file');
            $report->fill(Arr::except($request->validated(), 'file'));
            $isOther = $file instanceof UploadedFile || $report->isDirty(['staff_id', 'month']);
            $wasSigned = $isOther && $report->isSigned();

            if ($isOther) {
                $report->fill(['signed_by' => null, 'signed_name' => null, 'signed_position' => null, 'signed_at' => null]);
                $report->files()->where('is_signed', true)->delete();
            }

            $report->save();

            if ($file instanceof UploadedFile) {
                $this->attach($report, $file);
            }

            $after = $this->snapshot($report->unsetRelations());
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::ReportUpdated, $report, Arr::only($before, $changed), Arr::only($after, $changed));
            }

            if ($isOther) {
                $this->notifier->reportWaiting($report);
            }

            return $wasSigned;
        });

        return $this->done($report, $wasSigned ? 'updated_unsigned' : 'updated');
    }

    public function sign(SignAttendanceReportRequest $request, AttendanceReport $report): RedirectResponse
    {
        $user = $request->user() ?? abort(401);

        $report = DB::transaction(function () use ($request, $report, $user): AttendanceReport {
            // Another tab may have signed it, or a Super Admin may have replaced the file, in the meantime.
            $report = AttendanceReport::query()->lockForUpdate()->findOrFail($report->id);
            Gate::authorize('sign', $report);

            if (! hash_equals($report->currentFile()->fingerprint, $request->string('fingerprint')->value())) {
                throw ValidationException::withMessages(['file' => __('ui.attendance_reports.changed')]);
            }

            $report->update([
                'signed_by' => $user->id,
                'signed_name' => $user->staff?->full_name,
                'signed_position' => $user->staff?->position,
                'signed_at' => now(),
            ]);
            $this->attach($report, $request->file('file'), isSigned: true);
            Audit::record(AuditEvent::ReportSigned, $report, new: ['report_signed_by' => $report->signed_name, 'report_fingerprint' => $report->currentFile()->fingerprint]);
            $this->notifier->reportSigned($report);

            return $report;
        });

        return $this->done($report, 'signed_done');
    }

    public function destroy(AttendanceReport $report): RedirectResponse
    {
        DB::transaction(function () use ($report): void {
            $report->delete();
            Audit::record(AuditEvent::ReportDeleted, $report);
            $this->notifier->reportDeleted($report);
        });

        return $this->done($report, 'deleted');
    }

    /**
     * What can be downloaded at once, for the reports in the list and not only for this page of it.
     *
     * @return list<array{kind: string, count: int, is_too_large: bool}>
     */
    private function archives(AttendanceReportFilterRequest $request): array
    {
        return array_map(function (string $kind) use ($request): array {
            $files = AttendanceReportFile::query()->where('is_signed', $kind === 'signed')->whereIn('attendance_report_id', $request->reports()->select('id'));

            return ['kind' => $kind, 'count' => $files->count(), 'is_too_large' => $files->sum('size_bytes') > AttendanceReportArchiveController::MAX_BYTES];
        }, ['uploaded', 'signed']);
    }

    private function attach(AttendanceReport $report, UploadedFile $file, bool $isSigned = false): void
    {
        $record = $report->files()->updateOrCreate(['is_signed' => $isSigned], [
            'original_name' => $report->fileName($isSigned),
            'mime_type' => 'application/pdf',
            'size_bytes' => (int) $file->getSize(),
            'fingerprint' => (string) hash_file('sha256', $file->getRealPath()),
        ]);
        DocumentFiles::put($record, $file);
        $report->unsetRelation('files');
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(AttendanceReport $report): array
    {
        return [
            'report_staff' => $report->staff->full_name,
            'report_month' => $report->month,
            'report_note' => $report->note,
            'report_signed_by' => $report->signed_name,
            'report_fingerprint' => $report->currentFile()->fingerprint,
        ];
    }

    /**
     * @return array{name: string|null, has_account: bool}
     */
    private function signer(Settings $settings): array
    {
        $head = Staff::query()->active()->whereKey($settings->get('head_staff_id'))->first();

        return [
            'name' => $head?->full_name,
            'has_account' => $head !== null && User::query()->where('staff_id', $head->id)->where('is_active', true)->exists(),
        ];
    }

    private function done(AttendanceReport $report, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("ui.attendance_reports.{$message}", ['name' => $report->label()])]);

        return back(fallback: route('attendance-reports.index'));
    }
}
