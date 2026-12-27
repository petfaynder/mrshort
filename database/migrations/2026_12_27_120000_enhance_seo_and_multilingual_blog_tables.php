<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_posts')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                if (!Schema::hasColumn('blog_posts', 'locale')) {
                    $table->string('locale', 10)->default('en')->index()->after('slug');
                }
                if (!Schema::hasColumn('blog_posts', 'translation_group_id')) {
                    $table->string('translation_group_id', 64)->nullable()->index()->after('locale');
                }
                if (!Schema::hasColumn('blog_posts', 'focus_keyword')) {
                    $table->string('focus_keyword', 180)->nullable()->after('meta_tags');
                }
                if (!Schema::hasColumn('blog_posts', 'topic_key')) {
                    $table->string('topic_key', 180)->nullable()->index()->after('focus_keyword');
                }
                if (!Schema::hasColumn('blog_posts', 'cluster_key')) {
                    $table->string('cluster_key', 80)->nullable()->index()->after('topic_key');
                }
                if (!Schema::hasColumn('blog_posts', 'is_pillar')) {
                    $table->boolean('is_pillar')->default(false)->after('cluster_key');
                }
                if (!Schema::hasColumn('blog_posts', 'parent_post_id')) {
                    $table->unsignedBigInteger('parent_post_id')->nullable()->index()->after('is_pillar');
                }
                if (!Schema::hasColumn('blog_posts', 'faq_json')) {
                    $table->json('faq_json')->nullable()->after('parent_post_id');
                }
            });
        }

        if (!Schema::hasTable('seo_audit_runs')) {
            Schema::create('seo_audit_runs', function (Blueprint $table) {
                $table->id();
                $table->string('trigger_source', 40)->default('cli')->index();
                $table->unsignedInteger('pages_scanned')->default(0);
                $table->unsignedSmallInteger('overall_score')->default(0);
                $table->json('scores')->nullable();
                $table->unsignedInteger('open_issues_count')->default(0);
                $table->unsignedInteger('auto_fixed_count')->default(0);
                $table->json('issues')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_audit_runs');

        if (Schema::hasTable('blog_posts')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $columns = [
                    'locale',
                    'translation_group_id',
                    'focus_keyword',
                    'topic_key',
                    'cluster_key',
                    'is_pillar',
                    'parent_post_id',
                    'faq_json',
                ];

                $toDrop = array_values(array_filter($columns, fn (string $col) => Schema::hasColumn('blog_posts', $col)));
                if (!empty($toDrop)) {
                    $table->dropColumn($toDrop);
                }
            });
        }
    }
};
