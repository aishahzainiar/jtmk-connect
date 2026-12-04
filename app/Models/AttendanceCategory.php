<?php

namespace App\Models;

use App\Enums\CategoryKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string $code
 * @property CategoryKind $kind
 * @property string $colour
 * @property string $icon
 * @property int $sort_order
 * @property int $count_priority
 * @property bool $is_sensitive
 * @property bool $is_exclusive
 * @property bool $include_in_whatsapp
 * @property string|null $wa_prefix
 * @property string|null $wa_suffix
 * @property bool $is_active
 */
#[Fillable(['name', 'code', 'kind', 'colour', 'icon', 'sort_order', 'count_priority', 'is_sensitive', 'is_exclusive', 'include_in_whatsapp', 'wa_prefix', 'wa_suffix', 'is_active'])]
class AttendanceCategory extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CategoryKind::class,
            'is_sensitive' => 'boolean',
            'is_exclusive' => 'boolean',
            'include_in_whatsapp' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
