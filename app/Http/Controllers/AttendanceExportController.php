<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\AttendanceRecord;
use App\Models\Staff;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\MonthlyFigures;
use App\Support\Audit;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;

/** The attendance and movement of one month. The browser makes the PDF from this. */
class AttendanceExportController extends Controller
{
    public function __invoke(AttendanceFilterRequest $request, MonthlyFigures $figures, Settings $settings): JsonResponse
    {
        $user = $request->viewer();
        $viewer = new AttendanceViewer($user, $settings);
        $month = $request->selectedMonth();
        $data = $figures->for($viewer, $month);
        abort_if($data['daily'] === [], 404);

        // The same people and days as in the figures.
        $records = $viewer->restrict(AttendanceRecord::query())
            ->with(['staff', 'category'])
            ->overlapping($month, $month->endOfMonth()->min(CarbonImmutable::today()))
            ->whereIn('staff_id', Staff::query()->active()->select('id'))
            ->orderBy('start_date')->orderBy('id')->get();
        Audit::record(AuditEvent::AttendanceExported, new: ['attendance_month' => $month->format('m/Y')]);

        return response()->json([
            'month' => $month->format('Y-m'),
            'department' => $settings->get('department_name'),
            'made_by' => $user->name,
            'made_at' => now()->toIso8601String(),
            'figures' => $data,
            'staff' => $figures->byStaff($viewer, $month),
            'records' => $records->map(fn (AttendanceRecord $record): array => $viewer->record($record)),
        ]);
    }
}
