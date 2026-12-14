<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->addMissingColumns('books', [
            'seo_title' => static fn (Blueprint $table) => $table->string('seo_title', 255)->nullable(),
            'meta_description' => static fn (Blueprint $table) => $table->text('meta_description')->nullable(),
            'focus_keyword' => static fn (Blueprint $table) => $table->string('focus_keyword', 120)->nullable(),
            'canonical_url' => static fn (Blueprint $table) => $table->string('canonical_url', 500)->nullable(),
            'og_image' => static fn (Blueprint $table) => $table->string('og_image', 500)->nullable(),
            'meta_robots' => static fn (Blueprint $table) => $table->string('meta_robots', 60)->nullable(),
        ]);
        $this->copyLegacyColumn('books', 'seo_description', 'meta_description');

        $this->addMissingColumns('publisher_settings', [
            'seo_site_name' => static fn (Blueprint $table) => $table->string('seo_site_name', 120)->nullable(),
            'seo_default_description' => static fn (Blueprint $table) => $table->string('seo_default_description', 500)->nullable(),
            'seo_default_og_image' => static fn (Blueprint $table) => $table->string('seo_default_og_image', 500)->nullable(),
            'google_site_verification' => static fn (Blueprint $table) => $table->string('google_site_verification', 255)->nullable(),
            'bing_site_verification' => static fn (Blueprint $table) => $table->string('bing_site_verification', 255)->nullable(),
            'ga4_measurement_id' => static fn (Blueprint $table) => $table->string('ga4_measurement_id', 64)->nullable(),
        ]);

        if (! Schema::hasTable('category_seos')) {
            Schema::create('category_seos', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('slug', 140)->unique();
                $table->text('description')->nullable();
                $table->string('seo_title', 255)->nullable();
                $table->text('meta_description')->nullable();
                $table->string('focus_keyword', 120)->nullable();
                $table->string('canonical_url', 500)->nullable();
                $table->string('og_image', 500)->nullable();
                $table->string('meta_robots', 60)->nullable();
                $table->timestamps();
            });
        } else {
            $this->addMissingColumns('category_seos', [
                'name' => static fn (Blueprint $table) => $table->string('name', 120)->unique(),
                'slug' => static fn (Blueprint $table) => $table->string('slug', 140)->unique(),
                'description' => static fn (Blueprint $table) => $table->text('description')->nullable(),
                'seo_title' => static fn (Blueprint $table) => $table->string('seo_title', 255)->nullable(),
                'meta_description' => static fn (Blueprint $table) => $table->text('meta_description')->nullable(),
                'focus_keyword' => static fn (Blueprint $table) => $table->string('focus_keyword', 120)->nullable(),
                'canonical_url' => static fn (Blueprint $table) => $table->string('canonical_url', 500)->nullable(),
                'og_image' => static fn (Blueprint $table) => $table->string('og_image', 500)->nullable(),
                'meta_robots' => static fn (Blueprint $table) => $table->string('meta_robots', 60)->nullable(),
                'created_at' => static fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
                'updated_at' => static fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
            ]);
        }
        $this->copyLegacyColumn('category_seos', 'seo_description', 'meta_description');

        if (! Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('source_path', 500)->unique();
                $table->string('target_path', 500)->nullable();
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->boolean('is_active')->default(true)->index();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        } else {
            $this->addMissingColumns('seo_redirects', [
                'source_path' => static fn (Blueprint $table) => $table->string('source_path', 500)->unique(),
                'target_path' => static fn (Blueprint $table) => $table->string('target_path', 500)->nullable(),
                'status_code' => static fn (Blueprint $table) => $table->unsignedSmallInteger('status_code')->default(301),
                'is_active' => static fn (Blueprint $table) => $table->boolean('is_active')->default(true)->index(),
                'notes' => static fn (Blueprint $table) => $table->string('notes', 255)->nullable(),
                'created_at' => static fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
                'updated_at' => static fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
            ]);
        }
        $this->copyLegacyColumn('seo_redirects', 'target_url', 'target_path');
    }

    public function down(): void
    {
        if (Schema::hasTable('seo_redirects')) {
            if (Schema::hasColumn('seo_redirects', 'target_url')) {
                $this->dropExistingColumns('seo_redirects', ['target_path', 'notes']);
            } else {
                Schema::drop('seo_redirects');
            }
        }

        if (Schema::hasTable('category_seos')) {
            if (Schema::hasColumn('category_seos', 'seo_description')) {
                $this->dropExistingColumns('category_seos', ['meta_description']);
            } else {
                Schema::drop('category_seos');
            }
        }

        $this->dropExistingColumns('publisher_settings', [
            'seo_site_name',
            'seo_default_description',
            'seo_default_og_image',
            'google_site_verification',
            'bing_site_verification',
            'ga4_measurement_id',
        ]);

        if (Schema::hasColumn('books', 'seo_description')) {
            $this->dropExistingColumns('books', ['meta_description']);
        } else {
            $this->dropExistingColumns('books', [
                'seo_title',
                'meta_description',
                'focus_keyword',
                'canonical_url',
                'og_image',
                'meta_robots',
            ]);
        }
    }

    private function addMissingColumns(string $tableName, array $definitions): void
    {
        $missing = array_filter(
            $definitions,
            fn ($definition, string $column): bool => ! Schema::hasColumn($tableName, $column),
            ARRAY_FILTER_USE_BOTH,
        );

        if ($missing === []) {
            return;
        }

        Schema::table($tableName, static function (Blueprint $table) use ($missing): void {
            foreach ($missing as $definition) {
                $definition($table);
            }
        });
    }

    private function copyLegacyColumn(string $tableName, string $source, string $target): void
    {
        if (! Schema::hasColumn($tableName, $source) || ! Schema::hasColumn($tableName, $target)) {
            return;
        }

        DB::table($tableName)
            ->whereNotNull($source)
            ->where(function ($query) use ($target): void {
                $query->whereNull($target)->orWhere($target, '');
            })
            ->update([$target => DB::raw($source)]);
    }

    private function dropExistingColumns(string $tableName, array $columns): void
    {
        if (! Schema::hasTable($tableName)) {
            return;
        }

        $existing = array_values(array_filter(
            $columns,
            fn (string $column): bool => Schema::hasColumn($tableName, $column),
        ));

        if ($existing !== []) {
            Schema::table($tableName, static fn (Blueprint $table) => $table->dropColumn($existing));
        }
    }
};
