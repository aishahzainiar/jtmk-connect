<?php

namespace App\Services\Attendance;

use App\Enums\CategoryKind;
use App\Enums\DayStatus;
use App\Enums\RecordStatus;
use App\Models\AttendanceCategory;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;

/**
 * Decides what one user may learn about other people's attendance.
 *
 * Without "attendance.view-sensitive", every leave type becomes a single "Cuti"
 * category, so medical leave cannot be singled out by name, colour, filter or count.
 */
class AttendanceViewer
{
    public const string GENERIC_LEAVE = 'CUTI';

    private const string GENERIC_COLOUR = '#2563EB';

    private readonly bool $seesEverything;

    private readonly bool $hidesMedical;

    public function __construct(User $user, Settings $settings)
    {
        $this->seesEverything = $user->can('attendance.view-sensitive');
        $this->hidesMedical = ! $this->seesEverything
            && $settings->get('medical_leave_visibility') === Settings::MEDICAL_HIDDEN;
    }

    public function seesEverything(): bool
    {
        return $this->seesEverything;
    }

    /**
     * Remove people this user must not see from a day's statuses, before counting.
     *
     * @param  array<int, StaffDay>  $days
     * @return array<int, StaffDay>
     */
    public function visibleDays(array $days): array
    {
        return $this->hidesMedical
            ? array_filter($days, fn (StaffDay $day): bool => ! ($day->category->is_sensitive ?? false))
            : $days;
    }

    /**
     * Nobody sees a record in a list before a Super Admin has verified it.
     *
     * @param  Builder<AttendanceRecord>  $query
     * @return Builder<AttendanceRecord>
     */
    public function restrict(Builder $query): Builder
    {
        $query->where('status', RecordStatus::Confirmed);

        if ($this->hidesMedical) {
            $query->whereDoesntHave('category', fn (Builder $q) => $q->where('is_sensitive', true));
        }

        return $query;
    }

    /**
     * Limit records to a category code that this user is allowed to filter by.
     *
     * @param  Builder<AttendanceRecord>  $query
     * @return Builder<AttendanceRecord>
     */
    public function filterCategory(Builder $query, ?string $code): Builder
    {
        if ($code === null || $code === '') {
            return $query;
        }

        return $query->whereHas('category', function (Builder $q) use ($code): void {
            if ($this->seesEverything) {
                $q->where('code', $code);
            } elseif ($code === self::GENERIC_LEAVE) {
                $q->where('kind', CategoryKind::Leave);
            } else {
                $q->where('code', $code)->where('kind', '!=', CategoryKind::Leave);
            }
        });
    }

    /**
     * Categories to offer as filters.
     *
     * @return list<array{code: string, name: string, colour: string}>
     */
    public function categories(): array
    {
        $categories = AttendanceCategory::query()->where('is_active', true)->orderBy('sort_order')->get();

        return array_values($categories
            ->map(fn (AttendanceCategory $category): array => $this->category($category))
            ->unique('code')
            ->all());
    }

    /**
     * @return array{code: string, name: string, colour: string}
     */
    public function category(AttendanceCategory $category): array
    {
        if (! $this->seesEverything && $category->kind === CategoryKind::Leave) {
            return ['code' => self::GENERIC_LEAVE, 'name' => __('ui.attendance.leave'), 'colour' => self::GENERIC_COLOUR];
        }

        return $this->plain($category);
    }

    /**
     * @return array{code: string, name: string, colour: string}
     */
    private function plain(AttendanceCategory $category): array
    {
        return ['code' => $category->code, 'name' => $category->name, 'colour' => $category->colour];
    }

    /**
     * The fields of a record this user receives. Private remarks are never included here.
     *
     * @param  bool  $isOwn  People may see the type of their own leave.
     * @return array<string, mixed>
     */
    public function record(AttendanceRecord $record, bool $isOwn = false): array
    {
        $maskDetails = ! $isOwn && ! $this->seesEverything && $record->category->kind === CategoryKind::Leave;

        return [
            'id' => $record->id,
            'staff_name' => $record->staff->full_name,
            'position' => $record->staff->position ?? $record->staff->designation,
            'category' => $isOwn ? $this->plain($record->category) : $this->category($record->category),
            'start_date' => $record->start_date->toDateString(),
            'end_date' => $record->end_date->toDateString(),
            'start_time' => $record->start_time === null ? null : substr($record->start_time, 0, 5),
            'end_time' => $record->end_time === null ? null : substr($record->end_time, 0, 5),
            'details' => $maskDetails ? null : $record->details,
        ];
    }

    /**
     * Dashboard cards. The cards after the total always add up to the total.
     *
     * @param  array<int, StaffDay>  $days
     * @return list<array{key: string, label: string, count: int, colour: string}>
     */
    public function cards(array $days): array
    {
        $days = $this->visibleDays($days);
        $count = fn (DayStatus $status): int => count(array_filter($days, fn (StaffDay $day): bool => $day->status === $status));
        $card = fn (string $key, int $value, string $colour): array => ['key' => $key, 'label' => __("ui.dashboard.cards.{$key}"), 'count' => $value, 'colour' => $colour];

        $cards = [
            $card('total', count($days), '#102A43'),
            $card('present', $count(DayStatus::Present), '#15803D'),
        ];

        if ($this->seesEverything) {
            $perCategory = array_count_values(array_map(
                fn (StaffDay $day): int => $day->category !== null && $day->status !== DayStatus::Present ? $day->category->id : 0,
                $days,
            ));

            // Archived categories still get a card when old records use them.
            foreach (AttendanceCategory::query()->where('kind', '!=', CategoryKind::Present)->orderBy('sort_order')->get() as $category) {
                $value = $perCategory[$category->id] ?? 0;
                if ($category->is_active || $value > 0) {
                    $cards[] = ['key' => $category->code, 'label' => $category->name, 'count' => $value, 'colour' => $category->colour];
                }
            }
        } else {
            $cards[] = $card('leave', $count(DayStatus::Leave), self::GENERIC_COLOUR);
            $cards[] = $card('movement', $count(DayStatus::Movement), '#0D9488');
        }

        $cards[] = $card('pending', $count(DayStatus::Pending), '#B45309');

        return $cards;
    }
}
