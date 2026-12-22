<?php

use App\Enums\AnnouncementStatus;
use App\Enums\BookingStatus;
use App\Enums\EmploymentStatus;
use App\Enums\PublicationStatus;
use App\Enums\RecordStatus;
use App\Enums\Role;
use App\Enums\Visibility;
use App\Models\ActionPlan;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\AttendanceRecord;
use App\Models\AttendanceReport;
use App\Models\CalendarEvent;
use App\Models\Contact;
use App\Models\Document;
use App\Models\DocumentLink;
use App\Models\InfoArticle;
use App\Models\Invitation;
use App\Models\Notice;
use App\Models\RoomBooking;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Support\Facades\File;

const EVERYONE = [Role::Staff, Role::Admin, Role::SuperAdmin];
const ADMINS = [Role::Admin, Role::SuperAdmin];
const OWNERS = [Role::SuperAdmin];

/** Model => ability => roles that have it, for an ordinary record that every staff member may see. */
function accessMatrix(): array
{
    $public = ['visibility' => Visibility::AllStaff];
    $managed = fn (array $extra = []): array => ['viewAny' => EVERYONE, 'view' => EVERYONE, 'create' => ADMINS, 'update' => ADMINS, 'delete' => ADMINS, ...$extra];

    return [
        [new Staff(['employment_status' => EmploymentStatus::Active]), $managed(['updateProfile' => ADMINS, 'restore' => ADMINS, 'export' => ADMINS])],
        [new AttendanceRecord(['status' => RecordStatus::Confirmed]), $managed(['create' => EVERYONE, 'update' => OWNERS, 'delete' => OWNERS])],
        [new AttendanceRecord(['status' => RecordStatus::Pending]), $managed(['view' => OWNERS, 'create' => EVERYONE, 'update' => OWNERS, 'delete' => OWNERS, 'verify' => OWNERS])],
        // Only the head of department signs, and that is a person and not a role. See AttendanceReportTest.
        [new AttendanceReport, ['viewAny' => EVERYONE, 'export' => OWNERS, 'viewEvery' => ADMINS, 'view' => ADMINS, 'create' => EVERYONE, 'update' => OWNERS, 'delete' => OWNERS, 'sign' => []]],
        // Staff see and answer for the programs they are in charge of. See ActionPlanTest.
        [new ActionPlan, ['viewAny' => EVERYONE, 'viewEvery' => ADMINS, 'view' => ADMINS, 'create' => OWNERS, 'update' => OWNERS, 'delete' => OWNERS, 'respond' => OWNERS, 'export' => OWNERS]],
        [new Announcement(['status' => AnnouncementStatus::Draft]), ['viewAny' => ADMINS, 'view' => ADMINS, 'create' => ADMINS, 'update' => ADMINS, 'delete' => ADMINS, 'share' => ADMINS]],
        [new AnnouncementTemplate, ['viewAny' => ADMINS, 'create' => ADMINS, 'update' => ADMINS, 'delete' => ADMINS]],
        [new Document($public), $managed(['download' => EVERYONE])],
        [new InfoArticle([...$public, 'status' => PublicationStatus::Published]), $managed()],
        [new InfoArticle([...$public, 'status' => PublicationStatus::Draft]), $managed(['view' => ADMINS])],
        [new Notice([...$public, 'status' => PublicationStatus::Published]), $managed(['create' => EVERYONE, 'publish' => ADMINS])],
        [new Notice([...$public, 'status' => PublicationStatus::Draft]), $managed(['view' => ADMINS, 'create' => EVERYONE, 'publish' => ADMINS])],
        [new Notice([...$public, 'status' => PublicationStatus::Published, 'expires_at' => now()->subDay()]), $managed(['view' => ADMINS, 'create' => EVERYONE])],
        [new CalendarEvent($public), $managed()],
        [new Contact($public), $managed()],
        [new DocumentLink($public), ['viewAny' => EVERYONE, 'create' => ADMINS, 'update' => ADMINS, 'delete' => ADMINS]],
        [new Invitation(['role' => Role::Staff]), ['create' => OWNERS, 'update' => OWNERS, 'delete' => OWNERS]],
        // Super Admins also appoint other people who approve. See RoomBookingTest.
        [(new RoomBooking)->forceFill(['status' => BookingStatus::Pending]), ['viewAny' => EVERYONE, 'create' => EVERYONE, 'manage' => OWNERS, 'decide' => OWNERS, 'update' => OWNERS, 'approve' => OWNERS, 'delete' => OWNERS]],
        [(new RoomBooking)->forceFill(['status' => BookingStatus::Approved]), ['update' => OWNERS, 'approve' => [], 'delete' => OWNERS]],
    ];
}

