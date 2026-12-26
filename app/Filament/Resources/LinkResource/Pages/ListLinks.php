<?php

namespace App\Filament\Resources\LinkResource\Pages;

use App\Filament\Resources\LinkResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListLinks extends ListRecords
{
    protected static string $resource = LinkResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('hidden_links')
                ->label('Gizli Linkler')
                ->icon('heroicon-o-eye-slash')
                ->color('gray')
                ->url(LinkResource::getUrl('hidden')),
            Actions\Action::make('inactive_links')
                ->label('Süresi Dolan / Pasif Linkler')
                ->icon('heroicon-o-clock')
                ->color('warning')
                ->url(LinkResource::getUrl('inactive')),
            Actions\CreateAction::make()
                ->label('Yeni Link Oluştur'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Tüm Linkler'),
            'active' => Tab::make('Aktif')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('is_blocked', false)
                    ->where('is_hidden', false)
                    ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))),
            'hidden' => Tab::make('Gizli')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_hidden', true)),
            'inactive' => Tab::make('Süresi Dolan')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('expires_at')->where('expires_at', '<', now())),
            'blocked' => Tab::make('Engellenen (DMCA)')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_blocked', true)),
        ];
    }
}
