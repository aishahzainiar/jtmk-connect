<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->person = Staff::factory()->create(['full_name' => 'STAF PROFIL', 'date_of_birth' => '1980-05-17']);
    $this->self = User::factory()->create()->assignRole(Role::Staff->value);
    $this->self->forceFill(['staff_id' => $this->person->id])->save();
});

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function profileForm(array $changes = []): array
{
    return [
        'main_tasks' => "Pensyarah DFP\nPenasihat akademik", 'jtmk_tasks' => 'Penyelaras makmal', 'psis_tasks' => '', 'external_tasks' => '', 'other_tasks' => '', 'talents' => 'Fotografi',
        'education' => [
            ['level' => 'master', 'field' => 'Sains Komputer', 'institution' => 'UPM', 'year' => '2012'],
            ['level' => 'diploma', 'field' => 'Teknologi Maklumat', 'institution' => 'PSIS', 'year' => ''],
        ],
        'expertise' => ['', 'web'],
        ...$changes,
    ];
}

it('lets people fill in their own profile, which everyone can then read', function () {
    $this->actingAs($this->self)->put(route('staff.profile.update', $this->person), profileForm())
        ->assertSessionHasNoErrors()->assertRedirect(route('staff.profile', $this->person));

    $this->actingAs(userWithRole(Role::Staff))->get(route('staff.profile', $this->person))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('staff/profile')
            ->where('options', null)
            ->where('person.name', 'STAF PROFIL')
            ->where('person.areas', ['web'])
            ->where('profile.main_tasks', "Pensyarah DFP\nPenasihat akademik")
            ->where('profile.psis_tasks', null)
            // From the lowest level to the highest.
            ->where('profile.education.0', ['level' => 'diploma', 'field' => 'Teknologi Maklumat', 'institution' => 'PSIS', 'year' => null])
            ->where('profile.education.1.year', 2012))
        ->assertDontSee('1980');
});

it('lets administrators change any profile, and other staff only their own', function () {
    $other = Staff::factory()->create();

    $this->actingAs($this->self)->put(route('staff.profile.update', $other), profileForm())->assertForbidden();
    expect($other->profile)->toBeNull();

    $this->actingAs(userWithRole(Role::Admin))->put(route('staff.profile.update', $other), profileForm())->assertSessionHasNoErrors();
    expect($other->refresh()->profile->talents)->toBe('Fotografi');
});

it('never changes the official staff record', function () {
    $before = $this->person->only(['full_name', 'staff_no', 'designation', 'unit_id', 'email']);

    $this->actingAs($this->self)->put(route('staff.profile.update', $this->person), profileForm([
        'full_name' => 'NAMA LAIN', 'staff_no' => 'X-1', 'designation' => 'Pengarah', 'unit_id' => 999, 'email' => 'lain@example.com', 'employment_status' => 'retired',
    ]))->assertSessionHasNoErrors();

    expect($this->person->refresh()->only(array_keys($before)))->toBe($before)->and($this->person->employment_status->value)->toBe('active');
});

it('saves a photo, and can empty the profile again', function () {
    $this->actingAs($this->self)->put(route('staff.profile.update', $this->person), profileForm(['photo' => UploadedFile::fake()->image('a.jpg', 500, 400)]))->assertSessionHasNoErrors();
    expect($this->person->refresh()->photo)->not->toBeNull();

    // Without any qualification, the form sends nothing for it.
    $this->put(route('staff.profile.update', $this->person), ['main_tasks' => '', 'expertise' => ['']])->assertSessionHasNoErrors();
    expect($this->person->refresh()->profile->education)->toBe([])
        ->and($this->person->profile->main_tasks)->toBeNull()
        ->and($this->person->expertise)->toHaveCount(0);
});

it('does not accept impossible values', function (array $changes, string $field) {
    $this->actingAs($this->self)->put(route('staff.profile.update', $this->person), profileForm($changes))->assertSessionHasErrors($field);
    expect($this->person->refresh()->profile)->toBeNull();
})->with([
    'unknown level' => [['education' => [['level' => 'spm', 'field' => 'A', 'institution' => 'B']]], 'education.0.level'],
    'no field of study' => [['education' => [['level' => 'phd', 'field' => '', 'institution' => 'B']]], 'education.0.field'],
    'impossible year' => [['education' => [['level' => 'phd', 'field' => 'A', 'institution' => 'B', 'year' => '20122']]], 'education.0.year'],
    'too many' => [['education' => array_fill(0, 11, ['level' => 'phd', 'field' => 'A', 'institution' => 'B'])], 'education'],
    'text too long' => [['talents' => str_repeat('a', 2001)], 'talents'],
    'unknown expertise' => [['expertise' => ['cooking']], 'expertise.0'],
]);

it('hides the profile of people who left from other staff', function () {
    $left = Staff::factory()->create(['employment_status' => 'transferred']);

    $this->actingAs($this->self)->get(route('staff.profile', $left))->assertForbidden();
    $this->actingAs(userWithRole(Role::Admin))->get(route('staff.profile', $left))->assertOk();
});

it('links people to their own profile and writes changes to the audit log once', function () {
    $this->actingAs($this->self)->get(route('staff.experts'))->assertInertia(fn (Assert $page) => $page->where('mine', $this->person->id));
    $this->actingAs(userWithRole(Role::Staff))->get(route('staff.experts'))->assertInertia(fn (Assert $page) => $page->where('mine', null));

    $this->actingAs($this->self)->put(route('staff.profile.update', $this->person), profileForm());
    $this->put(route('staff.profile.update', $this->person), profileForm());
    expect(AuditLog::query()->where('event', 'staff_profile_updated')->count())->toBe(1);
});
