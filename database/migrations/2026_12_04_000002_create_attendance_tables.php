<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 10)->unique();
            $table->string('kind', 20);
            $table->string('colour', 7);
            $table->string('icon', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('count_priority')->default(100);
            $table->boolean('is_sensitive')->default(false);
            $table->boolean('is_exclusive')->default(false);
            $table->boolean('include_in_whatsapp')->default(true);
            $table->string('wa_prefix', 20)->nullable();
            $table->string('wa_suffix', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('attendance_categories')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('details')->nullable();
            $table->text('private_remarks')->nullable();
            $table->string('status', 20)->default('confirmed');
            $table->string('source', 20)->default('manual');
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['staff_id', 'start_date', 'end_date']);
            $table->index(['status', 'start_date', 'end_date']);
            $table->index(['category_id', 'start_date']);
        });

        DB::statement('ALTER TABLE attendance_records ADD CONSTRAINT attendance_dates_in_order CHECK (end_date >= start_date)');
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
        Schema::dropIfExists('attendance_categories');
    }
};
