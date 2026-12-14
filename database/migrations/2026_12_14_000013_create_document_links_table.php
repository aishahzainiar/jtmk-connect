<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_links', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            // Shared links from OneDrive and SharePoint are often longer than 255 characters.
            $table->text('url');
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('all_staff');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_links');
    }
};
