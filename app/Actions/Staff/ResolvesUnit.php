<?php

namespace App\Actions\Staff;

use App\Models\Unit;
use Illuminate\Support\Arr;

trait ResolvesUnit
{
    /**
     * Replaces the name of a new unit with its id.
     *
     * @param  array<string, mixed>  $details  Validated by StoreStaffRequest or UpdateStaffRequest.
     * @return array<string, mixed>
     */
    private function withUnit(array $details): array
    {
        $unitId = $details['unit_id'] ?? Unit::query()->create([
            'name' => $details['unit_name'],
            'sort_order' => (int) Unit::query()->max('sort_order') + 1,
        ])->id;

        return [...Arr::except($details, 'unit_name'), 'unit_id' => $unitId];
    }
}
