<?php

namespace App\Http\Controllers;

use App\Enums\AuditEvent;
use App\Enums\Visibility;
use App\Http\Requests\DocumentLinkRequest;
use App\Models\DocumentLink;
use App\Support\Audit;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Documents that are kept somewhere else. Everyone opens them, and administrators manage the list. */
class DocumentLinkController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $user = $request->user() ?? abort(401);
        $like = Sql::contains($filters['search'] ?? '');

        return Inertia::render('links/index', [
            'filters' => ['search' => $filters['search'] ?? null],
            // Null for staff, who only open the links.
            'visibilities' => $user->can('create', DocumentLink::class) ? array_column(Visibility::allowedFor($user), 'value') : null,
            'links' => DocumentLink::query()->visibleTo($user)
                ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like))
                ->orderBy('title')->get()
                ->map(fn (DocumentLink $link): array => [
                    'id' => $link->id, 'title' => $link->title, 'url' => $link->url, 'description' => $link->description,
                    'visibility' => $link->visibility->value, 'source' => $link->source(), 'host' => $link->host(),
                ]),
        ]);
    }

    public function store(DocumentLinkRequest $request): RedirectResponse
    {
        $link = DB::transaction(function () use ($request): DocumentLink {
            $link = DocumentLink::query()->create($request->validated());
            Audit::record(AuditEvent::LinkCreated, $link, new: $this->snapshot($link));

            return $link;
        });

        return $this->done($link, 'created');
    }

    public function update(DocumentLinkRequest $request, DocumentLink $link): RedirectResponse
    {
        DB::transaction(function () use ($request, $link): void {
            $before = $this->snapshot($link);
            $link->update($request->validated());
            $after = $this->snapshot($link);
            $changed = array_keys(array_filter($after, fn (?string $value, string $field): bool => $value !== $before[$field], ARRAY_FILTER_USE_BOTH));

            if ($changed !== []) {
                Audit::record(AuditEvent::LinkUpdated, $link, Arr::only($before, $changed), Arr::only($after, $changed));
            }
        });

        return $this->done($link, 'saved');
    }

    public function destroy(DocumentLink $link): RedirectResponse
    {
        DB::transaction(function () use ($link): void {
            $link->delete();
            Audit::record(AuditEvent::LinkDeleted, $link);
        });

        return $this->done($link, 'deleted');
    }

    /**
     * @return array<string, string|null>
     */
    private function snapshot(DocumentLink $link): array
    {
        return [
            'link_title' => $link->title,
            'link_url' => $link->url,
            'link_description' => $link->description,
            'link_visibility' => $link->visibility->value,
        ];
    }

    private function done(DocumentLink $link, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("ui.info.{$message}", ['title' => $link->title])]);

        return back(fallback: route('links.index'));
    }
}
