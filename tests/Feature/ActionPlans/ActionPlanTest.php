<?php

use App\Enums\ActionPlanStatus;
use App\Enums\Role;
use App\Models\ActionPlan;
use App\Models\ActionPlanDocument;
use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo('2026-12-14 10:00');
    $this->owner = userWithRole(Role::SuperAdmin);
    $this->user = planUser('STAF AHLI');
    $this->other = planUser('STAF LAIN');
});

function planUser(string $name, Role $role = Role::Staff): User
{
    $user = userWithRole($role);
    $user->forceFill(['staff_id' => Staff::factory()->create(['full_name' => $name])->id])->save();

    return $user;
}

/**
 * @param  array<string, mixed>  $changes
 * @return array<string, mixed>
 */
function planForm(array $changes = []): array
{
    return ['title' => 'Bengkel Rangkaian', 'start_date' => '2026-12-20', 'end_date' => '', 'committee' => 'KPro', 'status' => 'planned', 'needs_proposal' => '1', 'needs_report' => '1', ...$changes];
}

/**
 * A program that the first staff user is in charge of.
 *
 * @param  array<string, mixed>  $changes
 */
function plan(array $changes = []): ActionPlan
{
    test()->actingAs(test()->owner)->post(route('action-plans.store'), planForm(['staff_ids' => [test()->user->staff_id], ...$changes]))->assertSessionHasNoErrors();

    return ActionPlan::query()->latest('id')->firstOrFail();
}

function sendDocument(ActionPlan $plan, string $kind = 'proposal', string $text = 'kertas kerja'): ActionPlanDocument
{
    $file = UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\n{$text}\n%%EOF");
    test()->actingAs(test()->user)->post(route('action-plans.documents.store', [$plan, $kind]), ['file' => $file])->assertSessionHasNoErrors();

    return $plan->documents()->where('kind', $kind)->sole();
}

/** @return list<string> */
function planNotices(User $user): array
{
    return UserNotification::query()->where('user_id', $user->id)->orderBy('id')->pluck('type')->all();
}

it('lets only a Super Admin add, change and delete programs', function () {
    $plan = plan();
    expect($plan->end_date->toDateString())->toBe('2026-12-20')->and($plan->staff->modelKeys())->toBe([$this->user->staff_id]);

    foreach ([$this->user, userWithRole(Role::Admin)] as $reader) {
        $this->actingAs($reader)->post(route('action-plans.store'), planForm())->assertForbidden();
        $this->put(route('action-plans.update', $plan), planForm())->assertForbidden();
        $this->delete(route('action-plans.destroy', $plan))->assertForbidden();
        $this->getJson(route('action-plans.report', ['year' => 2026]))->assertForbidden();
    }

    $this->actingAs($this->owner)->put(route('action-plans.update', $plan), planForm(['title' => 'Bengkel IoT', 'staff_ids' => [$this->other->staff_id]]))->assertSessionHasNoErrors();
    expect($plan->refresh()->title)->toBe('Bengkel IoT')
        ->and(planNotices($this->other))->toBe(['plan_assigned'])
        // Somebody who was taken off cannot open it any more.
        ->and(planNotices($this->user))->toBe([]);

    $this->delete(route('action-plans.destroy', $plan));
    expect(ActionPlan::query()->count())->toBe(0)->and(UserNotification::query()->count())->toBe(0);
});

