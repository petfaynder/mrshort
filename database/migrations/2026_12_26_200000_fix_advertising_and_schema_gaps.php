<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ad_campaigns')) {
            Schema::table('ad_campaigns', function (Blueprint $table) {
                if (!Schema::hasColumn('ad_campaigns', 'daily_budget')) {
                    $table->decimal('daily_budget', 12, 2)->nullable()->default(0);
                }
                if (!Schema::hasColumn('ad_campaigns', 'bidding_strategy')) {
                    $table->string('bidding_strategy', 30)->default('cpm');
                }
                if (!Schema::hasColumn('ad_campaigns', 'daily_clicks')) {
                    $table->unsignedInteger('daily_clicks')->default(0);
                }
                if (!Schema::hasColumn('ad_campaigns', 'daily_clicks_date')) {
                    $table->date('daily_clicks_date')->nullable();
                }
                if (!Schema::hasColumn('ad_campaigns', 'payment_status')) {
                    $table->string('payment_status', 30)->default('unpaid');
                }
                if (!Schema::hasColumn('ad_campaigns', 'payment_provider')) {
                    $table->string('payment_provider', 40)->nullable();
                }
                if (!Schema::hasColumn('ad_campaigns', 'external_payment_id')) {
                    $table->string('external_payment_id')->nullable();
                }
            });
        }

        // Prevent sub-cent click earnings ($0.004) from rounding to 0.00 in DECIMAL(10,2)
        if (Schema::hasTable('user_vip_history') && Schema::hasColumn('user_vip_history', 'earnings')) {
            Schema::table('user_vip_history', function (Blueprint $table) {
                $table->decimal('earnings', 14, 10)->default(0)->change();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'monthly_earnings')) {
                    $table->decimal('monthly_earnings', 14, 10)->default(0)->change();
                }
                if (!Schema::hasColumn('users', 'monthly_goal')) {
                    $table->decimal('monthly_goal', 10, 2)->nullable()->default(50);
                }
                if (!Schema::hasColumn('users', 'country_id')) {
                    $table->unsignedBigInteger('country_id')->nullable()->index();
                }
            });
        }

        // Feedback system tables (missing in fresh installs)
        if (!Schema::hasTable('feedback_posts')) {
            Schema::create('feedback_posts', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('description');
                $table->string('status', 40)->default('review')->index();
                $table->integer('vote_count')->default(0);
                $table->integer('comment_count')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('feedback_comments')) {
            Schema::create('feedback_comments', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->foreignId('feedback_post_id')->constrained('feedback_posts')->cascadeOnDelete();
                $table->text('body');
                $table->boolean('is_official_response')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('feedback_votes')) {
            Schema::create('feedback_votes', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->foreignId('feedback_post_id')->constrained('feedback_posts')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'feedback_post_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ad_campaigns')) {
            Schema::table('ad_campaigns', function (Blueprint $table) {
                foreach (['daily_budget', 'bidding_strategy', 'daily_clicks', 'daily_clicks_date'] as $col) {
                    if (Schema::hasColumn('ad_campaigns', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
