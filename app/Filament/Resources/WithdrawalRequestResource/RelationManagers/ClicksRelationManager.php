<?php

namespace App\Filament\Resources\WithdrawalRequestResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ClicksRelationManager extends RelationManager
{
    protected static string $relationship = 'clicks';

    protected static ?string $title = 'Tıklama Detayları';

    protected static ?string $modelLabel = 'Tıklama';

    protected static ?string $pluralModelLabel = 'Tıklamalar';

    public function table(Table $table): Table
    {
        $agg = $this->getOwnerRecord()->clicks()
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN is_bot = true THEN 1 ELSE 0 END) as bots,
                COUNT(DISTINCT ip_address) as unique_ips,
                COUNT(DISTINCT country_id) as countries
            ')
            ->first();

        $total = (int) ($agg->total ?? 0);
        $bots = (int) ($agg->bots ?? 0);
        $uniqueIps = (int) ($agg->unique_ips ?? 0);
        $countries = (int) ($agg->countries ?? 0);

        $headerStats = $total > 0
            ? "📊 Toplam: " . number_format($total) .
              " | 🤖 Bot: {$bots} (" . round($bots / $total * 100, 1) . "%) " .
              " | 🌍 Ülke: {$countries} " .
              " | 🔗 Tekil IP: " . number_format($uniqueIps)
            : "Henüz tıklama yok";

        return $table
            ->heading($headerStats)
            ->description('Bu para çekme talebine bağlı tıklamaların listesi')
            ->recordTitleAttribute('ip_address')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('IP kopyalandı'),
                Tables\Columns\TextColumn::make('country')
                    ->label('Ülke')
                    ->placeholder('Bilinmiyor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('device_type')
                    ->label('Cihaz')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Desktop' => 'primary',
                        'Mobile' => 'success',
                        'Tablet' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('os')
                    ->label('İşletim Sistemi')
                    ->placeholder('Bilinmiyor'),
                Tables\Columns\TextColumn::make('browser')
                    ->label('Tarayıcı')
                    ->placeholder('Bilinmiyor'),
                Tables\Columns\TextColumn::make('referrer')
                    ->label('Yönlendiren')
                    ->placeholder('Doğrudan')
                    ->limit(30)
                    ->tooltip(fn ($state) => $state),
                Tables\Columns\IconColumn::make('is_bot')
                    ->label('Bot')
                    ->boolean()
                    ->trueIcon('heroicon-o-cpu-chip')
                    ->falseIcon('heroicon-o-user')
                    ->trueColor('danger')
                    ->falseColor('success'),
                Tables\Columns\TextColumn::make('cpm_rate')
                    ->label('CPM')
                    ->numeric(4)
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_bot')
                    ->label('Bot Durumu')
                    ->trueLabel('Sadece Botlar')
                    ->falseLabel('Sadece Gerçek')
                    ->placeholder('Tümü'),
                Tables\Filters\SelectFilter::make('device_type')
                    ->label('Cihaz Türü')
                    ->options([
                        'Desktop' => 'Masaüstü',
                        'Mobile' => 'Mobil',
                        'Tablet' => 'Tablet',
                        'Other' => 'Diğer',
                    ]),
                Tables\Filters\SelectFilter::make('country')
                    ->label('Ülke')
                    ->searchable()
                    ->options(fn () => $this->getOwnerRecord()->clicks()
                        ->whereNotNull('country')
                        ->where('country', '!=', '')
                        ->distinct()
                        ->pluck('country', 'country')
                        ->toArray()),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_csv')
                    ->label('CSV İndir')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        $ownerId = $this->getOwnerRecord()->id;
                        return response()->streamDownload(function () use ($ownerId) {
                            $out = fopen('php://output', 'w');
                            fputcsv($out, ['IP', 'Ulke', 'Cihaz', 'OS', 'Tarayici', 'Referrer', 'Bot', 'Tarih']);
                            foreach (\App\Models\LinkClick::where('withdrawal_id', $ownerId)->toBase()->cursor() as $click) {
                                fputcsv($out, [
                                    $click->ip_address,
                                    $click->country ?? 'Bilinmiyor',
                                    $click->device_type ?? 'Bilinmiyor',
                                    $click->os ?? 'Bilinmiyor',
                                    $click->browser ?? 'Bilinmiyor',
                                    $click->referrer ?? 'Dogrudan',
                                    $click->is_bot ? 'Evet' : 'Hayir',
                                    $click->created_at,
                                ]);
                            }
                            fclose($out);
                        }, 'clicks_' . $ownerId . '.csv');
                    }),
            ])
            ->paginated([10, 25, 50, 100]);
    }
}
