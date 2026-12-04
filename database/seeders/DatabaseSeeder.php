<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Reference data only, safe for production. Demo data is separate:
 * php artisan db:seed --class="Database\Seeders\Demo\DemoSeeder"
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            AttendanceCategorySeeder::class,
            SettingSeeder::class,
            InfoCategorySeeder::class,
            AnnouncementTemplateSeeder::class,
        ]);
    }
}
