<?php

namespace Database\Seeders;

use App\Enums\CategoryKind;
use App\Models\AttendanceCategory;
use Illuminate\Database\Seeder;

class AttendanceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $leave = CategoryKind::Leave;
        $movement = CategoryKind::Movement;

        // code, name, kind, colour, icon, count priority, sensitive, exclusive, whatsapp, decoration
        $rows = [
            ['HP', 'Hadir di Pejabat', CategoryKind::Present, '#15803D', 'building-2', 90, false, true, false, null],
            ['CR', 'Cuti Rehat', $leave, '#2563EB', 'palmtree', 10, false, true, true, '🌴'],
            ['CS', 'Cuti Sakit', $leave, '#DC2626', 'heart-pulse', 11, true, true, true, '🏥'],
            ['CK', 'Cuti Kecemasan', $leave, '#C2410C', 'siren', 12, false, true, true, '🚨'],
            ['KL', 'Kursus / Latihan', $movement, '#7C3AED', 'graduation-cap', 20, false, false, true, '📚'],
            ['MS', 'Mesyuarat', $movement, '#0E7490', 'users', 23, false, false, true, '🤝'],
            ['UR', 'Urusan Rasmi', $movement, '#0F766E', 'briefcase', 21, false, false, true, '💼'],
            ['BL', 'Bertugas di Luar', $movement, '#A16207', 'map-pin', 22, false, false, true, '📍'],
            ['LL', 'Lain-lain', $movement, '#475569', 'circle-ellipsis', 30, false, false, false, null],
            ['CTR', 'Cuti Tanpa Rekod', $leave, '#BE185D', 'file-x', 13, false, true, true, '📄'],
            ['CG', 'Cuti Gantian', $leave, '#0369A1', 'repeat', 14, false, true, true, '🔄'],
        ];

        foreach ($rows as $order => [$code, $name, $kind, $colour, $icon, $priority, $sensitive, $exclusive, $whatsapp, $decoration]) {
            AttendanceCategory::query()->firstOrCreate(['code' => $code], [
                'name' => $name,
                'kind' => $kind,
                'colour' => $colour,
                'icon' => $icon,
                'sort_order' => $order + 1,
                'count_priority' => $priority,
                'is_sensitive' => $sensitive,
                'is_exclusive' => $exclusive,
                'include_in_whatsapp' => $whatsapp,
                'wa_prefix' => $decoration,
                'wa_suffix' => $decoration,
            ]);
        }
    }
}
