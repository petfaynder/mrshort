<?php

namespace App\Jobs;

use App\Services\Seo\SeoBlogAutopilotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class GenerateAutonomousBlogPostJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 240;

    public int $uniqueFor = 600;

    public function __construct(
        public ?string $customTopic = null,
        public ?string $customKeyword = null,
        public ?bool $forceVisuals = null,
        public ?string $locale = null
    ) {}

    public function uniqueId(): string
    {
        $topicKey = $this->customTopic ? mb_strtolower(trim($this->customTopic)) : 'auto';
        $keywordKey = $this->customKeyword ? mb_strtolower(trim($this->customKeyword)) : 'auto';
        $localeKey = ($this->locale !== null && trim($this->locale) !== '') ? trim($this->locale) : 'default';

        return 'autonomous_blog_post_' . md5($topicKey . '|' . $keywordKey . '|' . $localeKey);
    }

    public function handle(SeoBlogAutopilotService $autopilot): void
    {
        $effectiveLocale = ($this->locale !== null && trim($this->locale) !== '')
            ? trim($this->locale)
            : (trim((string) setting('seo_autopilot_language', config('seo.autopilot.language', 'en'))) ?: 'en');

        $blogTable = $this->resolveBlogPostsTable();
        $maxIdBefore = 0;

        if ($blogTable !== null) {
            if ($this->customTopic !== null && trim($this->customTopic) !== '') {
                $normalizedTopic = mb_strtolower(trim($this->customTopic));
                $duplicateExists = DB::table($blogTable)
                    ->whereRaw('LOWER(title) = ?', [$normalizedTopic])
                    ->when(
                        Schema::hasColumn($blogTable, 'locale'),
                        fn ($q) => $q->where('locale', $effectiveLocale)
                    )
                    ->exists();

                if ($duplicateExists) {
                    Log::info('GenerateAutonomousBlogPostJob skipped: a post with the same title already exists.', [
                        'title' => $this->customTopic,
                        'locale' => $effectiveLocale,
                    ]);

                    return;
                }
            }

            $maxIdBefore = (int) (DB::table($blogTable)->max('id') ?? 0);
        }

        $autopilot->runAutonomousPublish(
            $this->customTopic,
            $this->customKeyword,
            $this->forceVisuals,
            $this->locale
        );

        // Guard against duplicate titles generated autonomously when customTopic was null
        if ($blogTable !== null) {
            $cols = ['id', 'title'];
            if (Schema::hasColumn($blogTable, 'locale')) {
                $cols[] = 'locale';
            }

            $newPosts = DB::table($blogTable)
                ->where('id', '>', $maxIdBefore)
                ->select($cols)
                ->get();

            foreach ($newPosts as $newPost) {
                $normalizedTitle = mb_strtolower(trim((string) $newPost->title));
                if ($normalizedTitle === '') {
                    continue;
                }

                $alreadyExisted = DB::table($blogTable)
                    ->where('id', '<=', $maxIdBefore)
                    ->whereRaw('LOWER(title) = ?', [$normalizedTitle])
                    ->when(
                        isset($newPost->locale) && Schema::hasColumn($blogTable, 'locale'),
                        fn ($q) => $q->where('locale', $newPost->locale)
                    )
                    ->exists();

                if ($alreadyExisted) {
                    DB::table($blogTable)->where('id', $newPost->id)->delete();
                    Log::warning('GenerateAutonomousBlogPostJob removed duplicate post with existing title.', [
                        'duplicate_id' => $newPost->id,
                        'title' => $newPost->title,
                    ]);
                }
            }
        }
    }

    private function resolveBlogPostsTable(): ?string
    {
        foreach (['blog_posts', 'posts'] as $candidate) {
            if (Schema::hasTable($candidate) && Schema::hasColumn($candidate, 'title')) {
                return $candidate;
            }
        }

        return null;
    }
}
