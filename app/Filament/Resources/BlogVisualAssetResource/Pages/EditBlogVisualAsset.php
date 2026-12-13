<?php

namespace App\Filament\Resources\BlogVisualAssetResource\Pages;

use App\Filament\Resources\BlogVisualAssetResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBlogVisualAsset extends EditRecord
{
    protected static string $resource = BlogVisualAssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
