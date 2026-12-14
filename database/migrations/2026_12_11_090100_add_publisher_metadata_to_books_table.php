<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('publisher_name')->nullable();
            $table->string('imprint_name')->nullable();
            $table->string('publisher_website')->nullable();
            $table->string('ebook_portal')->nullable();
            $table->string('country', 100)->nullable();
            $table->string('doi_prefix', 32)->nullable();
            $table->string('license', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropColumn([
                'publisher_name',
                'imprint_name',
                'publisher_website',
                'ebook_portal',
                'country',
                'doi_prefix',
                'license',
            ]);
        });
    }
};
