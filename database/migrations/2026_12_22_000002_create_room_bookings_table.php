<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            // Whole hours from 8 to 18. The booking ends when end_hour starts.
            $table->unsignedTinyInteger('start_hour');
            $table->unsignedTinyInteger('end_hour');
            $table->string('purpose');
            // pending or approved. A refused application is deleted.
            $table->string('status', 20);
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'date']);
            $table->index('status');
        });

        // The department also books its meeting room here.
        if (! DB::table('rooms')->where('type', 'meeting')->exists()) {
            DB::table('rooms')->insert([
                'type' => 'meeting', 'name' => 'Bilik Mesyuarat JTMK', 'sort_order' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_bookings');
        DB::table('rooms')->where('type', 'meeting')->delete();
    }
};