it('gives each role exactly the actions in the access matrix', function (Role $role) {
    $user = userWithRole($role);

    foreach (accessMatrix() as [$model, $abilities]) {
        foreach ($abilities as $ability => $roles) {
            $argument = in_array($ability, ['viewAny', 'create', 'export'], true) ? $model::class : $model;

            expect($user->can($ability, $argument))->toBe(
                in_array($role, $roles, true),
                "{$role->value} {$ability} ".class_basename($model),
            );
        }
    }
})->with(EVERYONE);

it('covers every policy ability in the matrix', function () {
    $covered = [];
    foreach (accessMatrix() as [$model, $abilities]) {
        $covered[class_basename($model)] = [...($covered[class_basename($model)] ?? []), ...array_keys($abilities)];
    }

    foreach (File::files(app_path('Policies')) as $file) {
        $name = $file->getBasename('Policy.php');
        // Rules about other accounts depend on both people. See UserManagementTest.
        if ($name === 'User') {
            continue;
        }

        $methods = array_map(
            fn (ReflectionMethod $method): string => $method->name,
            (new ReflectionClass("App\\Policies\\{$name}Policy"))->getMethods(ReflectionMethod::IS_PUBLIC),
        );
        expect(array_diff($methods, $covered[$name] ?? []))->toBe([], $name);
    }
});

it('keeps restricted items from roles below their level, even from people who manage them', function (Visibility $level, array $allowed) {
    foreach ([Document::class, InfoArticle::class, Notice::class, CalendarEvent::class, Contact::class] as $class) {
        $item = new $class(['visibility' => $level, ...(in_array($class, [InfoArticle::class, Notice::class], true) ? ['status' => PublicationStatus::Published] : [])]);

        foreach (EVERYONE as $role) {
            $user = userWithRole($role);
            foreach (['view', 'update', 'delete'] as $ability) {
                expect($user->can($ability, $item))->toBe(in_array($role, $allowed, true), "{$role->value} {$ability} {$class}");
            }
        }
    }
})->with([
    'admin only' => [Visibility::AdminOnly, ADMINS],
    'super admin only' => [Visibility::SuperAdminOnly, OWNERS],
]);

it('does not let cancelled records be edited or staff who left be seen by everyone', function () {
    $cancelled = new AttendanceRecord(['status' => RecordStatus::Cancelled]);
    $left = new Staff(['employment_status' => EmploymentStatus::Transferred]);

    expect(userWithRole(Role::SuperAdmin)->can('update', $cancelled))->toBeFalse()
        ->and(userWithRole(Role::Staff)->can('view', $cancelled))->toBeFalse()
        ->and(userWithRole(Role::Staff)->can('view', $left))->toBeFalse()
        ->and(userWithRole(Role::Admin)->can('view', $left))->toBeTrue();
});

it('gives a user without a role nothing', function () {
    $user = User::factory()->create();

    foreach (accessMatrix() as [$model, $abilities]) {
        foreach (array_keys($abilities) as $ability) {
            expect($user->can($ability, in_array($ability, ['viewAny', 'create', 'export'], true) ? $model::class : $model))->toBeFalse();
        }
    }
});
