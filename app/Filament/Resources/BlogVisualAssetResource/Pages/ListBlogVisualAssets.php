<?php

namespace App\Filament\Resources\BlogVisualAssetResource\Pages;

use App\Filament\Resources\BlogVisualAssetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBlogVisualAssets extends ListRecords
{
    protected static string $resource = BlogVisualAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Yeni Ekran Görüntüsü Ekle'),
        ];
    }
}
