<?php

namespace App\Http\Requests;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use RuntimeException;

class AttendanceFilterRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'month' => ['nullable', 'date_format:Y-m', 'after:2000-01', 'before:2100-01'],
            'category' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', Rule::in(['confirmed', 'pending', 'cancelled'])],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function viewer(): User
    {
        $user = $this->user();

        return $user instanceof User ? $user : throw new RuntimeException('This route requires a signed-in user.');
    }

    public function selectedDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->validated('date') ?? 'today')->startOfDay();
    }

    /**
     * The first day of the selected month.
     */
    public function selectedMonth(): CarbonImmutable
    {
        $month = $this->validated('month');

        return $month === null ? CarbonImmutable::today()->startOfMonth() : CarbonImmutable::parse($month.'-01')->startOfDay();
    }
}
