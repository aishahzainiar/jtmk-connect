<?php

namespace App\Support;

use App\Models\ActionPlanDocument;
use App\Models\AnnouncementFile;
use App\Models\AttendanceReportFile;
use App\Models\Document;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Keeps uploaded files in the database and sends them back. */
class DocumentFiles
{
    public const int MAX_KILOBYTES = 10240;

    public const array EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png', 'webp', 'zip'];

    /** What a browser shows without running anything inside it. Every other type is only downloaded. */
    private const array VIEWABLE = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'text/plain'];

    private const int CHUNK_BYTES = 512 * 1024;

    /**
     * The columns that describe a file. Only the documents table has a stored_path.
     *
     * @return array<string, string|int>
     */
    public static function describe(UploadedFile $file): array
    {
        $name = preg_replace('/[\/\\\\\x00-\x1F\x7F]+/u', '-', $file->getClientOriginalName()) ?? 'fail';

        return [
            'original_name' => Str::limit(pathinfo($name, PATHINFO_FILENAME), 200, '').'.'.Str::lower($file->getClientOriginalExtension()),
            'stored_path' => 'database/'.Str::uuid(),
            // Read from the contents, so the name of a file cannot lie about what it is.
            'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
            'size_bytes' => (int) $file->getSize(),
        ];
    }

    /** Call this inside a transaction: an old file is replaced. */
    public static function put(Document|AnnouncementFile|AttendanceReportFile|ActionPlanDocument $document, UploadedFile $file): void
    {
        $document->chunks()->delete();
        $handle = fopen($file->getRealPath(), 'rb') ?: throw new RuntimeException('The uploaded file cannot be read.');

        for ($position = 0; ! feof($handle); $position++) {
            $bytes = (string) stream_get_contents($handle, self::CHUNK_BYTES);

            if ($bytes !== '') {
                $document->chunks()->create(['position' => $position, 'data' => base64_encode($bytes)]);
            }
        }

        fclose($handle);
    }

    /** Writes a file to the disk, one piece at a time. */
    public static function save(AttendanceReportFile $document, string $path): void
    {
        $handle = fopen($path, 'wb') ?: throw new RuntimeException('The file cannot be written.');

        foreach ($document->chunks()->orderBy('position')->pluck('id') as $id) {
            fwrite($handle, (string) base64_decode((string) $document->chunks()->whereKey($id)->value('data')));
        }

        fclose($handle);
    }

    public static function isViewable(Document|AnnouncementFile|AttendanceReportFile|ActionPlanDocument $document): bool
    {
        return in_array($document->mime_type, self::VIEWABLE, true);
    }

    public static function respond(Document|AnnouncementFile|AttendanceReportFile|ActionPlanDocument $document, bool $inline): StreamedResponse
    {
        $positions = $document->chunks()->orderBy('position')->pluck('id');
        // Older names may still have the slash of "A/L", which is not allowed here.
        $name = str_replace(['/', '\\'], '-', $document->original_name);
        abort_if($positions->isEmpty() || ($inline && ! self::isViewable($document)), 404);

        return response()->stream(function () use ($document, $positions): void {
            // One piece at a time, so a large file does not fill the memory.
            foreach ($positions as $id) {
                echo base64_decode((string) $document->chunks()->whereKey($id)->value('data'));
                flush();
            }
        }, 200, [
            'Content-Type' => $document->mime_type.($document->mime_type === 'text/plain' ? '; charset=UTF-8' : ''),
            'Content-Length' => (string) $document->size_bytes,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
                $name,
                str_replace('%', '-', Str::ascii($name)),
            ),
            // The viewer of the browser needs "object-src". Scripts inside a file never run.
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'; frame-ancestors 'none'",
        ]);
    }
}
