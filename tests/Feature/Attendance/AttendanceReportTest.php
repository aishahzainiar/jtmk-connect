<?php

use App\Enums\Role;
use App\Models\AttendanceReport;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\Settings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-14 10:00');
    $this->owner = userWithRole(Role::SuperAdmin);
    $this->user = reportUser(Role::Staff, 'STAF AHLI');
    $this->head = reportUser(Role::Staff, 'KETUA CONTOH', ['position' => 'Ketua Jabatan']);
    app(Settings::class)->set('head_staff_id', $this->head->staff_id);
});

/**
 * @param  array<string, mixed>  $details
 */
function reportUser(Role $role, string $name, array $details = []): User
{
    $user = userWithRole($role);
    $user->forceFill(['staff_id' => Staff::factory()->create(['full_name' => $name, ...$details])->id])->save();

    return $user;
}

function pdf(string $text = 'laporan'): UploadedFile
{
    return UploadedFile::fake()->createWithContent('laporan.pdf', "%PDF-1.4\n{$text}\n%%EOF");
}

function reportOf(User $user, string $month = '2026-11'): AttendanceReport
{
    test()->actingAs($user)->post(route('attendance-reports.store'), ['month' => $month, 'file' => pdf()])->assertSessionHasNoErrors();

    return AttendanceReport::query()->latest('id')->firstOrFail();
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function signature(AttendanceReport $report, array $changes = []): array
{
    return ['password' => 'password', 'fingerprint' => $report->currentFile()->fingerprint, 'file' => pdf('ditandatangani'), ...$changes];
}

it('lets staff upload a report for themselves only', function () {
    $other = Staff::factory()->create();
    $this->actingAs($this->user)->post(route('attendance-reports.store'), ['staff_id' => $other->id, 'month' => '2026-11', 'file' => pdf()])->assertSessionHasNoErrors();

    $report = AttendanceReport::query()->sole();
    expect($report->staff_id)->toBe($this->user->staff_id)->and($report->isSigned())->toBeFalse()
        ->and($this->get(route('attendance-reports.view', $report))->assertOk()->streamedContent())->toContain('laporan');
});

it('shows each report to its owner, administrators and the head of department only', function () {
    $report = reportOf($this->user);

    foreach ([$this->user, userWithRole(Role::Admin), $this->owner, $this->head] as $reader) {
        $this->actingAs($reader)->get(route('attendance-reports.index'))->assertInertia(fn (Assert $page) => $page->has('reports.data', 1));
        $this->get(route('attendance-reports.download', $report))->assertOk();
    }

    foreach ([reportUser(Role::Staff, 'STAF LAIN'), userWithRole(Role::Staff)] as $stranger) {
        $this->actingAs($stranger)->get(route('attendance-reports.index'))->assertDontSee('STAF AHLI')->assertInertia(fn (Assert $page) => $page->has('reports.data', 0));
        $this->get(route('attendance-reports.view', $report))->assertForbidden();
        $this->get(route('attendance-reports.download', $report))->assertForbidden();
    }
});

it('lets only the head of department sign, with the password', function () {
    $report = reportOf($this->user);

    foreach ([$this->user, reportUser(Role::Admin, 'ADMIN'), $this->owner] as $other) {
        $this->actingAs($other)->post(route('attendance-reports.sign', $report), signature($report))->assertForbidden();
    }

    $this->actingAs($this->head)->post(route('attendance-reports.sign', $report), signature($report, ['password' => 'salah']))->assertSessionHasErrors('password');
    expect($report->refresh()->isSigned())->toBeFalse();

    $this->post(route('attendance-reports.sign', $report), signature($report))->assertSessionHasNoErrors();
    expect($report->refresh())->signed_name->toBe('KETUA CONTOH')->signed_position->toBe('Ketua Jabatan')
        ->and($report->files()->count())->toBe(2)
        ->and(AuditLog::query()->where('event', 'report_signed')->count())->toBe(1);

    // Everyone now receives the signed file, and it cannot be signed again.
    expect($this->actingAs($this->user)->get(route('attendance-reports.download', $report))->streamedContent())->toContain('ditandatangani');
    $this->actingAs($this->head)->post(route('attendance-reports.sign', $report), signature($report))->assertForbidden();
});

it('does not let a head of department who left or was replaced sign or read', function (string $how) {
    $report = reportOf($this->user);
    $how === 'left' ? $this->head->staff->update(['employment_status' => 'retired']) : app(Settings::class)->set('head_staff_id', 0);

    $this->actingAs($this->head->refresh())->post(route('attendance-reports.sign', $report), signature($report))->assertForbidden();
    $this->get(route('attendance-reports.view', $report))->assertForbidden();
})->with(['left', 'replaced']);

it('does not accept a signature on a file that was replaced in the meantime', function () {
    $report = reportOf($this->user);
    $old = signature($report);
    $this->actingAs($this->owner)->put(route('attendance-reports.update', $report), ['staff_id' => $report->staff_id, 'month' => '2026-11', 'file' => pdf('baharu')])->assertSessionHasNoErrors();

    $this->actingAs($this->head)->post(route('attendance-reports.sign', $report), $old)->assertSessionHasErrors('file');
    expect($report->refresh()->isSigned())->toBeFalse();
});

it('removes the signature when the report itself changes, and keeps it for a new note', function () {
    $report = reportOf($this->user);
    $this->actingAs($this->head)->post(route('attendance-reports.sign', $report), signature($report));
    $this->actingAs($this->owner);

    $this->put(route('attendance-reports.update', $report), ['staff_id' => $report->staff_id, 'month' => '2026-11', 'note' => 'Salinan kedua'])->assertSessionHasNoErrors();
    expect($report->refresh()->isSigned())->toBeTrue();

    $this->put(route('attendance-reports.update', $report), ['staff_id' => $report->staff_id, 'month' => '2026-10'])->assertSessionHasNoErrors();
    expect($report->refresh()->isSigned())->toBeFalse()->and($report->files()->count())->toBe(1);
});

it('lets only a Super Admin add for others, change and delete', function () {
    $report = reportOf($this->user);
    $form = ['staff_id' => $this->head->staff_id, 'month' => '2026-11', 'file' => pdf()];

    foreach ([$this->user, reportUser(Role::Admin, 'ADMIN'), $this->head] as $other) {
        $this->actingAs($other)->put(route('attendance-reports.update', $report), $form)->assertForbidden();
        $this->delete(route('attendance-reports.destroy', $report))->assertForbidden();
    }

    $this->actingAs($this->owner)->post(route('attendance-reports.store'), $form)->assertSessionHasNoErrors();
    $this->delete(route('attendance-reports.destroy', $report))->assertSessionHasNoErrors();
    expect(AttendanceReport::query()->sole()->staff_id)->toBe($this->head->staff_id);

    // After it is deleted, the same month can be uploaded again.
    reportOf($this->user);
});

it('does not accept wrong reports', function (array $changes, string $field) {
    reportOf($this->user, '2026-10');
    $this->post(route('attendance-reports.store'), ['month' => '2026-11', 'file' => pdf(), ...$changes])->assertSessionHasErrors($field);
})->with([
    'no file' => [['file' => null], 'file'],
    'a Word file' => [fn () => ['file' => UploadedFile::fake()->create('laporan.docx', 5)], 'file'],
    'something else with the name of a PDF' => [fn () => ['file' => UploadedFile::fake()->createWithContent('laporan.pdf', '<html></html>')], 'file'],
    'a locked PDF' => [fn () => ['file' => pdf('/Encrypt 5 0 R')], 'file'],
    'a month still to come' => [['month' => '2027-01'], 'month'],
    'the same month twice' => [['month' => '2026-10'], 'month'],
]);

it('refuses an account without a staff record', function () {
    $this->actingAs(userWithRole(Role::Staff))->post(route('attendance-reports.store'), ['month' => '2026-11', 'file' => pdf()])->assertSessionHasErrors('staff_id');
});

it('tells the head of department about a new report, and the owner about the signature', function () {
    $types = fn (User $user): array => UserNotification::query()->where('user_id', $user->id)->pluck('type')->all();
    $report = reportOf($this->user);
    expect($types($this->head))->toBe(['report_waiting'])->and($types($this->owner))->toBe([]);

    $this->actingAs($this->head)->get(route('attendance-reports.index'))->assertInertia(fn (Assert $page) => $page->where('notifications.waiting_reports', 1)
        ->where('stamp.name', 'KETUA CONTOH')->where('reports.data.0.fingerprint', $report->currentFile()->fingerprint));
    $this->actingAs($this->owner)->get(route('attendance-reports.index'))->assertInertia(fn (Assert $page) => $page->where('stamp', null)->where('reports.data.0.fingerprint', null));
    $this->actingAs($this->head);
    $this->post(route('attendance-reports.sign', $report), signature($report));
    expect($types($this->head))->toBe([])->and($types($this->user))->toBe(['report_signed']);

    $this->actingAs($this->user)->post(route('notifications.open', UserNotification::query()->sole()))->assertRedirect(route('attendance-reports.index'));
});

it('lets a Super Admin choose the head of department', function () {
    $settings = ['department_name' => 'JTMK', 'announcement_footer' => '-', 'medical_leave_visibility' => 'generic', 'whatsapp_merge_leave' => '1', 'working_days' => ['1']];

    $this->actingAs($this->owner)->put(route('system.update'), [...$settings, 'head_staff_id' => $this->user->staff_id])->assertSessionHasNoErrors();
    expect(app(Settings::class)->get('head_staff_id'))->toBe($this->user->staff_id)
        ->and(AuditLog::query()->where('event', 'settings_updated')->sole()->attribute_changes->get('attributes')['head_staff_id'])->toBe('STAF AHLI');

    $this->put(route('system.update'), [...$settings, 'head_staff_id' => '999999'])->assertSessionHasErrors('head_staff_id');
    $this->put(route('system.update'), [...$settings, 'head_staff_id' => ''])->assertSessionHasNoErrors();
    expect(app(Settings::class)->get('head_staff_id'))->toBe(0);
});

/** @return array<string, string> name => contents */
function unzip(TestResponse $response): array
{
    $zip = new ZipArchive;
    $path = $response->assertOk()->baseResponse->getFile()->getPathname();
    $zip->open($path);
    $files = [];

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $files[(string) $zip->getNameIndex($i)] = (string) $zip->getFromIndex($i);
    }

    $zip->close();
    unlink($path);

    return $files;
}

