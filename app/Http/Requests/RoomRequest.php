<?php

namespace App\Http\Requests;

use App\Enums\EmploymentStatus;
use App\Models\Room;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** The permission is checked by the route. */
class RoomRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100', Rule::unique(Room::class)->ignore($this->route('room'))],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'between:1,1000'],
            'description' => ['nullable', 'string', 'max:1000'],
            'equipment' => ['nullable', 'string', 'max:2000'],
            'supervisor_id' => ['nullable', 'integer', Rule::exists('staff', 'id')->where(fn (Builder $q) => $q->where('employment_status', EmploymentStatus::Active->value)->whereNull('deleted_at'))],
        ];
    }

    /**
     * The same names as on the form.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(Str::lower(...), [
            'name' => __('ui.common.name'),
            'location' => __('ui.facilities.location'),
            'capacity' => __('ui.facilities.capacity'),
            'description' => __('ui.facilities.description'),
            'equipment' => __('ui.facilities.equipment'),
            'supervisor_id' => __('ui.facilities.supervisor'),
        ]);
    }
}
