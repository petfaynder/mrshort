<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LinkClickResource\Pages;
use App\Models\LinkClick;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Support\HtmlString;

class LinkClickResource extends Resource
{
    protected static ?string $model = LinkClick::class;

    protected static ?string $navigationIcon = 'heroicon-o-cursor-arrow-rays';
    
    protected static ?string $navigationGroup = 'Yayıncılar & Linkler';

    protected static ?string $navigationLabel = 'Tıklama İstatistikleri';

    protected static ?string $modelLabel = 'Tıklama';

    protected static ?string $pluralModelLabel = 'Tıklama İstatistikleri';

    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['link.user']);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    /**
     * Determine the "reason" badge for a click
     */
    private static function getClickReason(LinkClick $record): array
    {
        if ($record->is_bot) {
            return ['label' => 'Bot', 'color' => 'gray', 'icon' => 'heroicon-o-cpu-chip'];
        }

        if ($record->is_skipped) {
            return ['label' => 'Örnekleme Dışı', 'color' => 'warning', 'icon' => 'heroicon-o-funnel'];
        }

        if ($record->cpm_rate > 0) {
            return ['label' => 'Ödendi', 'color' => 'success', 'icon' => 'heroicon-o-check-circle'];
        }

        return ['label' => 'Ödenmedi', 'color' => 'danger', 'icon' => 'heroicon-o-x-circle'];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(50)
            ->paginated([10, 25, 50, 100])
            ->striped()
            ->columns([
                // ID
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable()
                    ->width('70px'),

                // Created
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
                
                // Reason badge (Ödendi / Örnekleme Dışı / Ödenmedi / Bot)
                Tables\Columns\TextColumn::make('reason')
                    ->label('Durum')
                    ->state(function (LinkClick $record): string {
                        return self::getClickReason($record)['label'];
                    })
                    ->badge()
                    ->color(function (LinkClick $record): string {
                        return self::getClickReason($record)['color'];
                    })
                    ->icon(function (LinkClick $record): string {
                        return self::getClickReason($record)['icon'];
                    })
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        return $query->orderBy('cpm_rate', $direction);
                    }),

                // User
                Tables\Columns\TextColumn::make('link.user.name')
                    ->label('Kullanıcı')
                    ->url(fn (LinkClick $record): ?string => $record->link?->user 
                        ? route('filament.admin.resources.users.edit', $record->link->user) 
                        : null)
                    ->color('primary')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->whereHas('link.user', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                  ->orWhere('email', 'like', "%{$search}%");
                        });
                    })
                    ->sortable()
                    ->toggleable(),
                
                // Link Code
                Tables\Columns\TextColumn::make('link.code')
                    ->label('Kısa Kod')
                    ->description(fn (LinkClick $record): string => 'ID: ' . ($record->link_id ?? '—'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color('primary'),

                // IP Address
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP Adresi')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),

                // Country
                Tables\Columns\TextColumn::make('country')
                    ->label('Ülke')
                    ->searchable()
                    ->sortable(),
                
                // City
                Tables\Columns\TextColumn::make('city')
                    ->label('Şehir')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                // CPM Rate
                Tables\Columns\TextColumn::make('cpm_rate')
                    ->label('CPM Oranı')
                    ->numeric(decimalPlaces: 4)
                    ->sortable()
                    ->color(fn (LinkClick $record): string => $record->cpm_rate > 0 ? 'success' : 'gray'),

                // Publisher Earn (per click)
                Tables\Columns\TextColumn::make('publisher_earn')
                    ->label('Yayıncı Kazancı')
                    ->state(function (LinkClick $record): string {
                        if ($record->is_skipped || $record->cpm_rate <= 0) return '$0.0000';
                        return '$' . number_format($record->cpm_rate / 1000, 4);
                    })
                    ->color(fn (LinkClick $record): string => ($record->cpm_rate > 0 && !$record->is_skipped) ? 'success' : 'gray'),

                // Owner Earn (site's cut — cached country CPM lookup, zero N+1)
                Tables\Columns\TextColumn::make('owner_earn')
                    ->label('Platform Payı')
                    ->state(function (LinkClick $record): string {
                        if ($record->is_skipped || $record->cpm_rate <= 0) {
                            return '$0.0000';
                        }
                        $advMap = cache()->remember('admin_country_adv_rates_map', 300, fn () => \App\Models\CpmRate::whereNotNull('country_id')->pluck('advertiser_rate', 'country_id')->toArray());
                        $advertiserRate = (float) ($advMap[$record->country_id] ?? 0);
                        $ownerEarn = max(0, ($advertiserRate - (float) $record->cpm_rate)) / 1000;
                        return '$' . number_format($ownerEarn, 4);
                    })
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),

                // Device
                Tables\Columns\TextColumn::make('device_type')
                    ->label('Cihaz')
                    ->sortable()
                    ->toggleable(),

                // OS
                Tables\Columns\TextColumn::make('os')
                    ->label('İşletim Sistemi')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Browser
                Tables\Columns\TextColumn::make('browser')
                    ->label('Tarayıcı')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Referer Domain (parsed from full URL)
                Tables\Columns\TextColumn::make('referrer')
                    ->label('Yönlendiren')
                    ->state(function (LinkClick $record): string {
                        if (!$record->referrer || $record->referrer === 'Direct Access') {
                            return 'Doğrudan';
                        }
                        return parse_url($record->referrer, PHP_URL_HOST) ?? $record->referrer;
                    })
                    ->searchable()
                    ->limit(30)
                    ->toggleable(),

                // Skipped icon
                Tables\Columns\IconColumn::make('is_skipped')
                    ->label('Atlandı mı?')
                    ->boolean()
                    ->trueIcon('heroicon-o-funnel')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                // Bot icon  
                Tables\Columns\IconColumn::make('is_bot')
                    ->label('Bot mu?')
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                // Reason filter (Ödendi / Örnekleme Dışı / Ödenmedi / Bot)
                SelectFilter::make('reason')
                    ->label('Durum')
                    ->options([
                        'paid'        => '🟢 Ödendi',
                        'sampled_out' => '🟡 Örnekleme Dışı',
                        'unpaid'      => '🔴 Ödenmedi',
                        'bot'         => '🤖 Bot',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'paid'        => $query->where('cpm_rate', '>', 0)->where('is_skipped', false)->where(function ($q) {
                                $q->where('is_bot', false)->orWhereNull('is_bot');
                            }),
                            'sampled_out' => $query->where('is_skipped', true),
                            'unpaid'      => $query->where('cpm_rate', '<=', 0)->where('is_skipped', false)->where(function ($q) {
                                $q->where('is_bot', false)->orWhereNull('is_bot');
                            }),
                            'bot'         => $query->where('is_bot', true),
                            default       => $query,
                        };
                    }),

                SelectFilter::make('user')
                    ->relationship('link.user', 'name')
                    ->searchable()
                    ->label('Yayıncı'),

                SelectFilter::make('link_id')
                    ->relationship('link', 'code')
                    ->searchable()
                    ->label('Kısa Kod'),

                SelectFilter::make('country')
                    ->label('Ülke')
                    ->options(fn () => cache()->remember('admin_click_filter_countries', 180, fn () => LinkClick::whereNotNull('country')
                        ->where('country', '!=', '')
                        ->distinct()
                        ->pluck('country', 'country')
                        ->toArray()))
                    ->searchable(),

                SelectFilter::make('device_type')
                    ->label('Cihaz')
                    ->options(fn () => cache()->remember('admin_click_filter_devices', 180, fn () => LinkClick::whereNotNull('device_type')
                        ->where('device_type', '!=', '')
                        ->distinct()
                        ->pluck('device_type', 'device_type')
                        ->toArray())),

                SelectFilter::make('os')
                    ->label('İşletim Sistemi')
                    ->options(fn () => cache()->remember('admin_click_filter_os', 180, fn () => LinkClick::whereNotNull('os')
                        ->where('os', '!=', '')
                        ->distinct()
                        ->pluck('os', 'os')
                        ->toArray()))
                    ->searchable(),

                TernaryFilter::make('is_bot')
                    ->label('Bot Durumu')
                    ->placeholder('Tümü')
                    ->trueLabel('Sadece Botlar')
                    ->falseLabel('Gerçek Ziyaretçiler'),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('created_from')->label('Başlangıç'),
                        DatePicker::make('created_until')->label('Bitiş'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),

                Filter::make('ip_search')
                    ->form([
                        \Filament\Forms\Components\TextInput::make('ip')
                            ->label('IP Adresi')
                            ->placeholder('Örn: 192.168.1.1'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['ip'] ?? null,
                            fn (Builder $query, $ip) => $query->where('ip_address', 'like', "%{$ip}%"),
                        );
                    }),
            ])
            ->filtersLayout(Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getWidgets(): array
    {
        return [
            LinkClickResource\Widgets\ClickStatsOverview::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLinkClicks::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false; // Click records are log data, cannot be created manually
    }
}
