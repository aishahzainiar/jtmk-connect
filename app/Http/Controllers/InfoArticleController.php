<?php

namespace App\Http\Controllers;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Concerns\ChangesInformation;
use App\Http\Requests\Information\InfoArticleRequest;
use App\Models\InfoArticle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InfoArticleController extends Controller
{
    use ChangesInformation;

    public function store(InfoArticleRequest $request): RedirectResponse
    {
        $article = DB::transaction(function () use ($request): InfoArticle {
            $details = $request->details();
            $article = InfoArticle::query()->create([
                ...$details,
                // Two articles may have the same title.
                'slug' => Str::limit(Str::slug($details['title']), 200, '').'-'.Str::lower(Str::random(6)),
                'status' => PublicationStatus::Published,
            ]);
            $this->recordCreated($article);

            return $article;
        });

        return $this->saved($article->title, 'created');
    }

    public function update(InfoArticleRequest $request, InfoArticle $article): RedirectResponse
    {
        DB::transaction(function () use ($request, $article): void {
            $before = $this->snapshot($article);
            $article->update($request->details());
            $this->recordUpdated($article, $before);
        });

        return $this->saved($article->title, 'saved');
    }

    public function destroy(InfoArticle $article): RedirectResponse
    {
        DB::transaction(function () use ($article): void {
            $article->delete();
            $this->recordDeleted($article);
        });

        return $this->saved($article->title, 'deleted');
    }
}
