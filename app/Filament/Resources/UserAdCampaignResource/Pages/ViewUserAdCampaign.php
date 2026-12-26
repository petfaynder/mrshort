<?php

namespace App\Filament\Resources\UserAdCampaignResource\Pages;

use App\Filament\Resources\UserAdCampaignResource;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewUserAdCampaign extends ViewRecord
{
    protected static string $resource = UserAdCampaignResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('approve')
                ->label('Onayla & Yayına Al')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->record->approval_status !== 'approved')
                ->requiresConfirmation()
                ->modalDescription(fn () => ($this->record->payment_status !== 'paid')
                    ? 'DİKKAT: Bu kampanyanın ödeme durumu henüz "Ödendi" değil (' . ($this->record->payment_status ?? 'unpaid') . '). Yine de onaylamak istiyor musunuz?'
                    : 'Kampanya onaylanacak ve ödeme yapıldığı için otomatik olarak yayına alınacaktır.')
                ->action(function () {
                    $shouldActivate = ($this->record->payment_status === 'paid') && !$this->record->isDepleted();
                    $this->record->update([
                        'approval_status' => 'approved',
                        'approved_at' => now(),
                        'rejection_reason' => null,
                        'is_active' => $shouldActivate,
                    ]);

                    UserAdCampaignResource::bustCaches();

                    if ($this->record->user) {
                        Notification::make()
                            ->title('Reklam Kampanyanız Onaylandı')
                            ->body("\"{$this->record->name}\" adlı reklam kampanyanız onaylandı ve yayına alındı.")
                            ->success()
                            ->sendToDatabase($this->record->user);
                    }

                    Notification::make()
                        ->title('Kampanya onaylandı' . ($shouldActivate ? ' ve yayına alındı' : ''))
                        ->success()
                        ->send();

                    $this->record->refresh();
                    $this->refreshFormData(['approval_status', 'rejection_reason', 'is_active']);
                }),

            Actions\Action::make('reject')
                ->label('Reddet')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn () => $this->record->approval_status !== 'rejected')
                ->form([
                    Forms\Components\Textarea::make('rejection_reason')
                        ->label('Red Gerekçesi')
                        ->required(),
                    Forms\Components\Toggle::make('refund_balance')
                        ->label('Kullanılmayan bakiyeyi kullanıcı hesabına iade et')
                        ->default(true)
                        ->visible(fn () => $this->record->payment_status === 'paid'),
                ])
                ->action(function (array $data) {
                    $refundedAmount = 0.0;
                    if (!empty($data['refund_balance']) && $this->record->payment_status === 'paid') {
                        $refundedAmount = (float) $this->record->refundUnusedBalance($data['rejection_reason'] ?? 'rejected_by_admin');
                        $this->record->refresh();
                    }

                    $this->record->update([
                        'approval_status' => 'rejected',
                        'rejection_reason' => $data['rejection_reason'],
                        'is_active' => false,
                        'payment_status' => $refundedAmount > 0 ? 'refunded' : $this->record->payment_status,
                    ]);

                    UserAdCampaignResource::bustCaches();

                    if ($this->record->user) {
                        $body = "\"{$this->record->name}\" kampanyanız reddedildi: {$data['rejection_reason']}";
                        if ($refundedAmount > 0) {
                            $body .= ' ($' . number_format($refundedAmount, 2) . ' bakiyenize iade edildi.)';
                        }
                        Notification::make()
                            ->title('Reklam Kampanyanız Reddedildi')
                            ->body($body)
                            ->danger()
                            ->sendToDatabase($this->record->user);
                    }

                    Notification::make()
                        ->title('Kampanya reddedildi' . ($refundedAmount > 0 ? ' ($' . number_format($refundedAmount, 2) . ' iade edildi)' : ''))
                        ->warning()
                        ->send();

                    $this->record->refresh();
                    $this->refreshFormData(['approval_status', 'rejection_reason', 'is_active', 'payment_status']);
                }),

            Actions\Action::make('toggle_active')
                ->label(fn () => $this->record->is_active ? 'Duraklat' : 'Aktifleştir')
                ->icon(fn () => $this->record->is_active ? 'heroicon-o-pause-circle' : 'heroicon-o-play-circle')
                ->color(fn () => $this->record->is_active ? 'warning' : 'success')
                ->visible(fn () => $this->record->approval_status === 'approved' && $this->record->payment_status === 'paid')
                ->action(function () {
                    $this->record->update(['is_active' => !$this->record->is_active]);
                    UserAdCampaignResource::bustCaches();
                    Notification::make()
                        ->title($this->record->is_active ? 'Kampanya aktifleştirildi' : 'Kampanya duraklatıldı')
                        ->success()
                        ->send();
                    $this->refreshFormData(['is_active']);
                }),

            Actions\EditAction::make()->label('Düzenle'),
            Actions\DeleteAction::make()
                ->label('Sil')
                ->after(fn () => UserAdCampaignResource::bustCaches()),
        ];
    }
}
