<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('blog_posts')) {
            return;
        }

        if (!Schema::hasColumn('blog_posts', 'locale')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->string('locale', 10)->default('en')->index()->after('slug');
            });
        }

        // Normalize any null/empty locale rows before adding composite unique index
        DB::table('blog_posts')
            ->whereNull('locale')
            ->orWhere('locale', '')
            ->update(['locale' => 'en']);

        if (Schema::hasIndex('blog_posts', 'blog_posts_slug_unique')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->dropUnique('blog_posts_slug_unique');
            });
        }

        if (!Schema::hasIndex('blog_posts', 'blog_posts_locale_slug_unique')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->unique(['locale', 'slug'], 'blog_posts_locale_slug_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('blog_posts')) {
            return;
        }

        if (Schema::hasIndex('blog_posts', 'blog_posts_locale_slug_unique')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->dropUnique('blog_posts_locale_slug_unique');
            });
        }

        if (!Schema::hasIndex('blog_posts', 'blog_posts_slug_unique')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->unique('slug', 'blog_posts_slug_unique');
            });
        }
    }
};
