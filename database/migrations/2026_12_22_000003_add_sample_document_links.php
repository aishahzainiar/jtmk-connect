<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Sample links that every staff member can open. Administrators change each one to the real file.
 */
return new class extends Migration
{
    private const array SAMPLES = [
        'Dokumen FPK' => 'Borang dan panduan FPK untuk staf JTMK.',
        'Borang Cuti Gantian' => 'Borang permohonan cuti gantian bagi tugas di luar waktu bekerja.',
        'Borang Cuti Tanpa Rekod' => 'Borang permohonan cuti tanpa rekod.',
        'Surat Pelepasan Kuliah Pelajar' => 'Templat surat pelepasan kuliah untuk pelajar yang mewakili jabatan atau institusi.',
    ];

    public function up(): void
    {
        // Until they are changed, the samples open the official JTMK folder.
        $url = DB::table('document_links')->where('title', 'OneDrive Rasmi JTMK')->whereNull('deleted_at')->value('url')
            ?? 'https://psisedumy.sharepoint.com/';

        foreach (self::SAMPLES as $title => $description) {
            if (DB::table('document_links')->where('title', $title)->exists()) {
                continue;
            }

            DB::table('document_links')->insert([
                'title' => $title,
                'url' => $url,
                'description' => $description.' (Contoh: tukar pautan ini kepada fail sebenar melalui butang Ubah.)',
                'visibility' => 'all_staff',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('document_links')->whereIn('title', array_keys(self::SAMPLES))
            ->where('description', 'like', '%(Contoh: tukar pautan ini%')->delete();
    }
};
