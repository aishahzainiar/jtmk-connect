<?php

namespace Database\Seeders;

use App\Models\InfoCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InfoCategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Maklumat Jabatan', 'Maklumat Staf', 'Maklumat Pentadbiran', 'Maklumat Akademik', 'Dokumen dan Borang', 'Hubungan Penting'];

        foreach ($names as $order => $name) {
            InfoCategory::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $order + 1]);
        }
    }
}
