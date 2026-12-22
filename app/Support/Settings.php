<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * Application settings from the database, cached until they change.
 */
class Settings
{
    private const string CACHE_KEY = 'app-settings';

    /** Medical leave appears to normal staff as "Cuti", merged with all other leave. */
    public const string MEDICAL_GENERIC = 'generic';

    /** Staff on medical leave are left out of what normal staff see. */
    public const string MEDICAL_HIDDEN = 'hidden';

    public const array DEFAULTS = [
        'department_name' => 'Jabatan Teknologi Maklumat dan Komunikasi',
        'announcement_footer' => '- PKS JTMK -',
        'medical_leave_visibility' => self::MEDICAL_GENERIC,
        'whatsapp_merge_leave' => true,
        'working_days' => [1, 2, 3, 4, 5],
        // The staff record of the person who signs attendance reports, or 0 for nobody.
        'head_staff_id' => 0,
        // The users, besides Super Admins, who approve room bookings.
        'booking_approver_ids' => [],
    ];

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? self::DEFAULTS[$key] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => Setting::query()->get()->pluck('value', 'key')->all(),
        ) + self::DEFAULTS;
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $userId]);
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
