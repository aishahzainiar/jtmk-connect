<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The files are kept in pieces in the database, like those of the information hub. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('announcements', function (Blueprint $table) {
            // Who must act: none, all or selected. The selected people are in announcement_staff.
            $table->string('action_for', 20)->default('none')->after('announcement_date');
        });

        Schema::create('announcement_staff', function (Blueprint $table) {
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->primary(['announcement_id', 'staff_id']);
        });

        Schema::create('announcement_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            // Part of the link in a message, so that links cannot be guessed.
            $table->ulid('link_key')->unique();
            $table->string('original_name');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('announcement_file_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_file_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->mediumText('data');
            $table->unique(['announcement_file_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_file_chunks');
        Schema::dropIfExists('announcement_files');
        Schema::dropIfExists('announcement_staff');
        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('action_for');
        });
    }
};
