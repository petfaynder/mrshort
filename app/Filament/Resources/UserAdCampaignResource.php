<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserAdCampaignResource\Pages;
use App\Models\AdCampaign;
use App\Models\Country;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class UserAdCampaignResource extends Resource
{
    protected static ?string $model = AdCampaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Finans & Reklam';

    protected static ?string $navigationLabel = 'Kullanıcı Reklamları';

    protected static ?string $modelLabel = 'Kullanıcı Reklamı';

    protected static ?string $pluralModelLabel = 'Kullanıcı Reklamları';

    protected static ?int $navigationSort = 5;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('campaign_type', 'user')
            ->with(['user']);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = cache()->remember('admin_nav_pending_user_ads', 60, function () {
            return AdCampaign::where('campaign_type', 'user')
                ->where('approval_status', 'pending')
                ->count();
        });

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Kampanya Bilgileri')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Kampanya Adı')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('user_id')
                            ->label('Reklamveren Kullanıcı')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->required(),
                        Forms\Components\TextInput::make('targeting_rules.popup_url')
                            ->label('Hedef Pop-under URL')
                            ->url()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('approval_status')
                            ->label('Onay Durumu')
                            ->options([
                                'pending' => 'Onay Bekliyor',
                                'approved' => 'Onaylandı',
                                'rejected' => 'Reddedildi',
                            ])
                            ->default('approved')
                            ->live()
                            ->required(),
                        Forms\Components\Select::make('payment_status')
                            ->label('Ödeme Durumu')
                            ->options([
                                'unpaid' => 'Ödenmedi',
                                'paid' => 'Ödendi',
                                'failed' => 'Başarısız',
                                'refunded' => 'İade Edildi',
                            ])
                            ->default('paid')
                            ->required(),
                        Forms\Components\Select::make('payment_provider')
                            ->label('Ödeme Yöntemi')
                            ->options([
                                'balance' => 'Hesap Bakiyesi',
                                'crypto' => 'Cryptomus (Kripto)',
                                'cryptomus' => 'Cryptomus (Kripto)',
                                'card' => 'Kredi Kartı (Gumroad)',
                                'gumroad' => 'Kredi Kartı (Gumroad)',
                            ])
                            ->nullable(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Yayında (Aktif)')
                            ->default(false),
                        Forms\Components\Toggle::make('is_telegram_promotion')
                            ->label('Telegram Kanal Tanıtımı (+%25)')
                            ->default(false),
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Red Gerekçesi')
                            ->visible(fn (Forms\Get $get) => $get('approval_status') === 'rejected')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Hedefleme Kuralları')
                    ->schema([
                        Forms\Components\Select::make('targeting_rules.countries')
                            ->label('Hedef Ülkeler')
                            ->multiple()
                            ->searchable()
                            ->options(fn () => ['ALL' => 'Tüm Ülkeler'] + Country::whereNotNull('name')->orderBy('name')->pluck('name', 'iso_code')->toArray()),
                        Forms\Components\TextInput::make('targeting_rules.desired_clicks')
                            ->label('Satın Alınan Tıklama Paketi')
                            ->numeric()
                            ->default(1000)
                            ->minValue(0),
                        Forms\Components\CheckboxList::make('targeting_rules.devices')
                            ->label('Hedef Cihazlar')
                            ->options([
                                'desktop' => 'Masaüstü',
                                'mobile' => 'Mobil',
                                'tablet' => 'Tablet',
                            ])
                            ->columns(3),
                        Forms\Components\CheckboxList::make('targeting_rules.os')
                            ->label('Hedef İşletim Sistemleri')
                            ->options([
                                'ios' => 'iOS',
                                'android' => 'Android',
                                'windows' => 'Windows',
                                'macos' => 'macOS',
                                'linux' => 'Linux',
                                'other' => 'Diğer',
                            ])
                            ->columns(3),
                    ])->columns(2),

                Forms\Components\Section::make('Bütçe, Zamanlama ve İstatistikler')
                    ->schema([
                        Forms\Components\TextInput::make('budget')
                            ->label('Toplam Bütçe')
                            ->prefix('$')
                            ->numeric()
                            ->default(0)
                            ->required(),
                        Forms\Components\TextInput::make('daily_click_limit')
                            ->label('Günlük Tıklama Limiti')
                            ->numeric()
                            ->nullable(),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Başlangıç Tarihi')
                            ->nullable(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Bitiş Tarihi')
                            ->nullable(),
                        Forms\Components\TextInput::make('total_impressions')
                            ->label('Toplam Gösterim')
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                        Forms\Components\TextInput::make('total_clicks')
                            ->label('Teslim Edilen Tıklama')
                            ->numeric()
                            ->default(0)
                            ->disabled(),
                    ])->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Kampanya')
                    ->searchable()
                    ->limit(28)
                    ->description(fn (AdCampaign $record): string => $record->is_telegram_promotion ? 'Telegram Tanıtımı' : 'Pop-under Reklam'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kullanıcı')
                    ->searchable(),
                Tables\Columns\TextColumn::make('popup_url_display')
                    ->label('Hedef URL')
                    ->state(fn (AdCampaign $record): string => $record->popup_url ?? '—')
                    ->url(fn (AdCampaign $record): ?string => $record->popup_url, shouldOpenInNewTab: true)
                    ->limit(36),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Ödeme')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'paid' => 'Ödendi',
                        'refunded' => 'İade Edildi',
                        'failed' => 'Başarısız',
                        default => 'Ödenmedi',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'paid' => 'success',
                        'refunded' => 'info',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('approval_status')
                    ->label('Onay')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approved' => 'Onaylandı',
                        'rejected' => 'Reddedildi',
                        default => 'Bekliyor',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Yayında')
                    ->boolean(),
                Tables\Columns\TextColumn::make('delivery_progress')
                    ->label('Tıklama / Hedef')
                    ->state(function (AdCampaign $record): string {
                        $goal = $record->desired_clicks;
                        return $goal > 0
                            ? number_format((int) $record->total_clicks) . ' / ' . number_format($goal)
                            : number_format((int) $record->total_clicks);
                    }),
                Tables\Columns\TextColumn::make('total_impressions')
                    ->label('Gösterim')
                    ->numeric()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('budget')
                    ->label('Bütçe')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d M Y')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('approval_status')
                    ->label('Onay Durumu')
                    ->options([
                        'pending' => 'Onay Bekliyor',
                        'approved' => 'Onaylandı',
                        'rejected' => 'Reddedildi',
                    ]),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Ödeme Durumu')
                    ->options([
                        'paid' => 'Ödendi',
                        'unpaid' => 'Ödenmedi',
                        'failed' => 'Başarısız',
                        'refunded' => 'İade Edildi',
                    ]),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Yayın Durumu'),
            ])
            ->actions([
                Action::make('approve')
                    ->label('Onayla & Yayına Al')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (AdCampaign $record) => $record->approval_status !== 'approved')
                    ->requiresConfirmation()
                    ->modalDescription(fn (AdCampaign $record) => ($record->payment_status !== 'paid')
                        ? 'DİKKAT: Bu kampanyanın ödeme durumu henüz "Ödendi" değil (' . ($record->payment_status ?? 'unpaid') . '). Yine de onaylamak istiyor musunuz?'
                        : 'Kampanya onaylanacak ve ödeme yapıldığı için otomatik olarak yayına alınacaktır.')
                    ->action(function (AdCampaign $record) {
                        $shouldActivate = ($record->payment_status === 'paid') && !$record->isDepleted();
                        $record->update([
                            'approval_status' => 'approved',
                            'approved_at' => now(),
                            'rejection_reason' => null,
                            'is_active' => $shouldActivate,
                        ]);

                        cache()->forget('admin_nav_pending_user_ads');

                        if ($record->user) {
                            Notification::make()
                                ->title('Reklam Kampanyanız Onaylandı')
                                ->body("\"{$record->name}\" adlı reklam kampanyanız onaylandı ve yayına alındı.")
                                ->success()
                                ->sendToDatabase($record->user);
                        }

                        Notification::make()
                            ->title('Kampanya onaylandı' . ($shouldActivate ? ' ve yayına alındı' : ''))
                            ->success()
                            ->send();
                    }),
                Action::make('reject')
                    ->label('Reddet')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (AdCampaign $record) => $record->approval_status !== 'rejected')
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->label('Red Gerekçesi')
                            ->required(),
                        Forms\Components\Toggle::make('refund_balance')
                            ->label('Kullanılmayan bakiyeyi kullanıcı hesabına iade et')
                            ->default(true)
                            ->visible(fn (AdCampaign $record) => $record->payment_status === 'paid' && $record->payment_provider === 'balance'),
                    ])
                    ->action(function (AdCampaign $record, array $data) {
                        $refundedAmount = 0.0;
                        if (
                            !empty($data['refund_balance'])
                            && $record->payment_status === 'paid'
                            && $record->payment_provider === 'balance'
                            && $record->user
                        ) {
                            $paidTotal = (float) (data_get($record->targeting_rules, 'paid_amount') ?? $record->budget ?? 0);
                            $goal = $record->desired_clicks;
                            $deliveredRatio = ($goal > 0) ? min(1.0, ((int) $record->total_clicks) / $goal) : 0.0;
                            $refundedAmount = round(max(0.0, $paidTotal * (1.0 - $deliveredRatio)), 4);

                            if ($refundedAmount > 0) {
                                $record->user->refundEarnings($refundedAmount);
                            }
                        }

                        $record->update([
                            'approval_status' => 'rejected',
                            'rejection_reason' => $data['rejection_reason'],
                            'is_active' => false,
                            'payment_status' => $refundedAmount > 0 ? 'refunded' : $record->payment_status,
                        ]);

                        cache()->forget('admin_nav_pending_user_ads');

                        if ($record->user) {
                            $body = "\"{$record->name}\" kampanyanız reddedildi: {$data['rejection_reason']}";
                            if ($refundedAmount > 0) {
                                $body .= ' ($' . number_format($refundedAmount, 2) . ' bakiyenize iade edildi.)';
                            }
                            Notification::make()
                                ->title('Reklam Kampanyanız Reddedildi')
                                ->body($body)
                                ->danger()
                                ->sendToDatabase($record->user);
                        }

                        Notification::make()
                            ->title('Kampanya reddedildi' . ($refundedAmount > 0 ? ' ($' . number_format($refundedAmount, 2) . ' iade edildi)' : ''))
                            ->warning()
                            ->send();
                    }),
                Action::make('toggle_active')
                    ->label(fn (AdCampaign $record) => $record->is_active ? 'Duraklat' : 'Aktifleştir')
                    ->icon(fn (AdCampaign $record) => $record->is_active ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                    ->color(fn (AdCampaign $record) => $record->is_active ? 'warning' : 'success')
                    ->visible(fn (AdCampaign $record) => $record->approval_status === 'approved' && $record->payment_status === 'paid')
                    ->action(function (AdCampaign $record) {
                        $record->update(['is_active' => !$record->is_active]);
                        Notification::make()
                            ->title($record->is_active ? 'Kampanya aktifleştirildi' : 'Kampanya duraklatıldı')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()->label('Düzenle'),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserAdCampaigns::route('/'),
            'create' => Pages\CreateUserAdCampaign::route('/create'),
            'view' => Pages\ViewUserAdCampaign::route('/{record}'),
            'edit' => Pages\EditUserAdCampaign::route('/{record}/edit'),
        ];
    }
}
