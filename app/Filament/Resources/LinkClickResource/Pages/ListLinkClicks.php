<?php

namespace App\Filament\Resources\LinkClickResource\Pages;

use App\Filament\Resources\LinkClickResource;
use App\Models\LinkClick;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Components\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListLinkClicks extends ListRecords
{
    protected static string $resource = LinkClickResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        $counts = cache()->remember('admin_link_click_tab_counts', 120, function () {
            $agg = LinkClick::query()
                ->selectRaw('
                    COUNT(*) as all_cnt,
                    SUM(CASE WHEN cpm_rate > 0 AND is_skipped = false AND (is_bot = false OR is_bot IS NULL) THEN 1 ELSE 0 END) as paid_cnt,
                    SUM(CASE WHEN is_skipped = true THEN 1 ELSE 0 END) as sampled_cnt,
                    SUM(CASE WHEN cpm_rate <= 0 AND is_skipped = false AND (is_bot = false OR is_bot IS NULL) THEN 1 ELSE 0 END) as unpaid_cnt,
                    SUM(CASE WHEN is_bot = true THEN 1 ELSE 0 END) as bot_cnt
                ')
                ->first();

            return [
                'all' => (int) ($agg->all_cnt ?? 0),
                'paid' => (int) ($agg->paid_cnt ?? 0),
                'sampled' => (int) ($agg->sampled_cnt ?? 0),
                'unpaid' => (int) ($agg->unpaid_cnt ?? 0),
                'bots' => (int) ($agg->bot_cnt ?? 0),
            ];
        });

        return [
            'all' => Tab::make('Tümü')
                ->badge($counts['all'])
                ->badgeColor('gray'),

            'paid' => Tab::make('Ödenen')
                ->badge($counts['paid'])
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('cpm_rate', '>', 0)->where('is_skipped', false)->where(fn ($q) => $q->where('is_bot', false)->orWhereNull('is_bot'))),

            'sampled_out' => Tab::make('Örnekleme Dışı')
                ->badge($counts['sampled'])
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_skipped', true)),

            'unpaid' => Tab::make('Ödenmeyen')
                ->badge($counts['unpaid'])
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('cpm_rate', '<=', 0)->where('is_skipped', false)->where(fn ($q) => $q->where('is_bot', false)->orWhereNull('is_bot'))),

            'bots' => Tab::make('Bot Trafiği')
                ->badge($counts['bots'])
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_bot', true)),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Resources\LinkClickResource\Widgets\ClickStatsOverview::class,
        ];
    }
}