it('lets a Super Admin download every uploaded file, and every signed one', function () {
    $other = reportUser(Role::Staff, 'RAJ A/L CONTOH');
    reportOf($other);
    reportOf($other, '2026-10');
    $report = reportOf($this->user);
    $this->actingAs($this->head)->post(route('attendance-reports.sign', $report), signature($report))->assertSessionHasNoErrors();

    // Left behind by a download that broke off.
    $old = storage_path('app/private/archives/lama.zip');
    File::ensureDirectoryExists(dirname($old));
    File::put($old, '');
    touch($old, time() - 7200);

    $this->actingAs($this->owner);
    $all = unzip($this->get(route('attendance-reports.archive', 'uploaded')));
    expect(File::exists($old))->toBeFalse()
        ->and($all)->toHaveCount(3)->toHaveKey('Laporan Kehadiran 2026-11 - RAJ A-L CONTOH.pdf')
        ->and($all['Laporan Kehadiran 2026-11 - STAF AHLI.pdf'])->toContain('laporan')
        ->and(unzip($this->get(route('attendance-reports.archive', ['uploaded', 'month' => '2026-10']))))->toHaveCount(1);

    $signed = unzip($this->get(route('attendance-reports.archive', 'signed')));
    expect(array_keys($signed))->toBe(['Laporan Kehadiran 2026-11 - STAF AHLI (ditandatangani).pdf'])
        ->and(array_values($signed)[0])->toContain('ditandatangani')
        ->and(AuditLog::query()->where('event', 'reports_downloaded')->count())->toBe(3);

    $this->get(route('attendance-reports.archive', ['signed', 'month' => '2026-10']))->assertNotFound();
    $this->get(route('attendance-reports.index', ['month' => '2026-11']))->assertInertia(fn (Assert $page) => $page
        ->where('archives.0', ['kind' => 'uploaded', 'count' => 2, 'is_too_large' => false])->where('archives.1.count', 1));

    // The uploaded file stays available beside the signed one.
    expect($this->get(route('attendance-reports.original', $report))->assertOk()->streamedContent())->not->toContain('ditandatangani');
});

it('keeps the downloads of everybody from other people', function () {
    $report = reportOf($this->user);

    foreach ([$this->user, $this->head, userWithRole(Role::Admin)] as $reader) {
        $this->actingAs($reader)->get(route('attendance-reports.archive', 'uploaded'))->assertForbidden();
        $this->get(route('attendance-reports.index'))->assertInertia(fn (Assert $page) => $page->where('archives', null));
    }

    $this->actingAs(reportUser(Role::Staff, 'STAF LAIN'))->get(route('attendance-reports.original', $report))->assertForbidden();
});

it('downloads the report of somebody with a slash in their name', function () {
    $report = reportOf(reportUser(Role::Staff, 'RAJ A/L CONTOH'));
    $this->get(route('attendance-reports.download', $report))->assertOk();

    $report->files()->update(['original_name' => 'Laporan Kehadiran 2026-11 - RAJ A/L CONTOH.pdf']);
    $this->get(route('attendance-reports.download', $report))->assertOk();
});
