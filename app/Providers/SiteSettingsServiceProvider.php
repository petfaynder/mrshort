<?php

namespace App\Providers;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class SiteSettingsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Services\SiteSettingsService::class, function ($app) {
            return new \App\Services\SiteSettingsService();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Apply DB overrides in BOTH HTTP and CLI (queue:work / schedule:work), safely guarded by try/catch
        $this->overrideConfigs();
    }

    /**
     * Override Laravel config values with database settings
     */
    protected function overrideConfigs(): void
    {
        try {
            if (!Schema::hasTable('site_settings')) {
                return;
            }

            // App settings
            $this->overrideIfSet('site_name', 'app.name');

            // Timezone: override config AND apply to PHP runtime
            $timezone = SiteSetting::get('timezone');
            if ($timezone && $timezone !== '') {
                config(['app.timezone' => $timezone]);
                @date_default_timezone_set($timezone);
            }

            $this->overrideIfSet('default_language', 'app.locale');

            // Mail settings (automatically switch default mailer to smtp if mail_host is configured in DB)
            $this->overrideIfSet('mail_mailer', 'mail.default');
            $mailHost = SiteSetting::get('mail_host');
            if (!empty($mailHost)) {
                config(['mail.mailers.smtp.host' => $mailHost]);
                if (!SiteSetting::get('mail_mailer') && config('mail.default') === 'log') {
                    config(['mail.default' => 'smtp']);
                }
            }
            $this->overrideIfSet('mail_from_address', 'mail.from.address');
            $this->overrideIfSet('mail_from_name', 'mail.from.name');
            $this->overrideIfSet('mail_port', 'mail.mailers.smtp.port');
            $this->overrideIfSet('mail_username', 'mail.mailers.smtp.username');
            $this->overrideIfSet('mail_password', 'mail.mailers.smtp.password');
            $this->overrideIfSet('mail_encryption', 'mail.mailers.smtp.encryption');

        } catch (\Throwable $e) {
            // Silently fail if database is not available during initial setup or migrations
        }
    }

    /**
     * Override a config value if the setting exists
     */
    protected function overrideIfSet(string $settingKey, string $configKey): void
    {
        $value = SiteSetting::get($settingKey);
        
        if ($value !== null && $value !== '') {
            config([$configKey => $value]);
        }
    }
}
