<?php

namespace App\Support;

use App\Models\AuditLog;

class AuditPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function entry(AuditLog $entry): array
    {
        $old = (array) $entry->attribute_changes?->get('old', []);
        $new = (array) $entry->attribute_changes?->get('attributes', []);

        return [
            'event' => $entry->event,
            'user' => $entry->causer?->name,
            'subject' => $entry->properties?->get('subject'),
            'changes' => array_map(
                fn (string $field): array => ['field' => $field, 'old' => $old[$field] ?? null, 'new' => $new[$field] ?? null],
                array_keys([...$old, ...$new]),
            ),
            'ip_address' => $entry->ip_address,
            'created_at' => $entry->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
