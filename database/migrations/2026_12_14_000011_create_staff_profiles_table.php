<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table) {
            $table->foreignId('staff_id')->primary()->constrained('staff')->cascadeOnDelete();
            // One item on each line.
            $table->text('main_tasks')->nullable();
            $table->text('jtmk_tasks')->nullable();
            $table->text('psis_tasks')->nullable();
            $table->text('external_tasks')->nullable();
            $table->text('other_tasks')->nullable();
            $table->text('talents')->nullable();
            // See StaffProfile for what is in it.
            $table->json('education')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_profiles');
    }
};
