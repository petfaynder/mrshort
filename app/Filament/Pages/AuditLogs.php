<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogs extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationLabel = 'Denetim Kayıtları';
    protected static ?string $title = 'Denetim Kayıtları';
    protected static ?string $navigationGroup = 'Sistem & Ayarlar';
    protected static ?int $navigationSort = 100;
    protected static string $view = 'filament.pages.audit-logs';

    public function table(Table $table): Table
    {
        return $table
            ->query(AuditLog::query()->with(['user'])->latest())
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),

                TextColumn::make('action_label')
                    ->label('İşlem')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where('action', 'like', "%{$search}%");
                    }),

                TextColumn::make('user.name')
                    ->label('Kullanıcı')
                    ->default('Sistem / Misafir')
                    ->searchable(),

                TextColumn::make('description')
                    ->label('Açıklama')
                    ->limit(60)
                    ->tooltip(fn (AuditLog $record): string => $record->description ?? '')
                    ->searchable(),

                TextColumn::make('ip_address')
                    ->label('IP Adresi')
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('method')
                    ->label('Metot')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'GET' => 'gray',
                        'POST' => 'success',
                        'PUT', 'PATCH' => 'warning',
                        'DELETE' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('İşlem Türü')
                    ->options([
                        'login' => 'Giriş',
                        'logout' => 'Çıkış',
                        'login_failed' => 'Başarısız Giriş',
                        'withdrawal_request' => 'Çekim Talebi',
                        'withdrawal_approved' => 'Çekim Onayı',
                        'withdrawal_rejected' => 'Çekim Reddi',
                        'balance_adjusted' => 'Bakiye Düzeltme',
                        'user_deactivated' => 'Hesap Dondurma',
                        'user_banned' => 'Hesap Yasaklama',
                        'user_reactivated' => 'Hesap Aktifleştirme',
                        'admin_impersonate' => 'Kullanıcı Taklidi (Impersonation)',
                        'settings_changed' => 'Ayar Değişikliği',
                    ]),

                SelectFilter::make('user_id')
                    ->label('Kullanıcı')
                    ->relationship('user', 'name')
                    ->searchable(),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('Başlangıç Tarihi'),
                        DatePicker::make('until')->label('Bitiş Tarihi'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->poll('30s');
    }
}
