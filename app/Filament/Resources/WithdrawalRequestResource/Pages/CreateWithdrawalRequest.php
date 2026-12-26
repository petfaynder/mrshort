<?php

namespace App\Filament\Resources\WithdrawalRequestResource\Pages;

use App\Filament\Resources\WithdrawalRequestResource;
use App\Models\Link;
use App\Models\LinkClick;
use Filament\Resources\Pages\CreateRecord;

class CreateWithdrawalRequest extends CreateRecord
{
    protected static string $resource = WithdrawalRequestResource::class;

    protected function afterCreate(): void
    {
        $withdrawalRequest = $this->getRecord();

        // Single bulk SQL UPDATE instead of loading & saving 20,000+ models one by one
        LinkClick::whereIn('link_id', Link::where('user_id', $withdrawalRequest->user_id)->select('id'))
            ->whereNull('withdrawal_id')
            ->update(['withdrawal_id' => $withdrawalRequest->id]);

        WithdrawalRequestResource::bustCaches();

        $fraudResult = $withdrawalRequest->calculateAndSaveFraudScore();

        if ($fraudResult['is_flagged']) {
            \Filament\Notifications\Notification::make()
                ->title('⚠️ Şüpheli Para Çekme Talebi')
                ->body("Talep #{$withdrawalRequest->id} otomatik olarak işaretlendi: {$fraudResult['flag_reason']}")
                ->warning()
                ->persistent()
                ->send();
        }
    }
}
