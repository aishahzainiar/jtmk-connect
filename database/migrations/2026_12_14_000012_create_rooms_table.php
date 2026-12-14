<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            // lab or lecture
            $table->string('type', 20);
            $table->string('name')->unique();
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->text('description')->nullable();
            // One item on each line.
            $table->text('equipment')->nullable();
            $table->foreignId('supervisor_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();
        });

        // The rooms that the department has. Administrators fill in the rest.
        foreach (['lab' => ['Makmal', 11], 'lecture' => ['Bilik Kuliah', 9]] as $type => [$name, $count]) {
            foreach (range(1, $count) as $number) {
                DB::table('rooms')->insert([
                    'type' => $type, 'name' => "{$name} {$number}", 'sort_order' => $number,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
