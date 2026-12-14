<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const array PERMISSIONS = [
        'action-plans.view' => [Role::Staff, Role::Admin, Role::SuperAdmin],
        'action-plans.manage' => [Role::SuperAdmin],
    ];

    public function up(): void
    {
        Schema::create('action_plans', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            // The dates as they were planned. A new date is in postponed_to.
            $table->date('start_date')->index();
            $table->date('end_date');
            $table->string('session', 100)->nullable();
            $table->string('committee')->nullable();
            $table->string('kpi')->nullable();
            $table->string('budget')->nullable();
            $table->string('status', 20)->default('planned');
            $table->date('postponed_to')->nullable();
            $table->string('note', 1000)->nullable();
            // A meeting, for example, has neither.
            $table->boolean('needs_proposal')->default(true);
            $table->boolean('needs_report')->default(true);
            // When the printed copy was received.
            $table->timestamp('proposal_hardcopy_at')->nullable();
            $table->timestamp('report_hardcopy_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // The people who receive the notifications and send the documents.
        Schema::create('action_plan_staff', function (Blueprint $table) {
            $table->foreignId('action_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->primary(['action_plan_id', 'staff_id']);
        });

        Schema::create('action_plan_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_plan_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('status', 20)->default('submitted')->index();
            // Goes up with each upload, so that nobody verifies a file that was replaced in the meantime.
            $table->unsignedInteger('version')->default(1);
            $table->string('return_note', 500)->nullable();
            $table->string('original_name');
            $table->string('mime_type', 150);
            $table->unsignedInteger('size_bytes');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('uploaded_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['action_plan_id', 'kind']);
        });

        // In pieces, as in document_chunks.
        Schema::create('action_plan_document_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('action_plan_document_id')->constrained(indexName: 'plan_chunks_document_foreign')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->mediumText('data');
            $table->unique(['action_plan_document_id', 'position'], 'plan_chunks_unique');
        });

        // RolePermissionSeeder leaves existing roles alone, so they are changed here. A new database has no roles yet.
        foreach (self::PERMISSIONS as $name => $roles) {
            foreach (DB::table('roles')->whereIn('name', array_column($roles, 'value'))->pluck('id') as $roleId) {
                DB::table('permissions')->insertOrIgnore(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('role_has_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => DB::table('permissions')->where('name', $name)->value('id')]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', array_keys(self::PERMISSIONS))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('action_plan_document_chunks');
        Schema::dropIfExists('action_plan_documents');
        Schema::dropIfExists('action_plan_staff');
        Schema::dropIfExists('action_plans');
    }
};
