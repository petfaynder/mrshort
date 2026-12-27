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
                ->modalDescription(function (): string {
                    if ($this->record->payment_provider === 'bank_transfer' && $this->record->payment_status === 'pending') {
                        return 'Bu kampanya Banka Havalesi / EFT ile oluşturulmuş (Ref: ' . ($this->record->external_payment_id ?: 'Belirtilmemiş') . '). Onayladığınızda ödeme durumu "Ödendi" olarak işaretlenecek ve kampanya yayına alınacaktır.';
                    }

                    return ($this->record->payment_status !== 'paid')
                        ? 'DİKKAT: Bu kampanyanın ödeme durumu henüz "Ödendi" değil (' . ($this->record->payment_status ?? 'unpaid') . '). Yine de onaylamak istiyor musunuz?'
                        : 'Kampanya onaylanacak ve ödeme yapıldığı için otomatik olarak yayına alınacaktır.';
                })
                ->action(function () {
                    $isBankTransferPending = $this->record->payment_provider === 'bank_transfer' && $this->record->payment_status === 'pending';
                    $effectivePaid = ($this->record->payment_status === 'paid') || $isBankTransferPending;
                    $shouldActivate = $effectivePaid && !$this->record->isDepleted();

                    $updatePayload = [
                        'approval_status' => 'approved',
                        'approved_at' => now(),
                        'rejection_reason' => null,
                        'is_active' => $shouldActivate,
                    ];

                    if ($isBankTransferPending) {
                        $updatePayload['payment_status'] = 'paid';
                        $updatePayload['paid_at'] = now();
                    }

                    $this->record->update($updatePayload);

                    UserAdCampaignResource::bustCaches();

                    if ($this->record->user) {
                        Notification::make()
                            ->title('Ad Campaign Approved')
                            ->body($shouldActivate
                                ? "Your ad campaign \"{$this->record->name}\" has been approved and is now active."
                                : "Your ad campaign \"{$this->record->name}\" has been approved.")
                            ->success()
                            ->sendToDatabase($this->record->user);
                    }

                    Notification::make()
                        ->title('Kampanya onaylandı' . ($shouldActivate ? ' ve yayına alındı' : ''))
                        ->success()
                        ->send();

                    $this->record->refresh();
                    $this->refreshFormData(['approval_status', 'rejection_reason', 'is_active', 'payment_status']);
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
                    $updatePayload = [
                        'approval_status' => 'rejected',
                        'rejection_reason' => $data['rejection_reason'],
                        'is_active' => false,
                        'payment_status' => $this->record->payment_status,
                    ];

                    if ($this->record->payment_status === 'paid') {
                        if (!empty($data['refund_balance'])) {
                            $refundedAmount = (float) $this->record->refundUnusedBalance($data['rejection_reason'] ?? 'rejected_by_admin');
                            $this->record->refresh();
                            $updatePayload['payment_status'] = $refundedAmount > 0 ? 'refunded' : $this->record->payment_status;
                        } else {
                            $rules = is_array($this->record->targeting_rules) ? $this->record->targeting_rules : [];
                            $rules['refunded_at'] = now()->toIso8601String();
                            $rules['refunded_amount'] = 0;
                            $rules['refund_forfeited'] = true;
                            $updatePayload['targeting_rules'] = $rules;
                        }
                    }

                    $this->record->update($updatePayload);

                    UserAdCampaignResource::bustCaches();

                    if ($this->record->user) {
                        $body = "Your ad campaign \"{$this->record->name}\" was rejected. Reason: {$data['rejection_reason']}";
                        if ($refundedAmount > 0) {
                            $body .= ' ($' . number_format($refundedAmount, 2) . ' has been refunded to your account balance.)';
                        }
                        Notification::make()
                            ->title('Ad Campaign Rejected')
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
