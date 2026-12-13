<?php

namespace App\Jobs;

use App\Services\Seo\SeoBlogAutopilotService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateAutonomousBlogPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 240;

    public function __construct(
        public ?string $customTopic = null,
        public ?string $customKeyword = null,
        public ?bool $forceVisuals = null
    ) {}

    public function handle(SeoBlogAutopilotService $autopilot): void
    {
        $autopilot->runAutonomousPublish(
            $this->customTopic,
            $this->customKeyword,
            $this->forceVisuals
        );
    }
}
