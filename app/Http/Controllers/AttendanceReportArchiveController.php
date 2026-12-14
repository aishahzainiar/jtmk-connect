<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Http\Requests\AttendanceReportFilterRequest;
use App\Models\AttendanceReportFile;
use App\Support\Audit;
use App\Support\DocumentFiles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/** All the files of the reports in the list at once: those that staff uploaded, or those that the head of department signed. */
class AttendanceReportArchiveController extends Controller
{
    /** More than this takes longer than the web server waits. */
    public const int MAX_BYTES = 200 * 1024 * 1024;

    public function __invoke(AttendanceReportFilterRequest $request, string $kind): BinaryFileResponse
    {
        $isSigned = $kind === 'signed';
        $files = AttendanceReportFile::query()->where('is_signed', $isSigned)
            ->whereIn('attendance_report_id', $request->reports()->select('id'))
            ->with('report.staff')->orderBy('id')->get();
        abort_if($files->isEmpty(), 404);
        abort_if($files->sum('size_bytes') > self::MAX_BYTES, 413);

        $this->clean();
        $folder = self::folder().'/'.Str::uuid();
        File::ensureDirectoryExists($folder);

        try {
            $path = $this->pack($files->all(), $folder);
        } finally {
            File::deleteDirectory($folder);
        }

        $month = $request->validated('month');
        Audit::record(AuditEvent::ReportsDownloaded, new: array_filter([
            'report_kind' => __("ui.attendance_reports.archive.{$kind}"), 'report_month' => $month, 'report_count' => $files->count(),
        ]));

        return response()->download($path, implode(' ', array_filter(['Laporan Kehadiran', $month, $isSigned ? '(ditandatangani)' : '(fail staf)'])).'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    private static function folder(): string
    {
        return storage_path('app/private/archives');
    }

    /** An archive goes away after it was sent, but stays when the connection broke. */
    private function clean(): void
    {
        foreach (File::glob(self::folder().'/*.zip') as $path) {
            if (File::lastModified($path) < time() - 3600) {
                File::delete($path);
            }
        }
    }

    /**
     * From files on the disk, so that many reports do not fill the memory.
     *
     * @param  array<AttendanceReportFile>  $files
     */
    private function pack(array $files, string $folder): string
    {
        $path = "{$folder}.zip";
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('The archive cannot be made.');
        }

        foreach ($files as $file) {
            DocumentFiles::save($file, "{$folder}/{$file->id}");
            $name = $file->report->fileName($file->is_signed);
            // Two people can have the same name.
            $name = $zip->locateName($name) === false ? $name : Str::replaceLast('.pdf', " {$file->id}.pdf", $name);
            $zip->addFile("{$folder}/{$file->id}", $name);
            // A PDF is compressed already.
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }

        return $zip->close() ? $path : throw new RuntimeException('The archive cannot be saved.');
    }
}
