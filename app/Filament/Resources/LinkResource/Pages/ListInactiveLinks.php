<?php

namespace App\Filament\Resources\LinkResource\Pages;

use App\Filament\Resources\LinkResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class ListInactiveLinks extends ListRecords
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
            Actions\Action::make('hidden_links')
                ->label('Gizli Linkler')
                ->icon('heroicon-o-eye-slash')
                ->color('gray')
                ->url(LinkResource::getUrl('hidden')),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return parent::getTableQuery()->where('expires_at', '<', Carbon::now())->whereNotNull('expires_at');
    }

    public function getTitle(): string
    {
        return 'Süresi Dolan / Pasif Linkler';
    }
}
