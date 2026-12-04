<?php

namespace Database\Factories;

use App\Models\Staff;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'staff_no' => fake()->unique()->numerify('PSIS-####'),
            'full_name' => mb_strtoupper(fake()->name()),
            'designation' => 'Pensyarah DH44',
            'position' => 'Pensyarah',
            'unit_id' => fn () => Unit::query()->firstOrCreate(['code' => 'UJI'], ['name' => 'Unit Ujian'])->id,
            'email' => fake()->unique()->safeEmail(),
            'phone' => '03-0000 1200',
            'employment_status' => 'active',
        ];
    }
}
