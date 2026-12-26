<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Http\Controllers\Admin\ImpersonationController;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\User;
use App\Services\AuditService;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Yayıncılar & Linkler';

    protected static ?string $navigationLabel = 'Kullanıcılar';

    protected static ?string $modelLabel = 'Kullanıcı';

    protected static ?string $pluralModelLabel = 'Kullanıcılar';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'register_ip'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return [
            'E-posta' => $record->email,
            'Durum' => $record->status ?? 'active',
            'Bakiye' => '$' . number_format((float) $record->earnings, 2),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return cache()->remember('admin_users_today_count', 60, function () {
            $count = static::getModel()::whereBetween('created_at', [
                today()->startOfDay(),
                today()->endOfDay(),
            ])->count();

            return $count > 0 ? (string) $count : null;
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Kullanıcı Detayları')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Temel Bilgiler')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    TextInput::make('name')
                                        ->label('Kullanıcı Adı')
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('email')
                                        ->label('E-posta')
                                        ->email()
                                        ->required()
                                        ->maxLength(255),
                                    TextInput::make('first_name')
                                        ->label('Ad')
                                        ->maxLength(255)
                                        ->nullable(),
                                    TextInput::make('last_name')
                                        ->label('Soyad')
                                        ->maxLength(255)
                                        ->nullable(),
                                    TextInput::make('password')
                                        ->label('Şifre')
                                        ->password()
                                        ->maxLength(255)
                                        ->autocomplete('new-password')
                                        ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                        ->dehydrated(fn ($state) => filled($state))
                                        ->required(fn (string $context): bool => $context === 'create')
                                        ->helperText('Şifreyi değiştirmek istemiyorsanız boş bırakın.'),
                                    Select::make('status')
                                        ->label('Hesap Durumu')
                                        ->options([
                                            'active' => 'Aktif',
                                            'deactivated' => 'Donduruldu',
                                            'banned' => 'Yasaklandı',
                                            'pending' => 'Beklemede',
                                        ])
                                        ->default('active')
                                        ->required()
                                        ->helperText('Güvenli dondurma veya yasaklama için tablodaki aksiyon butonlarını kullanmanız önerilir.'),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Finans & Abonelik')
                            ->icon('heroicon-o-currency-dollar')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    Select::make('plan')
                                        ->label('Abonelik Planı')
                                        ->options([
                                            'free' => 'Ücretsiz Plan',
                                            'pro' => 'Pro Plan',
                                            'vip' => 'VIP Plan',
                                        ])
                                        ->default('free')
                                        ->nullable(),
                                    Select::make('vip_level_id')
                                        ->label('VIP Seviyesi')
                                        ->relationship('vipLevel', 'name')
                                        ->nullable(),
                                    Forms\Components\DateTimePicker::make('expiration')
                                        ->label('Plan Bitiş Tarihi')
                                        ->nullable(),
                                    Forms\Components\Placeholder::make('computed_earnings')
                                        ->label('Toplam Bakiye (Hesaplanan)')
                                        ->content(fn (?User $record): string => $record ? '$' . number_format((float) $record->earnings, 4) : '$0.0000')
                                        ->helperText('Link + Referans kazançları toplamıdır.'),
                                    TextInput::make('link_earnings')
                                        ->label('Link Kazançları')
                                        ->numeric()
                                        ->step(0.0001)
                                        ->default(0)
                                        ->nullable(),
                                    TextInput::make('referral_earnings')
                                        ->label('Referans Kazançları')
                                        ->numeric()
                                        ->step(0.0001)
                                        ->default(0)
                                        ->nullable(),
                                ]),
                                Forms\Components\Grid::make(2)->schema([
                                    Select::make('payment_method')
                                        ->label('Ödeme Yöntemi')
                                        ->options([
                                            'paypal' => 'PayPal',
                                            'bank_transfer' => 'Banka Havalesi / EFT',
                                            'crypto' => 'Kripto / USDT',
                                            'papara' => 'Papara',
                                        ])
                                        ->nullable(),
                                    Forms\Components\Textarea::make('payment_account')
                                        ->label('Ödeme Hesabı (Cüzdan / IBAN)')
                                        ->nullable()
                                        ->rows(1),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Oyunlaştırma')
                            ->icon('heroicon-o-star')
                            ->schema([
                                Forms\Components\Grid::make(3)->schema([
                                    TextInput::make('gamification_points')
                                        ->label('XP / Oyun Puanı')
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('virtual_currency')
                                        ->label('Sanal Para (Coin)')
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('monthly_goal')
                                        ->label('Aylık Hedef')
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('current_streak')
                                        ->label('Mevcut Seri (Gün)')
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('longest_streak')
                                        ->label('En Uzun Seri')
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('streak_freeze_available')
                                        ->label('Seri Dondurma Hakkı')
                                        ->numeric()
                                        ->default(0),
                                ]),
                            ]),

                        Forms\Components\Tabs\Tab::make('Ayarlar & Sistem')
                            ->icon('heroicon-o-cog-8-tooth')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Toggle::make('is_admin')
                                        ->label('Sistem Yöneticisi (Admin) Mi?')
                                        ->inline(false)
                                        ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                                        ->default(false),
                                    TextInput::make('referral_code')
                                        ->label('Referans Davet Kodu')
                                        ->maxLength(255)
                                        ->nullable(),
                                ]),
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Toggle::make('telegram_bonus_enabled')
                                        ->label('Telegram Trafik Bonusu Aktif Mi?')
                                        ->inline(false)
                                        ->default(false),
                                    TextInput::make('deactivation_reason')
                                        ->label('Dondurma / Yasaklama Gerekçesi')
                                        ->maxLength(255)
                                        ->nullable()
                                        ->disabled(),
                                ]),
                                Forms\Components\Section::make('Salt Okunur Sistem Bilgileri')
                                    ->description('Sistem kayıtları ve tarihçeler otomatik güncellenir.')
                                    ->schema([
                                        Forms\Components\Grid::make(2)->schema([
                                            Forms\Components\Placeholder::make('created_at')
                                                ->label('Kayıt Tarihi')
                                                ->content(fn (?User $record): string => $record?->created_at ? $record->created_at->format('d.m.Y H:i') : '-'),
                                            Forms\Components\Placeholder::make('updated_at')
                                                ->label('Son Güncelleme')
                                                ->content(fn (?User $record): string => $record?->updated_at ? $record->updated_at->format('d.m.Y H:i') : '-'),
                                            Forms\Components\Placeholder::make('last_login_at')
                                                ->label('Son Giriş')
                                                ->content(fn (?User $record): string => $record?->last_login_at ? $record->last_login_at->format('d.m.Y H:i') : 'Hiç giriş yapmadı'),
                                            Forms\Components\Placeholder::make('deactivated_at')
                                                ->label('Dondurulma / Yasaklanma Tarihi')
                                                ->content(fn (?User $record): string => $record?->deactivated_at ? $record->deactivated_at->format('d.m.Y H:i') : '-'),
                                        ]),
                                    ])
                                    ->collapsible()
                                    ->collapsed(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(50)
            ->paginated([25, 50, 100, 250])
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('name')
                    ->label('Kullanıcı Adı')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('E-posta')
                    ->searchable()
                    ->copyable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'active' => 'Aktif',
                        'deactivated' => 'Donduruldu',
                        'banned' => 'Yasaklı',
                        'pending' => 'Beklemede',
                        default => (string) $state,
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'active' => 'success',
                        'deactivated', 'pending' => 'warning',
                        'banned' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('plan')
                    ->label('Plan')
                    ->sortable()
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'free' => 'gray',
                        'pro' => 'primary',
                        'vip' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('earnings')
                    ->label('Bakiye')
                    ->getStateUsing(fn (User $record): float => (float) $record->earnings)
                    ->money('USD')
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $dir = strtolower($direction) === 'asc' ? 'asc' : 'desc';
                        return $query->orderByRaw("(COALESCE(link_earnings, 0) + COALESCE(referral_earnings, 0)) {$dir}");
                    }),
                Tables\Columns\IconColumn::make('is_admin')
                    ->label('Yönetici')
                    ->boolean()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('expiration')
                    ->label('Plan Bitişi')
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('register_ip')
                    ->label('Kayıt IP')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Kayıt Tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Güncellenme')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Hesap Durumu')
                    ->options([
                        'active' => 'Aktif',
                        'deactivated' => 'Donduruldu',
                        'banned' => 'Yasaklı',
                        'pending' => 'Beklemede',
                    ]),
                SelectFilter::make('plan')
                    ->label('Abonelik Planı')
                    ->options([
                        'free' => 'Ücretsiz Plan',
                        'pro' => 'Pro Plan',
                        'vip' => 'VIP Plan',
                    ]),
                TernaryFilter::make('is_admin')
                    ->label('Yönetici Durumu'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\Action::make('adjustBalance')
                    ->label('Bakiye Ekle / Düzelt')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->modalHeading(fn (User $record): string => "{$record->name} — Bakiye Ekle / Düzelt (Mevcut: $" . number_format((float) $record->earnings, 4) . ')')
                    ->form([
                        Select::make('operation')
                            ->label('İşlem Türü')
                            ->options([
                                'add' => 'Bakiye Ekle (+)',
                                'deduct' => 'Bakiye Düş (-)',
                            ])
                            ->default('add')
                            ->required()
                            ->native(false),
                        TextInput::make('amount')
                            ->label('Tutar ($)')
                            ->numeric()
                            ->minValue(0.0001)
                            ->step(0.0001)
                            ->prefix('$')
                            ->required(),
                        Forms\Components\Textarea::make('reason')
                            ->label('Gerekçe / Açıklama')
                            ->placeholder('Örn: Promosyon telafisi, manuel bakiye düzeltmesi...')
                            ->required()
                            ->maxLength(500)
                            ->rows(2),
                    ])
                    ->action(function (User $record, array $data): void {
                        $amount = round((float) ($data['amount'] ?? 0), 4);
                        $operation = $data['operation'] ?? 'add';
                        $reason = trim((string) ($data['reason'] ?? ''));

                        if ($amount <= 0) {
                            Notification::make()
                                ->title('Geçersiz tutar')
                                ->danger()
                                ->send();
                            return;
                        }

                        $success = DB::transaction(function () use ($record, $amount, $operation): bool {
                            $lockedUser = User::whereKey($record->id)->lockForUpdate()->first();
                            if (!$lockedUser) {
                                return false;
                            }

                            if ($operation === 'deduct') {
                                if ((float) $lockedUser->earnings < $amount) {
                                    return false;
                                }
                                return (bool) $lockedUser->deductEarnings($amount);
                            }

                            $lockedUser->increment('link_earnings', $amount);
                            return true;
                        });

                        if (!$success) {
                            Notification::make()
                                ->title('Yetersiz Bakiye')
                                ->body('Düşülmek istenen tutar kullanıcının mevcut bakiyesinden fazla.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $record->refresh();
                        $sign = $operation === 'deduct' ? '-' : '+';
                        $desc = "Yönetici tarafından {$record->email} (#{$record->id}) bakiyesi güncellendi ({$sign}\$" . number_format($amount, 4) . "). Gerekçe: {$reason}";

                        self::recordAuditLog('balance_adjusted', $desc);

                        cache()->forget('admin_withdrawal_stats_overview');
                        cache()->forget('admin_exec_stats_v2');

                        Notification::make()
                            ->title('Bakiye Güncellendi')
                            ->body("Yeni bakiye: $" . number_format((float) $record->earnings, 4))
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('toggleBan')
                    ->label(fn (User $record): string => $record->status === 'banned' ? 'Yasağı Kaldır' : 'Yasakla')
                    ->icon(fn (User $record): string => $record->status === 'banned' ? 'heroicon-o-lock-open' : 'heroicon-o-no-symbol')
                    ->color(fn (User $record): string => $record->status === 'banned' ? 'success' : 'danger')
                    ->visible(fn (User $record): bool => $record->id !== auth()->id() && !$record->is_admin)
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record): string => $record->status === 'banned' ? 'Kullanıcı Yasağını Kaldır' : 'Kullanıcıyı Kalıcı Yasakla')
                    ->modalDescription(fn (User $record): string => $record->status === 'banned'
                        ? "{$record->name} ({$record->email}) hesabının yasağını kaldırıp tekrar aktif hale getirmek istiyor musunuz?"
                        : "{$record->name} ({$record->email}) hesabını kalıcı olarak yasaklamak istediğinize emin misiniz?")
                    ->form(fn (User $record): array => $record->status === 'banned' ? [] : [
                        Forms\Components\Textarea::make('ban_reason')
                            ->label('Yasaklama Gerekçesi')
                            ->placeholder('Örn: Sahte trafik / bot tıklama ihlali')
                            ->required()
                            ->maxLength(255)
                            ->rows(2),
                    ])
                    ->action(function (User $record, array $data, $livewire): void {
                        if ($record->status === 'banned') {
                            $record->update([
                                'status' => 'active',
                                'deactivation_reason' => null,
                                'deactivated_at' => null,
                            ]);

                            self::recordAuditLog('user_reactivated', "{$record->email} (#{$record->id}) hesabının yasağı kaldırıldı.");

                            Notification::make()
                                ->title('Yasak Kaldırıldı')
                                ->body("{$record->name} hesabı tekrar aktif duruma getirildi.")
                                ->success()
                                ->send();
                        } else {
                            $reason = trim((string) ($data['ban_reason'] ?? 'Kullanım koşulları ihlali'));
                            $record->update([
                                'status' => 'banned',
                                'deactivation_reason' => $reason,
                                'deactivated_at' => now(),
                            ]);

                            self::recordAuditLog('user_banned', "{$record->email} (#{$record->id}) hesabı kalıcı olarak yasaklandı. Gerekçe: {$reason}");

                            Notification::make()
                                ->title('Hesap Yasaklandı')
                                ->body("{$record->name} hesabı yasaklandı. Gerekçe: {$reason}")
                                ->warning()
                                ->send();
                        }

                        $livewire->resetTable();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('loginAsUser')
                        ->label('Kullanıcı Olarak Gir')
                        ->icon('heroicon-o-arrow-right-on-rectangle')
                        ->color('info')
                        ->visible(fn (User $record): bool => $record->id !== auth()->id() && !$record->is_admin)
                        ->requiresConfirmation()
                        ->modalHeading('Kullanıcı Oturumuna Geç')
                        ->modalDescription(fn (User $record): string => "{$record->name} ({$record->email}) hesabına geçiş yapmak istediğinize emin misiniz?")
                        ->action(fn (User $record) => app(ImpersonationController::class)->loginAs(request(), $record)),
                    Tables\Actions\Action::make('deactivateAccount')
                        ->label('Hesabı Dondur')
                        ->icon('heroicon-o-pause-circle')
                        ->color('warning')
                        ->visible(fn (User $record): bool => $record->id !== auth()->id() && !$record->is_admin && !in_array($record->status, ['deactivated', 'banned'], true))
                        ->form([
                            Select::make('reason')
                                ->label('Dondurma Gerekçesi')
                                ->options([
                                    'terms_violation' => 'Hizmet Şartları İhlali',
                                    'suspicious_activity' => 'Şüpheli Trafik / Aktivite',
                                    'payment_fraud' => 'Ödeme / Çekim Suistimali',
                                    'spam' => 'Spam / Kötüye Kullanım',
                                    'user_request' => 'Kullanıcı Talebi',
                                    'inactive' => 'Pasif Hesap',
                                    'other' => 'Diğer',
                                ])
                                ->required()
                                ->native(false),
                            Forms\Components\Textarea::make('custom_reason')
                                ->label('Ek Açıklama (Opsiyonel)')
                                ->placeholder('Detaylı açıklama ekleyin...')
                                ->rows(3),
                        ])
                        ->action(function (User $record, array $data, $livewire): void {
                            $reasonLabels = [
                                'terms_violation' => 'Hizmet Şartları İhlali',
                                'suspicious_activity' => 'Şüpheli Trafik / Aktivite',
                                'payment_fraud' => 'Ödeme / Çekim Suistimali',
                                'spam' => 'Spam / Kötüye Kullanım',
                                'user_request' => 'Kullanıcı Talebi',
                                'inactive' => 'Pasif Hesap',
                                'other' => 'Diğer',
                            ];

                            $fullReason = $reasonLabels[$data['reason']] ?? $data['reason'];
                            if (!empty($data['custom_reason'])) {
                                $fullReason .= ': ' . $data['custom_reason'];
                            }

                            $record->update([
                                'status' => 'deactivated',
                                'deactivation_reason' => $fullReason,
                                'deactivated_at' => now(),
                            ]);

                            AuditService::logUserDeactivation(auth()->id(), $record->id, $fullReason);

                            Notification::make()
                                ->title('Hesap Donduruldu')
                                ->body("Kullanıcı hesabı devre dışı bırakıldı. Gerekçe: {$fullReason}")
                                ->success()
                                ->send();
                            $livewire->resetTable();
                        })
                        ->modalHeading('Hesabı Devre Dışı Bırak')
                        ->modalDescription('Hesabı dondurma gerekçesini seçin. Kullanıcı giriş yaptığında bu gerekçeyi görecektir.'),
                    Tables\Actions\Action::make('reactivateAccount')
                        ->label('Hesabı Aktifleştir')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(function (User $record, $livewire): void {
                            $record->update([
                                'status' => 'active',
                                'deactivation_reason' => null,
                                'deactivated_at' => null,
                            ]);
                            self::recordAuditLog('user_reactivated', "{$record->email} (#{$record->id}) hesabı yeniden aktifleştirildi.");
                            Notification::make()
                                ->title('Hesap Aktifleştirildi')
                                ->body('Kullanıcı hesabı tekrar aktif duruma getirildi.')
                                ->success()
                                ->send();
                            $livewire->resetTable();
                        })
                        ->requiresConfirmation()
                        ->modalHeading('Hesabı Yeniden Aktifleştir')
                        ->modalDescription('Kullanıcının tüm panel özelliklerine erişimi yeniden açılacaktır.')
                        ->visible(fn (User $record): bool => in_array($record->status, ['deactivated', 'pending'], true)),
                    Tables\Actions\Action::make('sendMessage')
                        ->label('Destek Mesajı Gönder')
                        ->icon('heroicon-o-envelope')
                        ->color('info')
                        ->form([
                            TextInput::make('subject')
                                ->label('Konu')
                                ->required()
                                ->maxLength(255),
                            Forms\Components\Textarea::make('message')
                                ->label('Mesaj')
                                ->required()
                                ->rows(5),
                        ])
                        ->action(function (User $record, array $data): void {
                            $ticket = Ticket::create([
                                'user_id' => $record->id,
                                'subject' => '[Yönetici Mesajı] ' . $data['subject'],
                                'message' => 'Yönetici tarafından başlatılan bildirim mesajı.',
                                'status' => 'in_progress',
                                'category' => 'general',
                                'priority' => 'high',
                            ]);

                            $ticket->replies()->create([
                                'user_id' => auth()->id(),
                                'message' => $data['message'],
                            ]);

                            $record->update([
                                'has_admin_message' => true,
                                'admin_message_ticket_id' => $ticket->id,
                            ]);

                            cache()->forget('admin_nav_open_tickets');

                            Notification::make()
                                ->title('Mesaj Gönderildi')
                                ->body("{$record->name} için destek mesajı oluşturuldu.")
                                ->success()
                                ->send();
                        })
                        ->modalHeading('Kullanıcıya Mesaj Gönder')
                        ->modalDescription('Destek talebi oluşturur ve kullanıcıya bildirim gönderir.'),
                    Tables\Actions\Action::make('viewReports')
                        ->label('Trafik Raporları')
                        ->url(fn (User $record): string => static::getUrl('reports', ['record' => $record]))
                        ->icon('heroicon-o-chart-bar'),
                    Tables\Actions\Action::make('deleteAccount')
                        ->label('Hesabı Sil')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->visible(fn (User $record): bool => $record->id !== auth()->id() && !$record->is_admin)
                        ->action(function (User $record, $livewire): void {
                            $record->delete();
                            Notification::make()
                                ->title('Hesap Silindi')
                                ->body('Kullanıcı hesabı kalıcı olarak silindi.')
                                ->success()
                                ->send();
                            $livewire->resetTable();
                        })
                        ->requiresConfirmation()
                        ->modalHeading('Hesabı Kalıcı Olarak Sil')
                        ->modalDescription('Bu kullanıcı hesabını kalıcı olarak silmek istediğinize emin misiniz? Bu işlem geri alınamaz.'),
                ])->tooltip('Diğer İşlemler'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            $records->reject(fn (User $u) => $u->id === auth()->id() || $u->is_admin)->each->delete();
                        }),
                ]),
            ]);
    }

    protected static function recordAuditLog(string $action, string $description): void
    {
        try {
            AuditLog::log($action, $description);
        } catch (\Throwable) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'description' => $description,
                'ip_address' => request()->ip(),
                'method' => request()->method(),
            ]);
        }
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\AdCampaignsRelationManager::class,
            RelationManagers\WithdrawalsRelationManager::class,
            RelationManagers\TicketsRelationManager::class,
            RelationManagers\LinksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
            'reports' => Pages\ViewUserReports::route('/{record}/reports'),
        ];
    }
}
