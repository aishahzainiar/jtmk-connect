<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Enums\Visibility;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\InfoArticle;
use App\Models\InfoCategory;
use App\Models\Notice;
use App\Models\User;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\CalendarEntries;
use App\Services\Birthdays;
use App\Support\DocumentFiles;
use App\Support\Settings;
use App\Support\Sql;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Views of departmental information. Changes are made by the controller of each item.
 */
class InformationController extends Controller
{
    public function hub(Request $request): Response
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:100']]);
        $user = $request->user() ?? abort(401);
        $like = Sql::contains($filters['search'] ?? '');
        $slug = $filters['category'] ?? null;
        $categoryId = $slug === null ? null : InfoCategory::query()->where('slug', $slug)->firstOrFail()->id;

        $articles = InfoArticle::query()->with('category')->visibleTo($user)
            ->where('status', PublicationStatus::Published)
            ->when($categoryId, fn ($q) => $q->where('info_category_id', $categoryId))
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('body', 'like', $like))
            ->orderByDesc('is_pinned')->orderBy('title')->get();

        $documents = Document::query()->with('category')->withExists('chunks')->visibleTo($user)
            ->when($categoryId, fn ($q) => $q->where('info_category_id', $categoryId))
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like))
            ->orderByDesc('is_pinned')->orderByDesc('is_important')->orderBy('title')->get();

        $contacts = Contact::query()->visibleTo($user)->where('name', 'like', $like)
            ->when($categoryId, fn ($q) => $q->where('info_category_id', $categoryId))
            ->orderBy('name')->get(['id', 'info_category_id', 'name', 'phone', 'extension', 'email', 'visibility']);

        return Inertia::render('info/index', [
            'filters' => ['search' => $filters['search'] ?? null, 'category' => $slug],
            'categories' => InfoCategory::query()->orderBy('sort_order')->get(['name', 'slug']),
            // Staff read and download only.
            'options' => $user->can('create', InfoArticle::class) ? [
                'categories' => InfoCategory::query()->orderBy('sort_order')->get(['id', 'name', 'slug']),
                'visibilities' => array_column(Visibility::allowedFor($user), 'value'),
                'extensions' => DocumentFiles::EXTENSIONS,
                'max_kilobytes' => DocumentFiles::MAX_KILOBYTES,
            ] : null,
            'articles' => $articles->map(fn (InfoArticle $article): array => [
                'id' => $article->id, 'info_category_id' => $article->info_category_id, 'visibility' => $article->visibility->value,
                'title' => $article->title, 'body' => $article->body, 'category' => $article->category->name, 'is_pinned' => $article->is_pinned,
            ]),
            'documents' => $documents->map(fn (Document $document): array => [
                'id' => $document->id, 'info_category_id' => $document->info_category_id, 'original_name' => $document->original_name,
                'has_file' => (bool) $document->getAttribute('chunks_exists'), 'is_viewable' => DocumentFiles::isViewable($document),
                'size' => Number::fileSize($document->size_bytes),
                'title' => $document->title, 'description' => $document->description, 'category' => $document->category?->name,
                'extension' => pathinfo($document->original_name, PATHINFO_EXTENSION), 'is_important' => $document->is_important,
                'updated_at' => $document->updated_at->toDateString(), 'visibility' => $document->visibility->value,
            ]),
            'contacts' => $contacts,
        ]);
    }

    public function notices(Request $request): Response
    {
        $user = $request->user() ?? abort(401);
        $isManager = $user->can('notices.manage');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PublicationStatus::class)],
        ]);
        $status = $isManager ? ($filters['status'] ?? 'published') : 'published';
        $like = Sql::contains($filters['search'] ?? '');

        $query = Notice::query()->with('author')->visibleTo($user)
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like));

        // "Published" means currently showing, so expired or scheduled notices are left out.
        $query = $status === 'published' ? $query->live() : $query->where('status', $status);

        return Inertia::render('notices/index', [
            'filters' => ['search' => $filters['search'] ?? null, 'status' => $status],
            'isManager' => $isManager,
            'options' => [
                'categories' => Notice::CATEGORIES,
                'priorities' => Notice::PRIORITIES,
                'visibilities' => $isManager ? array_column(Visibility::allowedFor($user), 'value') : null,
            ],
            // Administrators see every notice that waits to be published, and other people only their own.
            'waiting' => Notice::query()->with('author')->visibleTo($user)->where('status', PublicationStatus::Draft)
                ->unless($isManager, fn ($q) => $q->where('author_id', $user->id))
                ->latest('id')->limit(50)->get()
                ->map(fn (Notice $notice): array => $this->notice($notice, $user)),
            // Grouped by month on the page. A pinned notice comes first in its own month.
            'notices' => $query->orderByRaw('extract(year_month from publish_at) desc')->orderByDesc('is_pinned')->latest('publish_at')->latest('id')->paginate(12)->withQueryString()
                ->through(fn (Notice $notice): array => $this->notice($notice, $user)),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function notice(Notice $notice, User $user): array
    {
        return [
            'id' => $notice->id, 'title' => $notice->title, 'description' => $notice->description, 'category' => $notice->category,
            'priority' => $notice->priority, 'is_pinned' => $notice->is_pinned,
            'publish_at' => $notice->publish_at?->toDateString(), 'expires_at' => $notice->expires_at?->toDateString(),
            'author' => $notice->author?->name, 'visibility' => $notice->visibility->value,
            'can' => ['update' => $user->can('update', $notice), 'delete' => $user->can('delete', $notice)],
        ];
    }

    public function calendar(AttendanceFilterRequest $request, CalendarEntries $entries, Birthdays $birthdays, Settings $settings): Response
    {
        $user = $request->viewer();
        $month = $request->selectedMonth();
        $from = $month->startOfWeek(CarbonImmutable::MONDAY);
        $to = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY);

        return Inertia::render('calendar/index', [
            'month' => $month->format('Y-m'),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'today' => CarbonImmutable::today()->toDateString(),
            // Only for people who may add, change and delete events.
            'eventForm' => $user->can('create', CalendarEvent::class) ? [
                'types' => CalendarEvent::TYPES,
                'visibilities' => Visibility::allowedFor($user),
            ] : null,
            'events' => CalendarEvent::query()->visibleTo($user)->between($from, $to)->orderBy('start_at')->get()
                ->map(fn (CalendarEvent $event): array => [
                    'id' => $event->id, 'title' => $event->title, 'type' => $event->type, 'start_date' => $event->start_at->toDateString(),
                    'end_date' => $event->end_at->toDateString(), 'time' => $event->is_all_day ? null : $event->start_at->format('H:i'), 'location' => $event->location,
                    'end_time' => $event->endTime(), 'description' => $event->description, 'visibility' => $event->visibility->value,
                ]),
            'birthdays' => $birthdays->between($from, $to),
            'attendance' => $entries->between(new AttendanceViewer($user, $settings), $from, $to),
        ]);
    }
}
