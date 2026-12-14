<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_node_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('node_id')->nullable()->index();
            $table->string('node_title');
            $table->string('node_type', 32);
            $table->string('action', 16);
            $table->json('before_snapshot')->nullable();
            $table->json('after_snapshot')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['book_id', 'created_at']);
        });

        $snapshotFields = [
            'parent_id',
            'node_type',
            'title',
            'slug',
            'sort_order',
            'depth',
            'content_html',
            'references_html',
            'chapter_number',
            'subtitle',
            'page_start',
            'page_end',
            'abstract',
            'keywords',
            'citation_author',
            'citation_publication_date',
            'citation_doi',
            'citation_pdf_url',
        ];
        $timestamp = date('Y-m-d H:i:s');

        DB::table('book_nodes')->orderBy('id')->chunk(200, function ($nodes) use ($snapshotFields, $timestamp): void {
            $revisions = [];
            foreach ($nodes as $node) {
                $snapshot = [];
                foreach ($snapshotFields as $field) {
                    $snapshot[$field] = $node->{$field};
                }

                $revisions[] = [
                    'book_id' => $node->book_id,
                    'node_id' => $node->id,
                    'node_title' => $node->title,
                    'node_type' => $node->node_type,
                    'action' => 'baseline',
                    'before_snapshot' => null,
                    'after_snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'changed_by' => null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }

            if ($revisions !== []) {
                DB::table('book_node_revisions')->insert($revisions);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_node_revisions');
    }
};
