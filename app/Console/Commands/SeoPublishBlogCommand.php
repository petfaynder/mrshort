<?php

namespace App\Console\Commands;

use App\Services\Seo\SeoBlogAutopilotService;
use Illuminate\Console\Command;

class SeoPublishBlogCommand extends Command
{
    protected $signature = 'seo:publish-blog
                            {--topic= : Optional custom topic title}
                            {--keyword= : Optional focus keyword}
                            {--locale= : Target content locale (defaults to seo_autopilot_language setting)}
                            {--no-visuals : Disable automatic site/dashboard screenshots}';

    protected $description = 'Run one autonomous (zero-approval) SEO blog generation and publishing cycle.';

    public function handle(SeoBlogAutopilotService $autopilot): int
    {
        $topic = $this->option('topic');
        $keyword = $this->option('keyword');
        $localeOpt = $this->option('locale');
        $locale = filled($localeOpt) ? (string) $localeOpt : null;
        $forceVisuals = $this->option('no-visuals') ? false : null;

        $this->info('Otonom SEO blog yayınlama başlatılıyor...');

        $log = $autopilot->runAutonomousPublish(
            filled($topic) ? (string) $topic : null,
            filled($keyword) ? (string) $keyword : null,
            $forceVisuals,
            $locale
        );

        $this->line("Durum: {$log->status}");
        $this->line('Başlık: ' . ($log->title ?: '-'));
        $this->line('Özet: ' . ($log->summary ?: '-'));

        if ($log->status === 'FAILED') {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
