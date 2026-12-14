<?php

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\Staff;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => Notification::fake());

/** Sends an invitation as a Super Admin and returns the link in the email. */
function invite(string $email = 'baharu@example.com', Role $role = Role::Staff, ?Staff $staff = null): string
{
    test()->actingAs(User::role(Role::SuperAdmin)->first() ?? userWithRole(Role::SuperAdmin))
        ->post(route('users.invitations.store'), ['email' => $email, 'role' => $role->value, 'staff_id' => $staff?->id])
        ->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    return lastLink();
}

function lastLink(): string
{
    $url = Notification::sent(new AnonymousNotifiable, InvitationNotification::class)->last()->url();
    test()->post(route('logout'));

    return $url;
}

function acceptInvitation(string $link, string $password = 'kata-laluan-baharu'): TestResponse
{
    return test()->post($link, ['name' => 'Orang Baharu', 'password' => $password, 'password_confirmation' => $password]);
}

function assertLinkIsDead(string $link): void
{
    test()->get($link)->assertOk()->assertInertia(fn (Assert $page) => $page->component('auth/accept-invitation')->where('invitation', null));
    $users = User::query()->count();
    acceptInvitation($link);
    expect(User::query()->count())->toBe($users);
}

it('lets the invited person set their own password and log in', function () {
    $staff = Staff::factory()->create();
    $link = invite('Baharu@Example.com', Role::Admin, $staff);

    $this->get($link)->assertInertia(fn (Assert $page) => $page->where('invitation.email', 'baharu@example.com')->where('invitation.name', $staff->full_name));
    acceptInvitation($link)->assertRedirect(route('login'));

    $user = User::query()->where('email', 'baharu@example.com')->sole();
    expect($user->staff_id)->toBe($staff->id)
        ->and($user->getRoleNames()->all())->toBe(['admin'])
        ->and($user->is_active)->toBeTrue();
    $this->assertGuest();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'kata-laluan-baharu'])->assertRedirect(route('dashboard'));

    expect(AuditLog::query()->orderBy('id')->pluck('event')->all())->toBe(['invitation_sent', 'invitation_accepted', 'login']);
});

it('stores only a hash of the token', function () {
    $link = invite();
    $token = basename((string) parse_url($link, PHP_URL_PATH));

    expect(Invitation::query()->sole()->getAttributes()['token_hash'])->toBe(hash('sha256', $token))
        ->and(json_encode(AuditLog::query()->get()))->not->toContain($token);
});

it('ignores role, email and staff sent by the invited person', function () {
    $link = invite();

    $this->post($link, [
        'name' => 'X', 'password' => 'kata-laluan', 'password_confirmation' => 'kata-laluan',
        'role' => 'super-admin', 'email' => 'lain@example.com', 'is_active' => true,
    ]);

    $user = User::query()->where('email', 'baharu@example.com')->sole();
    expect($user->getRoleNames()->all())->toBe(['staff']);
});

it('works once only', function () {
    $link = invite();
    acceptInvitation($link)->assertRedirect(route('login'));

    assertLinkIsDead($link);
});

it('stops working after 72 hours', function () {
    $link = invite();
    $this->travel(73)->hours();

    assertLinkIsDead($link);
});

it('rejects a link that was changed', function () {
    $link = invite();

    assertLinkIsDead(preg_replace('/expires=\d+/', 'expires='.now()->addYear()->timestamp, $link));
    assertLinkIsDead(strtok($link, '?'));
    $this->get($link)->assertInertia(fn (Assert $page) => $page->where('invitation.email', 'baharu@example.com'));
});

it('replaces the old link when sent again and kills it when cancelled', function () {
    $old = invite();
    $invitation = Invitation::query()->sole();
    $admin = User::role(Role::SuperAdmin)->sole();

    $this->actingAs($admin)->post(route('users.invitations.resend', $invitation))->assertRedirect();
    $new = lastLink();
    assertLinkIsDead($old);
    $this->get($new)->assertInertia(fn (Assert $page) => $page->has('invitation.email'));

    $this->actingAs($admin)->delete(route('users.invitations.destroy', $invitation))->assertRedirect();
    $this->post(route('logout'));
    assertLinkIsDead($new);

    // A cancelled invitation stays cancelled.
    $this->actingAs($admin)->post(route('users.invitations.resend', $invitation))->assertForbidden();
});

it('refuses people who have an account or a valid invitation', function () {
    $existing = User::factory()->create();
    $staff = Staff::factory()->create();
    invite('satu@example.com', staff: $staff);
    $this->actingAs(User::role(Role::SuperAdmin)->sole());

    $this->post(route('users.invitations.store'), ['email' => $existing->email, 'role' => 'staff'])->assertSessionHasErrors('email');
    $this->post(route('users.invitations.store'), ['email' => 'satu@example.com', 'role' => 'staff'])->assertSessionHasErrors('email');
    $this->post(route('users.invitations.store'), ['email' => 'dua@example.com', 'role' => 'staff', 'staff_id' => $staff->id])->assertSessionHasErrors('staff_id');
    $this->post(route('users.invitations.store'), ['email' => 'dua@example.com', 'role' => 'boss'])->assertSessionHasErrors('role');

    // An expired one is replaced, so the list does not fill up with old rows.
    $this->travel(73)->hours();
    $this->post(route('users.invitations.store'), ['email' => 'satu@example.com', 'role' => 'staff', 'staff_id' => $staff->id])->assertSessionHasNoErrors();
    expect(Invitation::query()->waiting()->count())->toBe(1);
});

it('does not create a second account when the address was taken in the meantime', function () {
    $link = invite();
    User::factory()->create(['email' => 'baharu@example.com']);

    acceptInvitation($link)->assertSessionHasErrors('email');
    expect(Invitation::query()->sole()->accepted_at)->toBeNull();
});

it('saves nothing and says so when the mail server fails', function () {
    // A real attempt to reach a mail server that is not there.
    Notification::swap(new ChannelManager(app()));
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

    $this->actingAs(userWithRole(Role::SuperAdmin))->from(route('users.index', ['search' => 'a']))
        ->post(route('users.invitations.store'), ['email' => 'baharu@example.com', 'role' => 'staff'])
        ->assertStatus(303)->assertRedirect(route('users.index', ['search' => 'a']));

    expect(Invitation::query()->count())->toBe(0)
        ->and(AuditLog::query()->where('event', AuditEvent::InvitationSent)->count())->toBe(0);
});

it('writes the email in Malay with a link to the configured address', function () {
    config(['app.url' => 'https://connect.example.edu.my']);
    invite();

    $notification = Notification::sent(new AnonymousNotifiable, InvitationNotification::class)->sole();
    $html = (string) $notification->toMail(new AnonymousNotifiable)->render();

    expect($notification->locale)->toBe('ms')
        ->and($html)->toContain('https://connect.example.edu.my/invitation/', 'Terima jemputan', 'Terima kasih')
        ->not->toContain('Regards', 'having trouble', 'All rights');
});

it('limits how often links can be tried', function () {
    for ($i = 0; $i < 20; $i++) {
        $this->get('/invitation/salah-'.$i)->assertOk();
    }

    $this->get('/invitation/salah')->assertTooManyRequests();
});
