<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. On MySQL/MariaDB, convert any legacy MyISAM tables to InnoDB so transactions & row locks work
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $myisamTables = DB::select(
                "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = 'MyISAM'"
            );
            foreach ($myisamTables as $row) {
                $tbl = str_replace('`', '', $row->TABLE_NAME);
                DB::statement("ALTER TABLE `{$tbl}` ENGINE=InnoDB");
            }
        }

        // 2. Widen users.link_earnings and users.referral_earnings to DECIMAL(16, 10) for sub-cent click payouts
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'link_earnings')) {
                    $table->decimal('link_earnings', 16, 10)->default(0)->change();
                }
                if (Schema::hasColumn('users', 'referral_earnings')) {
                    $table->decimal('referral_earnings', 16, 10)->default(0)->change();
                }
            });
        }

        // 3. Links: password protection, per-link domain_id, case-sensitive ascii_bin code on MySQL
        if (Schema::hasTable('links')) {
            Schema::table('links', function (Blueprint $table) {
                if (!Schema::hasColumn('links', 'password')) {
                    $table->string('password')->nullable();
                }
                if (!Schema::hasColumn('links', 'domain_id')) {
                    $table->unsignedBigInteger('domain_id')->nullable()->index();
                }
            });

            if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasColumn('links', 'code')) {
                DB::statement("ALTER TABLE `links` MODIFY `code` VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL");
            }
        }

        // 4. LinkClicks: denormalized user_id + change withdrawal_id FK from CASCADE to SET NULL
        if (Schema::hasTable('link_clicks')) {
            if (!Schema::hasColumn('link_clicks', 'user_id')) {
                Schema::table('link_clicks', function (Blueprint $table) {
                    $table->unsignedBigInteger('user_id')->nullable();
                });

                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    DB::statement("UPDATE `link_clicks` lc INNER JOIN `links` l ON l.id = lc.link_id SET lc.user_id = l.user_id WHERE lc.user_id IS NULL");
                } else {
                    DB::statement("UPDATE link_clicks SET user_id = (SELECT user_id FROM links WHERE links.id = link_clicks.link_id) WHERE user_id IS NULL");
                }
            }

            if (in_array($driver, ['mysql', 'mariadb'], true) && Schema::hasColumn('link_clicks', 'withdrawal_id')) {
                $fks = DB::select("
                    SELECT rc.CONSTRAINT_NAME, rc.DELETE_RULE
                    FROM information_schema.REFERENTIAL_CONSTRAINTS rc
                    WHERE rc.CONSTRAINT_SCHEMA = DATABASE()
                      AND rc.TABLE_NAME = 'link_clicks'
                      AND rc.REFERENCED_TABLE_NAME = 'withdrawal_requests'
                ");
                foreach ($fks as $fk) {
                    if (strtoupper((string) $fk->DELETE_RULE) !== 'SET NULL') {
                        $fkName = str_replace('`', '', $fk->CONSTRAINT_NAME);
                        DB::statement("ALTER TABLE `link_clicks` DROP FOREIGN KEY `{$fkName}`");
                        DB::statement("ALTER TABLE `link_clicks` MODIFY `withdrawal_id` BIGINT UNSIGNED NULL");
                        DB::statement("ALTER TABLE `link_clicks` ADD CONSTRAINT `{$fkName}` FOREIGN KEY (`withdrawal_id`) REFERENCES `withdrawal_requests`(`id`) ON DELETE SET NULL");
                    }
                }
            }
        }

        // 5. WithdrawalRequests: idempotent balance_refunded guard column
        if (Schema::hasTable('withdrawal_requests') && !Schema::hasColumn('withdrawal_requests', 'balance_refunded')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->boolean('balance_refunded')->default(false);
            });
        }

        // 6. CampaignTemplateAds: DB click counter for house/admin banners
        if (Schema::hasTable('campaign_template_ads') && !Schema::hasColumn('campaign_template_ads', 'clicks')) {
            Schema::table('campaign_template_ads', function (Blueprint $table) {
                $table->unsignedBigInteger('clicks')->default(0);
            });
        }

        // 7. Announcements: is_notification column if missing
        if (Schema::hasTable('announcements') && !Schema::hasColumn('announcements', 'is_notification')) {
            Schema::table('announcements', function (Blueprint $table) {
                $table->boolean('is_notification')->default(false);
            });
        }

        // 8. Gamification schema alignment (gamification_rewards & user_rewards)
        if (Schema::hasTable('gamification_rewards')) {
            Schema::table('gamification_rewards', function (Blueprint $table) {
                if (!Schema::hasColumn('gamification_rewards', 'gamification_goal_id')) {
                    $table->unsignedBigInteger('gamification_goal_id')->nullable()->index();
                }
                if (!Schema::hasColumn('gamification_rewards', 'level_id')) {
                    $table->unsignedBigInteger('level_id')->nullable()->index();
                }
            });

            if (Schema::hasColumn('gamification_rewards', 'goal_id') && Schema::hasColumn('gamification_rewards', 'gamification_goal_id')) {
                DB::statement("UPDATE gamification_rewards SET gamification_goal_id = goal_id WHERE gamification_goal_id IS NULL AND goal_id IS NOT NULL");
            }
        }

        if (Schema::hasTable('user_rewards') && !Schema::hasColumn('user_rewards', 'claimed_at')) {
            Schema::table('user_rewards', function (Blueprint $table) {
                $table->timestamp('claimed_at')->nullable();
            });
        }

        // 9. Composite high-throughput indexes across hot tables
        $this->ensureIndex('links', ['user_id', 'is_hidden', 'created_at'], 'idx_links_user_hidden_created');
        $this->ensureIndex('links', ['user_id', 'clicks'], 'idx_links_user_clicks');
        $this->ensureIndex('links', ['expires_at'], 'idx_links_expires_at');

        $this->ensureIndex('link_clicks', ['ip_address', 'cpm_rate', 'created_at'], 'idx_lc_ip_cpm_created');
        $this->ensureIndex('link_clicks', ['link_id', 'is_skipped', 'created_at'], 'idx_lc_link_skip_created');
        $this->ensureIndex('link_clicks', ['user_id', 'is_skipped', 'created_at'], 'idx_lc_user_skip_created');
        $this->ensureIndex('link_clicks', ['is_skipped', 'is_bot', 'created_at'], 'idx_lc_skip_bot_created');
        $this->ensureIndex('link_clicks', ['link_id', 'ip_address', 'created_at'], 'idx_lc_link_ip_created');

        $this->ensureIndex('ad_campaigns', ['campaign_type', 'approval_status', 'payment_status', 'is_active'], 'idx_ads_serving_pool');
        $this->ensureIndex('ad_campaigns', ['user_id', 'created_at'], 'idx_ads_user_created');
        $this->ensureIndex('ad_campaigns', ['external_payment_id'], 'idx_ads_ext_payment');

        $this->ensureIndex('withdrawal_requests', ['status', 'is_flagged', 'created_at'], 'idx_wr_status_flag_created');
        $this->ensureIndex('withdrawal_requests', ['user_id', 'status', 'created_at'], 'idx_wr_user_status_created');

        $this->ensureIndex('referral_transactions', ['referrer_id', 'referred_user_id'], 'idx_ref_tx_pair');

        $this->ensureIndex('users', ['gamification_points'], 'idx_users_gamification_points');
        $this->ensureIndex('users', ['monthly_earnings'], 'idx_users_monthly_earnings');
        $this->ensureIndex('users', ['current_streak'], 'idx_users_current_streak');
        $this->ensureIndex('users', ['status', 'deactivated_at'], 'idx_users_status_deactivated');

        $this->ensureIndex('site_settings', ['group', 'order'], 'idx_site_settings_group_order');
        $this->ensureIndex('seo_404_logs', ['is_resolved', 'hits'], 'idx_seo_404_resolved_hits');
    }

    protected function ensureIndex(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) {
                return;
            }
        }

        try {
            $indexes = Schema::getIndexes($table);
            foreach ($indexes as $idx) {
                if (($idx['name'] ?? '') === $indexName) {
                    return;
                }
            }

            Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName) {
                $blueprint->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            // Index already exists or driver limitation
        }
    }

    public function down(): void
    {
        // Non-destructive launch schema upgrade
    }
};
