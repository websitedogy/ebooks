<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_proposals', function (Blueprint $table) {
            $table->id();
            $table->string('author_name', 160);
            $table->string('author_email');
            $table->string('book_title');
            $table->string('book_subtitle')->nullable();
            $table->string('book_category', 40);
            $table->text('author_editor_information');
            $table->text('overview_scope');
            $table->longText('table_of_contents');
            $table->text('target_readership');
            $table->date('completion_date');
            $table->string('proposal_document_path');
            $table->string('proposal_document_original_name');
            $table->string('status', 40)->default('pending_notification');
            $table->timestamp('editor_notified_at')->nullable();
            $table->timestamp('author_receipt_sent_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_proposals');
    }
};
