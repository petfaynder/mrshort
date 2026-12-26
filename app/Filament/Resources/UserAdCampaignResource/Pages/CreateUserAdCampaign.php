<?php

namespace App\Filament\Resources\UserAdCampaignResource\Pages;

use App\Filament\Resources\UserAdCampaignResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUserAdCampaign extends CreateRecord
{
    protected static string $resource = UserAdCampaignResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['campaign_type'] = 'user';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }

    protected function afterCreate(): void
    {
        UserAdCampaignResource::bustCaches();
    }
}
