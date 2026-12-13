<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\WithdrawalRequestResource;
use App\Models\WithdrawalRequest;
use App\Services\EmailService;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingWithdrawalsTriageWidget extends BaseWidget
{
    protected static ?string $heading = 'Bekleyen Para Çekme Kuyruğu (Hızlı Onay)';

    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                WithdrawalRequest::query()
                    ->with('user')
                    ->where('status', 'pending')
                    ->orderByDesc('is_flagged')
                    ->orderBy('created_at')
                    ->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Yayıncı')
                    ->description(fn (WithdrawalRequest $record): string => $record->user?->email ?? '')
                    ->searchable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Tutar')
                    ->money('USD')
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Yöntem')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('fraud_score')
                    ->label('Fraud Skoru')
                    ->badge()
                    ->formatStateUsing(fn (?int $state): string => $state ? "{$state}/100" : 'Hesaplanmadı')
                    ->color(fn (?int $state): string => match (true) {
                        $state === null || $state === 0 => 'gray',
                        $state <= 25 => 'success',
                        $state <= 50 => 'warning',
                        default => 'danger',
                    }),
                Tables\Columns\IconColumn::make('is_flagged')
                    ->label('Risk')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-exclamation')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Talep Tarihi')
                    ->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('quick_approve')
                    ->label('Onayla')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(fn (WithdrawalRequest $record): string => $record->is_flagged
                        ? "DİKKAT: Bu talep riskli işaretli ({$record->flag_reason}). Yine de onaylamak istiyor musunuz?"
                        : 'Bu temiz ödeme talebini onaylamak istiyor musunuz?')
                    ->action(function (WithdrawalRequest $record): void {
                        $record->update(['status' => 'approved']);
                        EmailService::sendWithdrawalStatusEmail($record, 'approved');
                        cache()->forget('admin_nav_pending_withdrawals');
                        cache()->forget('admin_exec_stats_v2');
                        Notification::make()->title("Talep #{$record->id} onaylandı")->success()->send();
                    }),
                Tables\Actions\Action::make('inspect')
                    ->label('İncele')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (WithdrawalRequest $record): string => WithdrawalRequestResource::getUrl('view', ['record' => $record])),
            ])
            ->paginated(false)
            ->emptyStateHeading('Bekleyen para çekme talebi yok')
            ->emptyStateDescription('Tüm yayıncı ödemeleri güncel durumda.')
            ->emptyStateIcon('heroicon-o-check-badge');
    }
}
