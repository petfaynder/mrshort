<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('seo_redirects')) {
            Schema::create('seo_redirects', function (Blueprint $table) {
                $table->id();
                $table->string('from_path', 255)->unique();
                $table->string('to_url', 500);
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedBigInteger('hits')->default(0);
                $table->timestamp('last_hit_at')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('seo_404_logs')) {
            Schema::create('seo_404_logs', function (Blueprint $table) {
                $table->id();
                $table->string('path', 255)->unique();
                $table->string('referrer', 500)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->unsignedBigInteger('hits')->default(1);
                $table->timestamp('last_seen_at')->nullable();
                $table->boolean('is_resolved')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('seo_autopilot_logs')) {
            Schema::create('seo_autopilot_logs', function (Blueprint $table) {
                $table->id();
                $table->string('task', 80)->default('autonomous_blog');
                $table->string('status', 20)->default('OK')->index(); // OK, WARN, FAILED
                $table->string('title', 255)->nullable();
                $table->string('slug', 255)->nullable();
                $table->unsignedBigInteger('blog_post_id')->nullable()->index();
                $table->string('model_used', 120)->nullable();
                $table->unsignedInteger('word_count')->default(0);
                $table->unsignedSmallInteger('visuals_embedded')->default(0);
                $table->boolean('indexnow_sent')->default(false);
                $table->text('summary')->nullable();
                $table->json('details')->nullable();
                $table->unsignedInteger('duration_ms')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('blog_visual_assets')) {
            Schema::create('blog_visual_assets', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('title', 180);
                $table->string('category', 60)->default('dashboard')->index();
                $table->string('image_path', 500);
                $table->string('alt_text', 255);
                $table->string('caption', 300)->nullable();
                $table->json('tags')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('usage_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_visual_assets');
        Schema::dropIfExists('seo_autopilot_logs');
        Schema::dropIfExists('seo_404_logs');
        Schema::dropIfExists('seo_redirects');
    }
};
