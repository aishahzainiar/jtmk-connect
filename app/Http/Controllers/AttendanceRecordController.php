<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\RecordStatus;
use App\Http\Requests\Attendance\AttendanceRecordRequest;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use App\Services\Attendance\RecordClashes;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Everyone may add their own record, and a Super Admin verifies it. Until then it is not shown to others.
 * The list itself is shown by AttendanceController.
 */
class AttendanceRecordController extends Controller
{
    public function __construct(
        private readonly RecordClashes $clashes,
        private readonly Notifier $notifier,
    ) {}

    public function store(AttendanceRecordRequest $request): RedirectResponse
    {
        // What a Super Admin adds needs nobody else to check it.
        $isVerified = $request->user()?->can('attendance.verify') ?? false;

        $record = DB::transaction(function () use ($request, $isVerified): AttendanceRecord {
            $this->lock($request->staffId());
            $record = new AttendanceRecord([
                ...$request->details(), 'staff_id' => $request->staffId(), 'created_by' => $request->user()?->id,
                'status' => RecordStatus::Pending, ...($isVerified ? $this->verified($request) : []),
            ]);
            $this->check($record);
            $record->save();
            Audit::record(AuditEvent::AttendanceCreated, $record, new: $this->snapshot($record));

            if (! $isVerified) {
                $this->notifier->attendanceWaiting($record);
            }

            return $record;
        });

        return $this->saved($record, $isVerified ? 'ui.attendance.created' : 'ui.attendance.created_waiting');
    }

    public function update(AttendanceRecordRequest $request, AttendanceRecord $record): RedirectResponse
    {
        DB::transaction(function () use ($request, $record): void {
            $this->lock($record->staff_id);
            $before = $this->snapshot($record->refresh());
            $record->fill($request->details())->unsetRelation('category');
            $this->check($record);
            $record->save();
            $after = $this->snapshot($record);
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::AttendanceUpdated, $record, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });

        return $this->saved($record, 'ui.attendance.updated');
    }

    public function verify(Request $request, AttendanceRecord $record): RedirectResponse
    {
        DB::transaction(function () use ($request, $record): void {
            $this->lock($record->staff_id);
            // Another Super Admin may have decided in the meantime.
            Gate::authorize('verify', $record->refresh());
            $record->fill($this->verified($request));
            $this->check($record);
            $record->save();
            Audit::record(AuditEvent::AttendanceVerified, $record, new: $this->snapshot($record));
            $this->notifier->attendanceVerified($record);
        });

        return $this->saved($record, 'ui.attendance.verified');
    }

    public function destroy(AttendanceRecord $record): RedirectResponse
    {
        DB::transaction(function () use ($record): void {
            $this->lock($record->staff_id);
            // Only marked as deleted: the row stays in the database.
            $record->refresh()->delete();
            Audit::record(AuditEvent::AttendanceDeleted, $record, old: $this->snapshot($record));
            $this->notifier->attendanceDeleted($record);
        });

        return $this->saved($record, 'ui.attendance.deleted');
    }

    /** One change at a time for each person, so that the overlap rules see every record. */
    private function lock(int $staffId): void
    {
        Staff::query()->withTrashed()->whereKey($staffId)->lockForUpdate()->firstOrFail();
    }

    private function check(AttendanceRecord $record): void
    {
        $this->clashes->refuseDuplicate($record);

        if ($record->status === RecordStatus::Confirmed) {
            $this->clashes->refuseClash($record);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function verified(Request $request): array
    {
        return ['status' => RecordStatus::Confirmed, 'verified_by' => $request->user()?->id, 'verified_at' => now()];
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(AttendanceRecord $record): array
    {
        return [
            'attendance_category' => $record->category->name,
            'attendance_start' => $record->start_date->toDateString(),
            'attendance_end' => $record->end_date->toDateString(),
            'attendance_time' => $record->start_time === null ? null : substr($record->start_time, 0, 5).'–'.substr((string) $record->end_time, 0, 5),
            'attendance_details' => $record->details,
        ];
    }

    private function saved(AttendanceRecord $record, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['name' => $record->staff->full_name])]);

        return back(fallback: route('attendance.index'));
    }
}
