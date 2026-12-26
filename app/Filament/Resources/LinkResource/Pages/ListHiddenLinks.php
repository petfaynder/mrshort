<?php

namespace App\Filament\Resources\LinkResource\Pages;

use App\Filament\Resources\LinkResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListHiddenLinks extends ListRecords
{
    protected static string $resource = LinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('all_links')
                ->label('Tüm Linkler')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(LinkResource::getUrl('index')),
            Actions\Action::make('inactive_links')
                ->label('Süresi Dolan / Pasif Linkler')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->url(LinkResource::getUrl('inactive')),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()->where('is_hidden', true);
    }

    public function getTitle(): string
    {
        return 'Gizli Linkler';
    }
}
