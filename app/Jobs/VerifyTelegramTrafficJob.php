<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\TelegramBonusService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class VerifyTelegramTrafficJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Lock duration in seconds for unique job deduplication.
     */
    public int $uniqueFor = 3600;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public User $user
    ) {}

    /**
     * Unique ID per user so overlapping verifications cannot queue simultaneously.
     */
    public function uniqueId(): string
    {
        return 'verify_telegram_traffic_' . $this->user->id;
    }

    /**
     * Execute the job.
     */
    public function handle(TelegramBonusService $telegramBonusService): void
    {
        Log::info('Starting Telegram traffic verification job', [
            'user_id' => $this->user->id,
        ]);

        $telegramBonusService->verifyTelegramTraffic($this->user);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Telegram traffic verification job failed', [
            'user_id' => $this->user->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
