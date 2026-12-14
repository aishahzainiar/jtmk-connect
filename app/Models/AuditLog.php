<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * @property string|null $event
 * @property string|null $ip_address
 * @property Collection<string, mixed>|null $attribute_changes
 * @property CarbonImmutable $created_at
 * @property-read User|null $causer
 */
class AuditLog extends Activity
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            // Artisan commands have no visitor. Laravel would report 127.0.0.1 for them.
            $entry->ip_address = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip();
        });
    }

    /**
     * Includes deleted accounts, so the log still says who did something.
     *
     * @return MorphTo<Model, $this>
     */
    public function causer(): MorphTo
    {
        return $this->morphTo()->withTrashed();
    }

    /**
     * @param  QueryBuilder  $query
     * @return AppendOnlyBuilder<static>
     */
    public function newEloquentBuilder($query): AppendOnlyBuilder
    {
        /** @var AppendOnlyBuilder<static> */
        return new AppendOnlyBuilder($query);
    }
}
