<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('book_type', 20)->default('authored')->index();
            $table->string('subtitle')->nullable();
            $table->date('publication_date')->nullable();
            $table->unsignedSmallInteger('edition_number')->nullable();
            $table->unsignedSmallInteger('volume_number')->nullable();
            $table->unsignedSmallInteger('issue_number')->nullable();
            $table->string('series_name')->nullable();
            $table->string('series_issn', 16)->nullable();
            $table->string('ebook_isbn', 32)->nullable();
            $table->string('print_isbn', 32)->nullable();
            $table->string('publication_language', 12)->nullable();
            $table->string('cover_alt_text')->nullable();
        });

        Schema::table('book_nodes', function (Blueprint $table) {
            $table->unsignedSmallInteger('chapter_number')->nullable();
            $table->string('subtitle')->nullable();
            $table->unsignedInteger('page_start')->nullable();
            $table->unsignedInteger('page_end')->nullable();
            $table->text('abstract')->nullable();
            $table->json('keywords')->nullable();
        });

        Schema::create('book_contributors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_node_id')->nullable()->constrained('book_nodes')->cascadeOnDelete();
            $table->string('role', 16);
            $table->string('full_name');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->unsignedSmallInteger('contributor_order')->default(1);
            $table->string('orcid_id', 19)->nullable();
            $table->string('institution')->nullable();
            $table->string('department')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('email')->nullable();
            $table->text('biography')->nullable();
            $table->boolean('corresponding_author')->default(false);
            $table->timestamps();
            $table->index(['book_id', 'book_node_id', 'role', 'contributor_order'], 'book_contributors_scope_order_idx');
        });

        Schema::create('book_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('title')->nullable();
            $table->longText('content_text')->nullable();
            $table->string('storage_path')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->string('original_name')->nullable();
            $table->unsignedInteger('size_bytes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(1);
            $table->timestamps();
            $table->index(['book_id', 'category', 'sort_order'], 'book_materials_category_order_idx');
        });

        DB::table('books')
            ->whereNotNull('cover_image')
            ->where('cover_image', '!=', '')
            ->update(['cover_alt_text' => DB::raw('title')]);

        foreach (DB::table('books')->orderBy('id')->get(['id', 'author']) as $book) {
            $names = preg_split('/[\r\n;]+/', (string) $book->author, -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $contributors = [];
            foreach ($names as $index => $name) {
                $name = trim($name);
                if ($name === '') {
                    continue;
                }

                $contributors[] = [
                    'book_id' => $book->id,
                    'role' => 'author',
                    'full_name' => $name,
                    'contributor_order' => $index + 1,
                    'corresponding_author' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($contributors !== []) {
                DB::table('book_contributors')->insert($contributors);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_materials');
        Schema::dropIfExists('book_contributors');

        Schema::table('book_nodes', function (Blueprint $table) {
            $table->dropColumn(['chapter_number', 'subtitle', 'page_start', 'page_end', 'abstract', 'keywords']);
        });

        Schema::table('books', function (Blueprint $table) {
            $table->dropIndex(['book_type']);
            $table->dropColumn([
                'book_type',
                'subtitle',
                'publication_date',
                'edition_number',
                'volume_number',
                'issue_number',
                'series_name',
                'series_issn',
                'ebook_isbn',
                'print_isbn',
                'publication_language',
                'cover_alt_text',
            ]);
        });
    }
};
