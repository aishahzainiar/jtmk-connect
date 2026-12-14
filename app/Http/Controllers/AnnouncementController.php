<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Http\Requests\Announcements\AnnouncementRequest;
use App\Models\Announcement;
use App\Models\AnnouncementFile;
use App\Services\Notifier;
use App\Support\Audit;
use App\Support\DocumentFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The list itself is shown by AdministrationController. */
class AnnouncementController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $announcement = DB::transaction(function () use ($request): Announcement {
            $announcement = Announcement::query()->create([...$request->details(), 'created_by' => $request->user()?->id]);
            $this->attach($request, $announcement);
            Audit::record(AuditEvent::AnnouncementCreated, $announcement, new: $this->snapshot($announcement));
            $this->notifier->actionRequired($announcement);

            return $announcement;
        });

        return $this->saved($announcement, 'ui.announcements.created');
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        DB::transaction(function () use ($request, $announcement): void {
            $before = $this->snapshot($announcement);
            $announcement->update($request->details());
            $this->attach($request, $announcement);
            $after = $this->snapshot($announcement);
            $changed = array_keys(array_diff_assoc($after, $before));

            if ($changed !== []) {
                Audit::record(AuditEvent::AnnouncementUpdated, $announcement, Arr::only($before, $changed), Arr::only($after, $changed));
                $this->notifier->actionRequired($announcement);
            }
        });

        return $this->saved($announcement, 'ui.announcements.updated');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        DB::transaction(function () use ($announcement): void {
            // The row is removed for good, so the log keeps what it said.
            Audit::record(AuditEvent::AnnouncementDeleted, $announcement, old: $this->snapshot($announcement));
            $this->notifier->announcementDeleted($announcement);
            $announcement->delete();
        });

        return $this->saved($announcement, 'ui.announcements.deleted');
    }

    /** Anyone who signs in may open the file, because the link is in a message to staff. */
    public function file(AnnouncementFile $file): StreamedResponse
    {
        return DocumentFiles::respond($file, inline: DocumentFiles::isViewable($file));
    }

    /** Keeps the files and the people who must act. */
    private function attach(AnnouncementRequest $request, Announcement $announcement): void
    {
        $announcement->staff()->sync($request->validated('staff_ids', []));
        $announcement->files()->whereIn('id', $request->validated('remove_files') ?? [])->delete();

        foreach ($request->uploads() as $upload) {
            DocumentFiles::put($announcement->files()->create(Arr::except(DocumentFiles::describe($upload), 'stored_path')), $upload);
        }
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(Announcement $announcement): array
    {
        return [
            'announcement_title' => $announcement->title,
            'announcement_type' => $announcement->type,
            'announcement_date' => $announcement->announcement_date->toDateString(),
            'announcement_body' => $announcement->body,
            'announcement_action_for' => $announcement->action_for,
            'announcement_staff' => $announcement->staff()->pluck('full_name')->implode(', ') ?: null,
            'announcement_files' => $announcement->files()->pluck('original_name')->implode(', ') ?: null,
        ];
    }

    private function saved(Announcement $announcement, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['title' => $announcement->title])]);

        return back(fallback: route('announcements.index'));
    }
}
