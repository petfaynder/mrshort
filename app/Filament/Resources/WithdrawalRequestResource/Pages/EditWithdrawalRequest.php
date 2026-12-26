<?php

namespace App\Filament\Resources\WithdrawalRequestResource\Pages;

use App\Filament\Resources\WithdrawalRequestResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWithdrawalRequest extends EditRecord
{
    protected static string $resource = WithdrawalRequestResource::class;

    protected function afterSave(): void
    {
        WithdrawalRequestResource::bustCaches();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make()->label('Detay'),
            Actions\DeleteAction::make()
                ->label('Sil')
                ->after(fn () => WithdrawalRequestResource::bustCaches()),
        ];
    }
}
