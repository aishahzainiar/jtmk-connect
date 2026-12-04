<?php

namespace Database\Seeders\Demo;

use App\Enums\CategoryKind;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\AttendanceCategory;
use App\Models\AttendanceRecord;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\InfoArticle;
use App\Models\InfoCategory;
use App\Models\Notice;
use App\Models\Staff;
use App\Models\Unit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Random\Engine\Mt19937;
use Random\Randomizer;
use RuntimeException;

/**
 * Invented data for development. Every person, number and record is fictional.
 */
class DemoSeeder extends Seeder
{
    private Randomizer $random;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data can only be seeded in the local or testing environment.');
        }

        if (! is_string(config('jtmk.demo_password')) || config('jtmk.demo_password') === '') {
            throw new RuntimeException('Set DEMO_USER_PASSWORD in .env before seeding demo data.');
        }

        if (Staff::withTrashed()->exists()) {
            $this->command->warn('Staff records already exist. Demo data was not added.');

            return;
        }

        $this->random = new Randomizer(new Mt19937(2026));

        DB::transaction(function (): void {
            $staff = $this->staff();
            $users = $this->users($staff);
            $this->attendance($staff, $users[Role::Admin->value]);
            $this->content($users[Role::SuperAdmin->value]);
        });
    }

    /**
     * @return list<Staff>
     */
    private function staff(): array
    {
        $units = [];
        foreach ([['Pengurusan Jabatan', 'PJ'], ['Program Teknologi Digital', 'DTD'], ['Program Rangkaian', 'DRK'], ['Program Keselamatan Siber', 'DKS'], ['Unit Pentadbiran', 'PTD']] as $order => [$name, $code]) {
            $units[] = Unit::query()->create(['name' => $name, 'code' => $code, 'sort_order' => $order]);
        }

        $first = ['AHMAD', 'SITI', 'LIM', 'KAVITHA', 'MOHD', 'NURUL', 'TAN', 'RAJ', 'FARAH', 'HAFIZ', 'WONG', 'AZLINA', 'DANIEL', 'PRIYA', 'ZULKIFLI', 'ROSNAH'];
        $second = ['CONTOH', 'DEMO', 'REKAAN', 'SAMPEL'];
        $designations = ['Pensyarah DH44', 'Pensyarah DH48', 'Pensyarah DH52'];
        $staff = [];

        for ($i = 0; $i < 62; $i++) {
            $unit = $i < 3 ? 0 : ($i > 56 ? 4 : 1 + ($i % 3));
            $staff[] = Staff::query()->create([
                'staff_no' => sprintf('DEMO-%04d', $i + 1),
                'full_name' => $first[$i % 16].' '.$second[intdiv($i, 16)],
                'designation' => $unit === 4 ? 'Pembantu Tadbir N19' : $designations[$i % 3],
                'position' => match (true) {
                    $i === 0 => 'Ketua Jabatan',
                    $i === 1 => 'Ketua Program',
                    $i === 2 => 'Setiausaha Jabatan',
                    $unit === 4 => 'Pembantu Tadbir',
                    default => 'Pensyarah',
                },
                'unit_id' => $units[$unit]->id,
                'email' => sprintf('staf%02d@jtmk.test', $i + 1),
                'phone' => sprintf('03-0000 %04d', 1200 + $i),
                'employment_status' => $i >= 60 ? 'transferred' : 'active',
            ]);
        }

        return $staff;
    }

    /**
     * @param  list<Staff>  $staff
     * @return array<string, User>
     */
    private function users(array $staff): array
    {
        $users = [];

        foreach ([
            [Role::SuperAdmin, 'superadmin@jtmk.test', $staff[0], true],
            [Role::Admin, 'admin@jtmk.test', $staff[2], true],
            [Role::Staff, 'staf@jtmk.test', $staff[5], true],
            [Role::Staff, 'tidakaktif@jtmk.test', $staff[6], false],
        ] as [$role, $email, $person, $active]) {
            $user = new User(['name' => Str::title($person->full_name), 'email' => $email, 'password' => config('jtmk.demo_password')]);
            $user->forceFill(['staff_id' => $person->id, 'is_active' => $active, 'email_verified_at' => now()])->save();
            $user->assignRole($role);
            $users[$role->value] ??= $user;
        }

        return $users;
    }

    /**
     * @param  list<Staff>  $staff
     */
    private function attendance(array $staff, User $admin): void
    {
        $today = CarbonImmutable::today();
        $categories = AttendanceCategory::query()->get()->keyBy('code');
        $details = [
            'KL' => ['Kursus Keselamatan Siber', 'Bengkel OBE', 'Latihan Pengajaran Digital'],
            'MS' => ['Mesyuarat Jawatankuasa Akademik', 'Mesyuarat Kurikulum'],
            'UR' => ['Lawatan industri', 'Perbincangan MoU'],
            'BL' => ['Penyeliaan latihan industri'],
            'LL' => ['Urusan jabatan'],
        ];

        $add = function (Staff $person, string $code, CarbonImmutable $from, CarbonImmutable $to, array $extra = []) use ($categories, $details, $admin): void {
            $category = $categories->get($code) ?? throw new RuntimeException("Missing category {$code}");
            AttendanceRecord::query()->create([
                'staff_id' => $person->id,
                'category_id' => $category->id,
                'start_date' => $from,
                'end_date' => $to,
                'details' => $category->kind === CategoryKind::Movement ? $details[$code][$this->random->getInt(0, count($details[$code]) - 1)] : null,
                'created_by' => $admin->id,
                ...$extra,
            ]);
        };

        // Today, so the dashboard always has something to show.
        foreach ([['CR', 1, 3], ['CR', 0, 1], ['CR', 2, 0], ['CR', 0, 0], ['CS', 0, 0], ['CS', 1, 1], ['CK', 0, 0], ['KL', 1, 1], ['KL', 0, 2], ['KL', 2, 0], ['UR', 0, 0], ['UR', 0, 1], ['BL', 1, 1]] as $i => [$code, $before, $after]) {
            $add($staff[10 + $i], $code, $today->subDays($before), $today->addDays($after));
        }
        $add($staff[23], 'MS', $today, $today, ['start_time' => '09:00', 'end_time' => '11:00']);
        $add($staff[24], 'MS', $today, $today, ['start_time' => '14:30', 'end_time' => '16:00']);
        // A timed meeting with an overlapping, unverified errand (rule R3).
        $add($staff[23], 'UR', $today, $today, ['start_time' => '10:30', 'end_time' => '12:00', 'status' => 'pending']);
        $add($staff[25], 'KL', $today, $today, ['status' => 'pending']);
        $add($staff[26], 'CR', $today, $today->addDay(), ['status' => 'pending']);
        $add($staff[27], 'KL', $today, $today, ['status' => 'cancelled']);

        // History and near future. Each person's records are spaced apart, so none overlap.
        $weighted = ['CR', 'CR', 'CR', 'CS', 'CS', 'CK', 'KL', 'KL', 'MS', 'MS', 'UR', 'UR', 'BL', 'LL'];
        foreach (array_slice($staff, 0, 60) as $person) {
            $cursor = $today->subDays(190)->addDays($this->random->getInt(0, 30));
            while ($cursor->lt($today->addDays(35))) {
                $code = $weighted[$this->random->getInt(0, count($weighted) - 1)];
                $end = $cursor->addDays($code === 'MS' ? 0 : $this->random->getInt(0, 3));
                if ($end->lt($today->subDays(4)) || $cursor->gt($today->addDays(4))) {
                    $add($person, $code, $cursor, $end);
                }
                $cursor = $end->addDays($this->random->getInt(12, 45));
            }
        }
    }

    private function content(User $author): void
    {
        $today = CarbonImmutable::today();
        $categories = InfoCategory::query()->orderBy('sort_order')->get()->values();

        foreach ([
            ['Mesyuarat Jabatan Bil. 12/2026', 'Semua staf diminta hadir. Agenda akan dimaklumkan.', 'meeting', 'high', 'all_staff', 'published', true, 5],
            ['Penghantaran markah akhir', 'Sila hantar markah akhir sebelum tarikh tutup.', 'reminder', 'normal', 'all_staff', 'published', false, 8],
            ['Hari Inovasi JTMK', 'Pendaftaran penyertaan projek inovasi kini dibuka.', 'programme', 'normal', 'all_staff', 'published', false, 20],
            ['Semakan rekod kehadiran', 'Pentadbir diminta menyemak rekod yang belum disahkan.', 'instruction', 'high', 'admin_only', 'published', false, 10],
            ['Draf jadual bertugas', 'Draf untuk semakan.', 'department', 'low', 'admin_only', 'draft', false, 30],
        ] as [$title, $description, $category, $priority, $visibility, $status, $pinned, $days]) {
            Notice::query()->create([
                'title' => $title, 'description' => $description, 'category' => $category, 'priority' => $priority,
                'visibility' => $visibility, 'status' => $status, 'is_pinned' => $pinned,
                'publish_at' => $today->subDay(), 'expires_at' => $today->addDays($days)->endOfDay(), 'author_id' => $author->id,
            ]);
        }

        $meeting = $today->addDays(4);
        CalendarEvent::query()->create([
            'title' => 'Mesyuarat Jabatan Bil. 12/2026', 'type' => 'meeting', 'location' => 'Bilik Mesyuarat JTMK',
            'start_at' => $meeting->setTime(14, 30), 'end_at' => $meeting->setTime(16, 30),
            'is_all_day' => false, 'created_by' => $author->id,
        ]);

        foreach ([
            ['Hari Inovasi JTMK', 'programme', 11, 'Dewan Utama', 'all_staff'],
            ['Tarikh akhir penghantaran markah', 'deadline', 8, null, 'all_staff'],
            ['Semakan fail pentadbiran', 'important_date', 6, null, 'admin_only'],
        ] as [$title, $type, $days, $location, $visibility]) {
            $date = $today->addDays($days);
            CalendarEvent::query()->create([
                'title' => $title, 'type' => $type, 'location' => $location, 'visibility' => $visibility,
                'start_at' => $date, 'end_at' => $date->endOfDay(), 'is_all_day' => true, 'created_by' => $author->id,
            ]);
        }

        $christmas = CarbonImmutable::create($today->year, 12, 25);
        CalendarEvent::query()->create([
            'title' => 'Cuti Umum: Hari Krismas', 'type' => CalendarEvent::PUBLIC_HOLIDAY,
            'start_at' => $christmas, 'end_at' => $christmas?->endOfDay(), 'created_by' => $author->id,
        ]);

        foreach ([['Visi dan Misi JTMK', 0, true], ['Latar Belakang Jabatan', 0, false], ['Prosedur Mesyuarat Jabatan', 2, true], ['Garis Panduan Pengajaran dan Pembelajaran', 3, false]] as [$title, $category, $pinned]) {
            InfoArticle::query()->create([
                'info_category_id' => $categories[$category]->id, 'title' => $title, 'slug' => Str::slug($title),
                'body' => 'Kandungan contoh untuk pembangunan. Kandungan sebenar akan disediakan oleh jabatan.', 'is_pinned' => $pinned,
            ]);
        }

        foreach ([
            ['Borang Permohonan Cuti', 'pdf', 4, 'all_staff', true],
            ['Templat Laporan Aktiviti', 'docx', 4, 'all_staff', false],
            ['SOP Tuntutan Perjalanan', 'pdf', 2, 'all_staff', false],
            ['Templat Jadual Bertugas', 'xlsx', 2, 'admin_only', false],
            ['Senarai Semak Pelantikan Pentadbir', 'pdf', 2, 'super_admin_only', false],
        ] as [$title, $extension, $category, $visibility, $important]) {
            Document::query()->create([
                'info_category_id' => $categories[$category]->id, 'title' => $title, 'original_name' => Str::slug($title).'.'.$extension,
                'stored_path' => 'demo/'.Str::slug($title).'.'.$extension, 'mime_type' => 'application/octet-stream',
                'size_bytes' => 120_000, 'visibility' => $visibility, 'is_important' => $important, 'uploaded_by' => $author->id,
            ]);
        }

        foreach ([['Pejabat JTMK', '1200'], ['Unit ICT', '1450'], ['Pejabat Keselamatan', '1999']] as [$name, $extension]) {
            Contact::query()->create(['info_category_id' => $categories[5]->id, 'name' => $name, 'phone' => '03-0000 0000', 'extension' => $extension]);
        }

        foreach ([['Kehadiran Harian', 'daily_attendance', 1, 'confirmed'], ['Mesyuarat Jabatan', 'meeting', 2, 'handed_off'], ['Peringatan Markah', 'reminder', 0, 'draft']] as [$title, $type, $days, $status]) {
            Announcement::query()->create([
                'title' => $title, 'type' => $type, 'body' => 'Teks contoh untuk pembangunan.', 'announcement_date' => $today->subDays($days),
                'status' => $status, 'created_by' => $author->id,
            ]);
        }
    }
}
