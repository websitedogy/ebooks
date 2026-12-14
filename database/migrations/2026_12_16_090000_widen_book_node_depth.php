<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_nodes', function (Blueprint $table): void {
            $table->unsignedInteger('depth')->default(1)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('book_nodes')->where('depth', '>', 255)->exists()) {
            throw new \RuntimeException('Cannot restore tiny-integer depth while book nodes deeper than 255 exist.');
        }

        Schema::table('book_nodes', function (Blueprint $table): void {
            $table->unsignedTinyInteger('depth')->default(1)->change();
        });
    }
};
