<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('publication_status', 20)->default('published')->index();
            $table->string('source_document_path')->nullable();
            $table->timestamp('published_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->index();
        });

        Schema::create('book_processing_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->index();
            $table->string('source_path');
            $table->string('source_original_name');
            $table->string('source_extension', 8);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('book_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('book_nodes')->cascadeOnDelete();
            $table->string('node_type', 20)->default('chapter');
            $table->string('title');
            $table->string('slug');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedTinyInteger('depth')->default(1);
            $table->longText('content_html')->nullable();
            $table->timestamps();
            $table->unique(['book_id', 'slug']);
            $table->index(['book_id', 'parent_id', 'sort_order']);
        });

        Schema::create('book_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_node_id')->nullable()->constrained('book_nodes')->nullOnDelete();
            $table->string('storage_path');
            $table->string('mime_type', 100);
            $table->string('original_name')->nullable();
            $table->string('alt_text')->nullable();
            $table->unsignedInteger('size_bytes');
            $table->timestamps();
        });

        Schema::create('book_reading_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_node_id')->nullable()->constrained('book_nodes')->nullOnDelete();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->unsignedInteger('scroll_position')->default(0);
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'book_id']);
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_node_id')->constrained('book_nodes')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'book_node_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookmarks');
        Schema::dropIfExists('book_reading_progress');
        Schema::dropIfExists('book_media');
        Schema::dropIfExists('book_nodes');
        Schema::dropIfExists('book_processing_runs');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['publication_status']);
            $table->dropColumn(['publication_status', 'source_document_path', 'published_at']);
        });
    }
};