it('shows staff only the programs they are in charge of', function () {
    $plan = plan();
    sendDocument($plan);

    $this->get(route('action-plans.index'))->assertInertia(fn (Assert $page) => $page->has('plans', 1)->where('summary', null)->where('staff', [])->where('plans.0.can_respond', true));
    $this->get(route('action-plans.documents.show', [$plan, 'proposal']))->assertOk();

    $this->actingAs($this->other)->get(route('action-plans.index'))->assertDontSee('Bengkel Rangkaian')->assertInertia(fn (Assert $page) => $page->has('plans', 0));
    $this->get(route('action-plans.documents.show', [$plan, 'proposal']))->assertForbidden();
    $this->patch(route('action-plans.progress', $plan), ['status' => 'done'])->assertForbidden();
    $this->post(route('action-plans.documents.store', [$plan, 'proposal']), ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertForbidden();

    // An Admin reads everything and changes nothing.
    $this->actingAs(userWithRole(Role::Admin))->get(route('action-plans.index'))->assertInertia(fn (Assert $page) => $page->has('plans', 1)->where('summary.total', 1)->where('plans.0.can_respond', false));
    $this->patch(route('action-plans.progress', $plan), ['status' => 'done'])->assertForbidden();
});

it('lets only a Super Admin verify a document, and tells the people in charge', function () {
    $plan = plan();
    $document = sendDocument($plan);
    expect(planNotices($this->owner))->toBe(['plan_submitted']);

    $verify = route('action-plans.documents.verify', [$plan, 'proposal']);
    foreach ([$this->user, userWithRole(Role::Admin)] as $reader) {
        $this->actingAs($reader)->patch($verify, ['version' => 1])->assertForbidden();
        $this->patch(route('action-plans.documents.sendBack', [$plan, 'proposal']), ['version' => 1, 'return_note' => 'x'])->assertForbidden();
        $this->patch(route('action-plans.documents.hardcopy', [$plan, 'proposal']), ['received' => true])->assertForbidden();
    }

    $this->actingAs($this->owner)->patch($verify, ['version' => 1])->assertSessionHasNoErrors();
    expect($document->refresh()->status->value)->toBe('verified')
        ->and(planNotices($this->owner))->toBe([])
        ->and(planNotices($this->user))->toBe(['plan_assigned', 'plan_verified'])
        ->and(AuditLog::query()->where('event', 'plan_document_verified')->count())->toBe(1);

    // A verified file stays as it is.
    $this->actingAs($this->user)->post(route('action-plans.documents.store', [$plan, 'proposal']), ['file' => UploadedFile::fake()->create('baharu.pdf', 5)])->assertSessionHasErrors('file');
});

it('sends a document back with a reason until a new file arrives', function () {
    $plan = plan();
    sendDocument($plan);
    $return = route('action-plans.documents.sendBack', [$plan, 'proposal']);

    $this->actingAs($this->owner)->patch($return, ['version' => 1])->assertSessionHasErrors('return_note');
    $this->patch($return, ['version' => 1, 'return_note' => 'Tiada bajet'])->assertSessionHasNoErrors();
    expect(planNotices($this->user))->toBe(['plan_assigned', 'plan_returned'])->and($plan->refresh()->tasks())->toBe(['proposal']);

    $document = sendDocument($plan, text: 'dengan bajet');
    expect($document)->version->toBe(2)->return_note->toBeNull()->and($plan->refresh()->tasks())->toBe([])
        ->and($this->get(route('action-plans.documents.show', [$plan, 'proposal']))->streamedContent())->toContain('dengan bajet');

    // A page that still shows the first file cannot verify the second one.
    $this->actingAs($this->owner)->patch(route('action-plans.documents.verify', [$plan, 'proposal']), ['version' => 1])->assertSessionHasErrors('version');
});

it('notes the printed copies apart from the files', function () {
    $plan = plan();
    $this->patch(route('action-plans.documents.hardcopy', [$plan, 'report']), ['received' => true])->assertSessionHasNoErrors();
    expect($plan->refresh()->report_hardcopy_at)->not->toBeNull()->and($plan->proposal_hardcopy_at)->toBeNull();

    $this->patch(route('action-plans.documents.hardcopy', [$plan, 'report']), ['received' => false]);
    expect($plan->refresh()->report_hardcopy_at)->toBeNull();
});

it('lets the people in charge postpone or cancel a program with a reason', function () {
    $plan = plan();
    $progress = route('action-plans.progress', $plan);

    $this->actingAs($this->user)->patch($progress, ['status' => 'postponed', 'postponed_to' => '2027-01-10'])->assertSessionHasErrors('note');
    // Only the status can be changed, whatever else is sent.
    $this->patch($progress, ['status' => 'postponed', 'postponed_to' => '2027-01-10', 'note' => 'Kekangan masa', 'title' => 'Lain'])->assertSessionHasNoErrors();
    expect($plan->refresh())->status->toBe(ActionPlanStatus::Postponed)->title->toBe('Bengkel Rangkaian')
        ->and($plan->postponed_to?->toDateString())->toBe('2027-01-10')
        ->and(planNotices($this->owner))->toBe(['plan_progress']);

    // It keeps the new date once it took place.
    $this->patch($progress, ['status' => 'done', 'note' => '']);
    expect($plan->refresh()->postponed_to?->toDateString())->toBe('2027-01-10');

    $this->patch($progress, ['status' => 'cancelled', 'note' => 'Tiada peruntukan']);
    expect($plan->refresh()->tasks())->toBe([])->and($plan->postponed_to)->toBeNull();
    $this->post(route('action-plans.documents.store', [$plan, 'proposal']), ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertSessionHasErrors('file');
});

it('knows what the people in charge have to do', function (array $details, array $tasks) {
    expect(plan($details)->tasks())->toBe($tasks);
})->with([
    'before the program' => [[], ['proposal']],
    'after the program' => [['start_date' => '2026-12-01'], ['proposal', 'report', 'status']],
    'on the day itself' => [['start_date' => '2026-12-14'], ['proposal']],
    'a meeting' => [['start_date' => '2026-12-01', 'status' => 'done', 'needs_proposal' => null, 'needs_report' => null], []],
    'done' => [['status' => 'done'], ['proposal', 'report']],
    'without a new date' => [['start_date' => '2026-12-01', 'status' => 'postponed', 'note' => 'x'], ['proposal']],
]);

it('counts the work of each person beside the menu', function () {
    $plan = plan();
    $this->actingAs($this->user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('notifications.plan_tasks', 1)->where('notifications.waiting_plans', 0));
    sendDocument($plan);
    $this->actingAs($this->user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('notifications.plan_tasks', 0));
    $this->actingAs($this->owner)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('notifications.plan_tasks', 0)->where('notifications.waiting_plans', 1));

    $item = UserNotification::query()->where('user_id', $this->owner->id)->sole();
    $this->post(route('notifications.open', $item))->assertRedirect(route('action-plans.index', ['year' => 2026, 'search' => 'Bengkel Rangkaian']));
});

it('gives a Super Admin the whole year for the PDF', function () {
    $plan = plan();
    sendDocument($plan);
    plan(['title' => 'Mesyuarat', 'start_date' => '2026-01-07', 'needs_proposal' => null, 'needs_report' => null, 'status' => 'done']);
    plan(['title' => 'Digugurkan', 'status' => 'cancelled', 'note' => 'x']);
    plan(['title' => 'Tahun depan', 'start_date' => '2027-01-07']);

    $this->actingAs($this->owner)->getJson(route('action-plans.report', ['year' => 2026]))->assertOk()
        ->assertJsonCount(3, 'plans')->assertJsonPath('plans.0.title', 'Mesyuarat')
        ->assertJsonPath('summary.total', 3)->assertJsonPath('summary.statuses.cancelled', 1)
        ->assertJsonPath('summary.documents.0', ['kind' => 'proposal', 'needed' => 1, 'verified' => 0, 'submitted' => 1, 'hardcopy' => 0]);
    expect(AuditLog::query()->where('event', 'plan_exported')->count())->toBe(1);
});

it('filters the list', function () {
    sendDocument(plan());
    plan(['title' => 'Gotong-royong', 'committee' => 'JK Eksa', 'start_date' => '2026-02-01', 'status' => 'done']);
    $this->actingAs($this->owner);

    foreach ([['search' => 'eksa'], ['status' => 'done'], ['show' => 'waiting'], ['show' => 'tasks']] as $filter) {
        $this->get(route('action-plans.index', $filter))->assertInertia(fn (Assert $page) => $page->has('plans', 1));
    }

    $this->get(route('action-plans.index', ['year' => 2025]))->assertInertia(fn (Assert $page) => $page->has('plans', 0)->where('years', [2026, 2025]));
});

it('does not accept wrong programs or files', function (array $changes, string $field) {
    $this->actingAs($this->owner)->post(route('action-plans.store'), planForm($changes))->assertSessionHasErrors($field);
})->with([
    'no title' => [['title' => ''], 'title'],
    'an end before the start' => [['end_date' => '2026-12-01'], 'end_date'],
    'an unknown status' => [['status' => 'x'], 'status'],
    'cancelled without a reason' => [['status' => 'cancelled'], 'note'],
    'an unknown person' => [['staff_ids' => [999999]], 'staff_ids.0'],
]);

it('accepts only PDF and Word files', function () {
    $plan = plan();
    $this->actingAs($this->user)->post(route('action-plans.documents.store', [$plan, 'proposal']), ['file' => UploadedFile::fake()->create('a.exe', 5)])->assertSessionHasErrors('file');
    $this->post(route('action-plans.documents.store', [$plan, 'proposal']), ['file' => UploadedFile::fake()->create('a.docx', 5)])->assertSessionHasNoErrors();
    $this->post("/action-plans/{$plan->id}/documents/lain", ['file' => UploadedFile::fake()->create('a.pdf', 5)])->assertNotFound();
});
