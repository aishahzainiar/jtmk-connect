<?php

namespace Database\Seeders;

use App\Models\AnnouncementTemplate;
use Illuminate\Database\Seeder;

class AnnouncementTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $greeting = "Assalamualaikum dan salam sejahtera.\n\n";

        // Placeholders are replaced as plain text. They are never run as code.
        $templates = [
            ['Kehadiran Harian', 'daily_attendance', '*SENARAI PENUH KETIDAKHADIRAN & PERGERAKAN STAF JTMK*', '{{date}}'],
            ['Notis Mesyuarat', 'meeting', '*{{announcement_title}}*', $greeting.'Mesyuarat akan diadakan pada {{date}}, jam {{meeting_time}} di {{meeting_venue}}.'],
            ['Program Jabatan', 'programme', '*{{announcement_title}}*', $greeting.'Program akan berlangsung dari {{start_date}} hingga {{end_date}}.'],
            ['Notis Penting', 'important', '*NOTIS PENTING: {{announcement_title}}*', $greeting.'Sila ambil maklum.'],
            ['Peringatan', 'reminder', '*PERINGATAN: {{announcement_title}}*', $greeting.'Tarikh akhir: {{end_date}}.'],
            ['Maklumat Am', 'general', '*{{announcement_title}}*', $greeting.'Untuk makluman semua.'],
            ['Arahan Rasmi', 'instruction', '*ARAHAN RASMI: {{announcement_title}}*', $greeting.'Semua staf diminta mematuhi arahan ini berkuat kuasa {{date}}.'],
            ['Hebahan Tersuai', 'custom', '*{{announcement_title}}*', $greeting],
        ];

        foreach ($templates as [$name, $type, $heading, $body]) {
            AnnouncementTemplate::withTrashed()->firstOrCreate(
                ['type' => $type, 'is_default' => true],
                ['name' => $name, 'heading' => $heading, 'body' => $body],
            );
        }
    }
}
