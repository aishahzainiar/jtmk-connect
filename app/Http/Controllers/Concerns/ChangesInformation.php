<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\AuditEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\InfoArticle;
use App\Models\InfoCategory;
use App\Support\Audit;
use BackedEnum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;

/** The audit entries and messages for everything on the information hub. */
trait ChangesInformation
{
    private function recordCreated(InfoArticle|Document|Contact $item): void
    {
        Audit::record(AuditEvent::InfoCreated, $item, new: $this->snapshot($item));
    }

    /**
     * @param  array<string, string|bool|null>  $before
     */
    private function recordUpdated(InfoArticle|Document|Contact $item, array $before): void
    {
        $after = $this->snapshot($item);
        $changed = array_keys(array_filter($after, fn (string|bool|null $value, string $field): bool => $value !== ($before[$field] ?? null), ARRAY_FILTER_USE_BOTH));

        if ($changed !== []) {
            Audit::record(AuditEvent::InfoUpdated, $item, Arr::only($before, $changed), Arr::only($after, $changed));
        }
    }

    private function recordDeleted(InfoArticle|Document|Contact $item): void
    {
        Audit::record(AuditEvent::InfoDeleted, $item);
    }

    /**
     * @return array<string, string|bool|null>
     */
    private function snapshot(InfoArticle|Document|Contact $item): array
    {
        $values = ['info_category' => InfoCategory::query()->whereKey($item->getAttribute('info_category_id'))->value('name')];

        foreach (['title', 'name', 'description', 'body', 'phone', 'extension', 'email', 'visibility', 'is_pinned', 'is_important'] as $column) {
            if (array_key_exists($column, $item->getAttributes())) {
                $value = $item->getAttribute($column);
                $values["info_{$column}"] = $value instanceof BackedEnum ? (string) $value->value : $value;
            }
        }

        if ($item instanceof Document) {
            $values['info_file'] = $item->original_name.' ('.number_format($item->size_bytes / 1024).' KB)';
        }

        return $values;
    }

    private function saved(string $title, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("ui.info.{$message}", ['title' => $title])]);

        return back(fallback: route('info.index'));
    }
}
