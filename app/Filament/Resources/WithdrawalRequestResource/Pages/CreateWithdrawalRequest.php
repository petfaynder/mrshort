<?php

namespace App\Filament\Resources\WithdrawalRequestResource\Pages;

use App\Filament\Resources\WithdrawalRequestResource;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateWithdrawalRequest extends CreateRecord
{
    protected static string $resource = WithdrawalRequestResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $user = User::whereKey($data['user_id'] ?? null)->lockForUpdate()->first();
            $amount = round((float) ($data['amount'] ?? 0), 4);

            if (!$user || $amount <= 0 || (float) $user->earnings < $amount) {
                Notification::make()
                    ->title('Yetersiz Bakiye')
                    ->body('Kullanıcının mevcut bakiyesi ($' . number_format((float) ($user?->earnings ?? 0), 4) . ') talep edilen tutar için yeterli değil.')
                    ->danger()
                    ->send();

                throw new Halt();
            }

            $deducted = $user->deductEarnings($amount);
            if ($deducted === false) {
                Notification::make()
                    ->title('Bakiye Düşülemedi')
                    ->body('Kullanıcının bakiyesi yetersiz olduğu için çekim talebi oluşturulamadı.')
                    ->danger()
                    ->send();

                throw new Halt();
            }

            if (($data['status'] ?? 'pending') === 'cancelled') {
                $data['status'] = 'pending';
            }

            return static::getModel()::create($data);
        });
    }

    protected function afterCreate(): void
    {
        $withdrawalRequest = $this->getRecord();

        $withdrawalRequest->attachUnassignedUserClicks();
        $fraudResult = $withdrawalRequest->calculateAndSaveFraudScore();

        WithdrawalRequestResource::bustCaches();

        if (!empty($fraudResult['is_flagged'])) {
            Notification::make()
                ->title('⚠️ Şüpheli Para Çekme Talebi')
                ->body("Talep #{$withdrawalRequest->id} otomatik olarak işaretlendi: {$fraudResult['flag_reason']}")
                ->warning()
                ->persistent()
                ->send();
        }
    }
}
