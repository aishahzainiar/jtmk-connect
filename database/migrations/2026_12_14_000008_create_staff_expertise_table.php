<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_expertise', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            // One of App\Enums\Expertise
            $table->string('area', 30);
            $table->unique(['staff_id', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_expertise');
    }
};
