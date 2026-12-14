<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_nodes', function (Blueprint $table) {
            $table->text('citation_author')->nullable();
            $table->string('citation_publication_date', 20)->nullable();
            $table->string('citation_doi', 255)->nullable();
            $table->text('citation_pdf_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('book_nodes', function (Blueprint $table) {
            $table->dropColumn(['citation_author', 'citation_publication_date', 'citation_doi', 'citation_pdf_url']);
        });
    }
};
