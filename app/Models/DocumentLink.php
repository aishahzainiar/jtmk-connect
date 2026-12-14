<?php

namespace App\Models;

use App\Enums\Visibility;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A document or folder that is kept somewhere else, such as OneDrive or Google Drive.
 *
 * @property int $id
 * @property string $title
 * @property string $url
 * @property string|null $description
 * @property Visibility $visibility
 */
#[Fillable(['title', 'url', 'description', 'visibility'])]
class DocumentLink extends Model
{
    use SoftDeletes;

    /** In the order of the page. Each one needs a name in lang and an icon on the page. */
    private const array SOURCES = [
        'onedrive' => ['1drv.ms', 'live.com', 'sharepoint.com'],
        'google_drive' => ['google.com', 'forms.gle'],
        'dropbox' => ['dropbox.com'],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
        ];
    }

    /**
     * Only rows whose visibility level the user may see.
     *
     * @param  Builder<$this>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereIn('visibility', Visibility::allowedFor($user));
    }

    /** The website that the link opens. */
    public function host(): string
    {
        return Str::lower((string) parse_url($this->url, PHP_URL_HOST));
    }

    /** Where the document is kept, read from the address. */
    public function source(): string
    {
        foreach (self::SOURCES as $source => $domains) {
            foreach ($domains as $domain) {
                if ($this->host() === $domain || str_ends_with($this->host(), ".{$domain}")) {
                    return $source;
                }
            }
        }

        return 'other';
    }
}
