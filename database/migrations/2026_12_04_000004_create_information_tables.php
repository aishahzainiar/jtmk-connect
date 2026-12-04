<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('info_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('info_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('info_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('info_category_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('body');
            $table->string('visibility', 20)->default('all_staff');
            $table->string('status', 20)->default('published');
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['info_category_id', 'visibility']);
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('info_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('original_name');
            $table->string('stored_path')->unique();
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->string('visibility', 20)->default('all_staff');
            $table->boolean('is_important')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['info_category_id', 'visibility']);
        });

        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('info_category_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('extension', 10)->nullable();
            $table->string('email')->nullable();
            $table->string('visibility', 20)->default('all_staff');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('category', 30);
            $table->string('priority', 20)->default('normal');
            $table->string('visibility', 20)->default('all_staff');
            $table->string('status', 20)->default('draft');
            $table->dateTime('publish_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('document_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'publish_at', 'expires_at']);
        });
    }

    public function down(): void
    {
        foreach (['notices', 'contacts', 'documents', 'info_articles', 'info_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
