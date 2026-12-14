<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The photos are in the database, because the container on Vercel keeps no files. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_photos', function (Blueprint $table) {
            $table->foreignId('staff_id')->primary()->constrained('staff')->cascadeOnDelete();
            $table->mediumText('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_photos');
    }
};
