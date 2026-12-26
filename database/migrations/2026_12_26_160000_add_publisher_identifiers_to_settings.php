<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publisher_settings', function (Blueprint $table) {
            $table->string('publisher_ringgold', 32)->nullable();
            $table->string('publisher_isni', 23)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('publisher_settings', function (Blueprint $table) {
            $table->dropColumn(['publisher_ringgold', 'publisher_isni']);
        });
    }
};
