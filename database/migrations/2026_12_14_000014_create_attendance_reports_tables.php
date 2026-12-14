<?php

use App\Support\Settings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->restrictOnDelete();
            // For example 2026-12
            $table->char('month', 7)->index();
            $table->string('note', 500)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            // Who signed, as the name and position were on that day. Empty until the head of department signs.
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('signed_name')->nullable();
            $table->string('signed_position')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['staff_id', 'month']);
        });

        // The uploaded file, and after that the signed one. The first is never changed by a signature.
        Schema::create('attendance_report_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_report_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_signed')->default(false);
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_bytes');
            // SHA-256 of the contents
            $table->char('fingerprint', 64);
            $table->timestamps();
            $table->unique(['attendance_report_id', 'is_signed'], 'report_files_unique');
        });

        // In pieces, as in document_chunks.
        Schema::create('attendance_report_file_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_report_file_id')->constrained(indexName: 'report_chunks_file_foreign')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->mediumText('data');
            $table->unique(['attendance_report_file_id', 'position'], 'report_chunks_unique');
        });

        // Start with the person who has the position already. Super Admins can choose somebody else.
        $heads = DB::table('staff')->whereRaw('lower(position) = ?', ['ketua jabatan'])->where('employment_status', 'active')->whereNull('deleted_at')->pluck('id');

        if ($heads->count() === 1) {
            app(Settings::class)->set('head_staff_id', (int) $heads->first());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_report_file_chunks');
        Schema::dropIfExists('attendance_report_files');
        Schema::dropIfExists('attendance_reports');
        DB::table('settings')->where('key', 'head_staff_id')->delete();
        app(Settings::class)->flush();
    }
};
