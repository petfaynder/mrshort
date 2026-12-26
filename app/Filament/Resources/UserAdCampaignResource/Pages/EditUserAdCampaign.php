<?php

namespace App\Filament\Resources\UserAdCampaignResource\Pages;

use App\Filament\Resources\UserAdCampaignResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUserAdCampaign extends EditRecord
{
    protected static string $resource = UserAdCampaignResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $existingRules = is_array($this->record->targeting_rules)
            ? $this->record->targeting_rules
            : (json_decode((string) $this->record->getRawOriginal('targeting_rules'), true) ?: []);

        $incomingRules = is_array($data['targeting_rules'] ?? null) ? $data['targeting_rules'] : [];
        $data['targeting_rules'] = array_merge($existingRules, $incomingRules);

        return $data;
    }

    protected function afterSave(): void
    {
        UserAdCampaignResource::bustCaches();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make()->label('Detay'),
            Actions\DeleteAction::make()
                ->label('Sil')
                ->after(fn () => UserAdCampaignResource::bustCaches()),
        ];
    }
}
