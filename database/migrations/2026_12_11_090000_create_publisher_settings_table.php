<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('publisher_name');
            $table->string('imprint_name');
            $table->string('publisher_website');
            $table->string('ebook_portal');
            $table->string('country', 100);
            $table->string('doi_prefix', 32);
            $table->string('default_license', 50);
            $table->json('citation_styles');
            $table->json('export_formats');
            $table->timestamps();
        });

        $defaults = config('rasa_publishing.publisher_defaults');
        DB::table('publisher_settings')->insert([
            'id' => 1,
            ...$defaults,
            'citation_styles' => json_encode($defaults['citation_styles'], JSON_THROW_ON_ERROR),
            'export_formats' => json_encode($defaults['export_formats'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_settings');
    }
};
