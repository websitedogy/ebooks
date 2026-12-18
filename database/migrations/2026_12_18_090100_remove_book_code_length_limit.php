<?php

use App\Models\Book;
use App\Models\BookNode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->char('slug_hash', 64)->nullable();
        });
        DB::table('books')->orderBy('id')->chunk(200, function ($books): void {
            foreach ($books as $book) {
                DB::table('books')->where('id', $book->id)->update([
                    'slug_hash' => Book::slugHash((string) $book->slug),
                ]);
            }
        });
        Schema::table('books', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->longText('slug')->change();
            $table->char('slug_hash', 64)->nullable(false)->change();
            $table->unique('slug_hash');
        });

        Schema::table('book_nodes', function (Blueprint $table): void {
            $table->char('slug_hash', 64)->nullable();
        });
        DB::table('book_nodes')->orderBy('id')->chunk(200, function ($nodes): void {
            foreach ($nodes as $node) {
                DB::table('book_nodes')->where('id', $node->id)->update([
                    'slug_hash' => BookNode::slugHash((string) $node->slug),
                ]);
            }
        });
        Schema::table('book_nodes', function (Blueprint $table): void {
            $table->dropUnique(['book_id', 'slug']);
            $table->longText('slug')->change();
            $table->char('slug_hash', 64)->nullable(false)->change();
            $table->unique(['book_id', 'slug_hash']);
        });
    }

    public function down(): void
    {
        foreach (['books', 'book_nodes'] as $tableName) {
            $hasLongSlugs = DB::table($tableName)->orderBy('id')->get(['slug'])
                ->contains(fn ($row): bool => mb_strlen((string) $row->slug) > 255);
            if ($hasLongSlugs) {
                throw new RuntimeException('Cannot restore the 255-character slug columns while longer codes exist.');
            }
        }

        Schema::table('book_nodes', function (Blueprint $table): void {
            $table->dropUnique(['book_id', 'slug_hash']);
            $table->string('slug')->change();
            $table->dropColumn('slug_hash');
            $table->unique(['book_id', 'slug']);
        });
        Schema::table('books', function (Blueprint $table): void {
            $table->dropUnique(['slug_hash']);
            $table->string('slug')->change();
            $table->dropColumn('slug_hash');
            $table->unique('slug');
        });
    }
};
