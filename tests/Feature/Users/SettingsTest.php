<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Support\Settings;

const NEW_SETTINGS = [
    'department_name' => 'JTMK',
    'announcement_footer' => '- PKS JTMK -',
    'medical_leave_visibility' => 'hidden',
    'whatsapp_merge_leave' => '1',
    'working_days' => ['5', '1', '2', '3'],
];

it('saves settings and records only what changed', function () {
    $this->actingAs(userWithRole(Role::SuperAdmin));
    app(Settings::class)->all();

    $this->put(route('system.update'), NEW_SETTINGS)->assertSessionHasNoErrors()->assertRedirect(route('system.index'));

    $settings = app(Settings::class);
    expect($settings->get('department_name'))->toBe('JTMK')
        ->and($settings->get('medical_leave_visibility'))->toBe('hidden')
        ->and($settings->get('whatsapp_merge_leave'))->toBeTrue()
        ->and($settings->get('working_days'))->toBe([1, 2, 3, 5]);

    $changes = AuditLog::query()->sole()->attribute_changes;
    expect(array_keys($changes?->get('attributes')))->toEqualCanonicalizing(['department_name', 'medical_leave_visibility', 'working_days'])
        ->and($changes?->get('old')['working_days'])->toBe([1, 2, 3, 4, 5]);

    // Saving the same values again adds nothing to the log.
    $this->put(route('system.update'), NEW_SETTINGS);
    expect(AuditLog::query()->count())->toBe(1);
});

it('rejects wrong values', function (string $field, mixed $value) {
    $this->actingAs(userWithRole(Role::SuperAdmin))
        ->put(route('system.update'), [...NEW_SETTINGS, $field => $value])->assertSessionHasErrors();

    expect(AuditLog::query()->count())->toBe(0);
})->with([
    ['department_name', ''], ['medical_leave_visibility', 'public'], ['working_days', []], ['working_days', [0]], ['working_days', [1, 1]],
]);

it('is for Super Admins only', function (Role $role) {
    $this->actingAs(userWithRole($role))->put(route('system.update'), NEW_SETTINGS)->assertForbidden();
})->with([Role::Staff, Role::Admin]);
