<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Seo404LogResource\Pages;
use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use App\Services\Seo\SeoAuditService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class Seo404LogResource extends Resource
{
    protected static ?string $model = Seo404Log::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'İçerik & SEO';

    protected static ?string $navigationLabel = '404 Kayıtları';

    protected static ?string $modelLabel = '404 Kaydı';

    protected static ?string $pluralModelLabel = '404 Kayıtları';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return cache()->remember('admin_nav_unresolved_404', 120, function () {
            $count = static::getModel()::where('is_resolved', false)->count();

            return $count > 0 ? (string) $count : null;
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('path')
                    ->label('Bulunamayan Yol')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('hits')
                    ->label('Hit')
                    ->numeric()
                    ->sortable()
                    ->badge()
                    ->color(fn (int $state): string => $state >= 10 ? 'danger' : 'warning'),
                Tables\Columns\TextColumn::make('referrer')
                    ->label('Yönlendiren (Referrer)')
                    ->limit(40)
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_resolved')
                    ->label('Çözüldü')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_seen_at')
                    ->label('Son Görülme')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('hits', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_resolved')
                    ->label('Durum')
                    ->default(false)
                    ->trueLabel('Çözülenler')
                    ->falseLabel('Bekleyenler'),
            ])
            ->actions([
                Tables\Actions\Action::make('create_redirect')
                    ->label('301 Yönlendir')
                    ->icon('heroicon-o-arrow-uturn-right')
                    ->color('success')
                    ->form([
                        Forms\Components\TextInput::make('to_url')
                            ->label('Hedef URL')
                            ->default(fn (Seo404Log $record): string => app(SeoAuditService::class)->resolveSafeRedirectTarget((string) $record->path) ?? '/')
                            ->required()
                            ->maxLength(500),
                    ])
                    ->action(function (Seo404Log $record, array $data): void {
                        if (!app(SeoAuditService::class)->isSafeAutoRedirectSource((string) $record->path)) {
                            Notification::make()
                                ->title('Güvenlik Koruması: Bu yol 301 yönlendirilemez')
                                ->body('Tek segmentli kısa link kodları veya aktif rotalar kısa link trafiğini engellememek için 301 yönlendirilemez. Kaydı "Çözüldü İşaretle / Yoksay" ile kapatabilirsiniz.')
                                ->warning()
                                ->send();
                            return;
                        }

                        SeoRedirect::updateOrCreate(
                            ['from_path' => $record->path],
                            [
                                'to_url' => $data['to_url'],
                                'status_code' => 301,
                                'is_active' => true,
                                'notes' => '404 log kaydından oluşturuldu',
                            ]
                        );
                        cache()->forget('seo_active_redirects_map');
                        $record->update(['is_resolved' => true]);
                        cache()->forget('admin_nav_unresolved_404');

                        Notification::make()
                            ->title('301 Yönlendirme oluşturuldu')
                            ->body("{$record->path} → {$data['to_url']}")
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Seo404Log $record): bool => !$record->is_resolved && app(SeoAuditService::class)->isSafeAutoRedirectSource((string) $record->path)),
                Tables\Actions\Action::make('mark_resolved')
                    ->label('Çözüldü İşaretle / Yoksay')
                    ->icon('heroicon-o-check-circle')
                    ->color('gray')
                    ->action(function (Seo404Log $record): void {
                        $record->update(['is_resolved' => true]);
                        cache()->forget('admin_nav_unresolved_404');

                        Notification::make()
                            ->title('404 kaydı çözüldü olarak işaretlendi')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Seo404Log $record): bool => !$record->is_resolved),
                Tables\Actions\DeleteAction::make()->label('Sil'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('bulk_mark_resolved')
                        ->label('Seçilenleri Çözüldü İşaretle')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            $records->each(fn (Seo404Log $r) => $r->update(['is_resolved' => true]));
                            cache()->forget('admin_nav_unresolved_404');

                            Notification::make()
                                ->title('Seçilen 404 kayıtları çözüldü olarak işaretlendi')
                                ->success()
                                ->send();
                        }),
                    Tables\Actions\DeleteBulkAction::make()->label('Seçilenleri Sil'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSeo404Logs::route('/'),
        ];
    }
}
