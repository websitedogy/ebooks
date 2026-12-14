<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('isbn', 32)->nullable();
            $table->string('doi', 255)->nullable();
            $table->text('cover_image')->nullable();
            $table->text('pdf_url')->nullable();
            $table->longText('table_of_contents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn(['isbn', 'doi', 'cover_image', 'pdf_url', 'table_of_contents']);
        });
    }
};
