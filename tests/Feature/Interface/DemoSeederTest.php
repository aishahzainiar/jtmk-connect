<?php

use App\Models\Staff;
use App\Models\User;
use Database\Seeders\Demo\DemoSeeder;

it('creates demo data for development and adds nothing the second time', function () {
    $this->seed(DemoSeeder::class);
    $staff = Staff::query()->count();

    $this->artisan('db:seed', ['--class' => DemoSeeder::class])->assertSuccessful();

    expect($staff)->toBeGreaterThan(50)->and(Staff::query()->count())->toBe($staff);
});

it('refuses to create demo data in production', function () {
    $this->app['env'] = 'production';

    expect(fn () => (new DemoSeeder)->run())->toThrow(RuntimeException::class)
        ->and(User::query()->count())->toBe(0);
});
