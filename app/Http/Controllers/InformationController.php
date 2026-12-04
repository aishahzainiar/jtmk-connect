<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Http\Requests\AttendanceFilterRequest;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\InfoArticle;
use App\Models\InfoCategory;
use App\Models\Notice;
use App\Services\Attendance\AttendanceViewer;
use App\Services\Attendance\CalendarEntries;
use App\Support\Settings;
use App\Support\Sql;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only views of departmental information. Management arrives in Phases 3 and 6.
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

        $documents = Document::query()->with('category')->visibleTo($user)
            ->when($categoryId, fn ($q) => $q->where('info_category_id', $categoryId))
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like))
            ->orderByDesc('is_pinned')->orderByDesc('is_important')->orderBy('title')->get();

        $contacts = Contact::query()->visibleTo($user)->where('name', 'like', $like)
            ->when($categoryId, fn ($q) => $q->where('info_category_id', $categoryId))
            ->orderBy('name')->get(['name', 'phone', 'extension', 'email']);

        return Inertia::render('info/index', [
            'filters' => ['search' => $filters['search'] ?? null, 'category' => $slug],
            'categories' => InfoCategory::query()->orderBy('sort_order')->get(['name', 'slug']),
            'articles' => $articles->map(fn (InfoArticle $article): array => [
                'title' => $article->title, 'body' => $article->body, 'category' => $article->category->name, 'is_pinned' => $article->is_pinned,
            ]),
            'documents' => $documents->map(fn (Document $document): array => [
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
            'notices' => $query->orderByDesc('is_pinned')->latest('publish_at')->paginate(12)->withQueryString()
                ->through(fn (Notice $notice): array => [
                    'title' => $notice->title, 'description' => $notice->description, 'category' => $notice->category,
                    'priority' => $notice->priority, 'is_pinned' => $notice->is_pinned,
                    'publish_at' => $notice->publish_at?->toDateString(), 'expires_at' => $notice->expires_at?->toDateString(),
                    'author' => $notice->author?->name, 'visibility' => $notice->visibility->value,
                ]),
        ]);
    }

    public function calendar(AttendanceFilterRequest $request, CalendarEntries $entries, Settings $settings): Response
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
            'events' => CalendarEvent::query()->visibleTo($user)->between($from, $to)->orderBy('start_at')->get()
                ->map(fn (CalendarEvent $event): array => [
                    'title' => $event->title, 'type' => $event->type, 'start_date' => $event->start_at->toDateString(),
                    'end_date' => $event->end_at->toDateString(), 'time' => $event->is_all_day ? null : $event->start_at->format('H:i'), 'location' => $event->location,
                ]),
            'attendance' => $entries->between(new AttendanceViewer($user, $settings), $from, $to),
        ]);
    }
}
