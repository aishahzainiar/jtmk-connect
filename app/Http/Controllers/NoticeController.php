<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Http\Requests\Notices\NoticeRequest;
use App\Models\Notice;
use App\Services\Notifier;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** Everyone may write a notice, and an administrator publishes it. The board itself is shown by InformationController. */
class NoticeController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function store(NoticeRequest $request): RedirectResponse
    {
        $notice = DB::transaction(function () use ($request): Notice {
            $notice = Notice::query()->create([...$request->details(), 'status' => PublicationStatus::Draft, 'author_id' => $request->user()?->id])->refresh();
            Audit::record(AuditEvent::NoticeCreated, $notice, new: $this->snapshot($notice));
            $this->notifier->noticeWaiting($notice);

            return $notice;
        });

        return $this->saved($notice, 'ui.notices.created');
    }

    public function update(NoticeRequest $request, Notice $notice): RedirectResponse
    {
        // Otherwise a published notice could be rewritten without anyone checking it.
        $checkAgain = $notice->status === PublicationStatus::Published && ! $request->user()?->can('publish', $notice);

        DB::transaction(function () use ($request, $notice, $checkAgain): void {
            $before = $this->snapshot($notice);
            $notice->update([...$request->details(), ...($checkAgain ? ['status' => PublicationStatus::Draft, 'publish_at' => null] : [])]);
            $after = $this->snapshot($notice);
            $changed = array_keys(array_filter($after, fn (string|bool|null $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::NoticeUpdated, $notice, Arr::only($before, $changed), Arr::only($after, $changed));
            }

            if ($checkAgain) {
                $this->notifier->noticeWaiting($notice);
            }
        });

        return $this->saved($notice, $checkAgain ? 'ui.notices.updated_waiting' : 'ui.notices.updated');
    }

    public function publish(Notice $notice): RedirectResponse
    {
        if ($notice->expires_at?->isPast()) {
            throw ValidationException::withMessages(['notice' => __('ui.notices.publish_expired')]);
        }

        if ($notice->status !== PublicationStatus::Published) {
            DB::transaction(function () use ($notice): void {
                $notice->update(['status' => PublicationStatus::Published, 'publish_at' => now()]);
                Audit::record(AuditEvent::NoticePublished, $notice);
                $this->notifier->noticePublished($notice);
            });
        }

        return $this->saved($notice, 'ui.notices.published');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        DB::transaction(function () use ($notice): void {
            $notice->delete();
            Audit::record(AuditEvent::NoticeDeleted, $notice);
            $this->notifier->noticeDeleted($notice);
        });

        return $this->saved($notice, 'ui.notices.deleted');
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function snapshot(Notice $notice): array
    {
        return [
            'notice_title' => $notice->title,
            'notice_description' => $notice->description,
            'notice_category' => $notice->category,
            'notice_priority' => $notice->priority,
            'notice_expires' => $notice->expires_at?->toDateString(),
            'notice_visibility' => $notice->visibility->value,
            'notice_pinned' => $notice->is_pinned,
            'notice_status' => $notice->status->value,
        ];
    }

    private function saved(Notice $notice, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __($message, ['title' => $notice->title])]);

        return back(fallback: route('notices.index'));
    }
}
