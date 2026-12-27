<?php

namespace App\Console\Commands;

use App\Services\Seo\SeoAuditService;
use Illuminate\Console\Command;

class SeoAuditCommand extends Command
{
    protected $signature = 'seo:audit
                            {--no-repair : Run audit without auto-fixing safe issues}
                            {--source=cli : Trigger source label (cli, daily_cron, manual)}';

    protected $description = 'Run deep technical SEO audit across routes, views, blog posts, visual assets, and unresolved 404 logs.';

    public function handle(SeoAuditService $auditService): int
    {
        $autoRepair = !$this->option('no-repair');
        $source = (string) ($this->option('source') ?: 'cli');

        $this->info('Teknik SEO denetimi çalıştırılıyor...');

        $run = $auditService->runAudit($source, $autoRepair);

        $this->info("Denetim tamamlandı: Skor {$run->overall_score}/100 | Taranan: {$run->pages_scanned} | Açık Sorun: {$run->open_issues_count} | Otomatik Onarılan: {$run->auto_fixed_count}");

        return self::SUCCESS;
    }
}
