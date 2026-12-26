<?php

namespace App\Filament\Resources\DmcaComplaintResource\Pages;

use App\Filament\Resources\DmcaComplaintResource;
use App\Filament\Resources\LinkResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewDmcaComplaint extends ViewRecord
{
    protected static string $resource = DmcaComplaintResource::class;

    protected function bustCaches(): void
    {
        cache()->forget('admin_nav_pending_dmca');
        cache()->forget('admin_exec_stats_v2');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('inspect_link')
                ->label('Link Kaydını Aç')
                ->icon('heroicon-o-link')
                ->color('gray')
                ->url(fn (): string => $this->record->link_id
                    ? LinkResource::getUrl('edit', ['record' => $this->record->link_id])
                    : LinkResource::getUrl('index', ['tableSearch' => $this->record->link_code])),

            Actions\Action::make('block_link')
                ->label('Linki Engelle & Çözümle')
                ->icon('heroicon-o-no-symbol')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Linki Engelle')
                ->modalDescription('Bu link engellenecek ve artık hedef adrese yönlendirme yapmayacaktır. Şikayet çözüldü olarak işaretlenecektir.')
                ->visible(fn (): bool => (bool) ($this->record->link && !$this->record->link->is_blocked))
                ->action(function (): void {
                    if ($this->record->link) {
                        $this->record->link->update(['is_blocked' => true]);
                        $this->record->update([
                            'status' => 'resolved',
                            'resolved_at' => now(),
                            'admin_notes' => ($this->record->admin_notes ? $this->record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Link engellendi.',
                        ]);
                        $this->bustCaches();
                        Notification::make()->title('Link engellendi ve şikayet çözümlendi')->success()->send();
                        $this->record->refresh();
                        $this->refreshFormData(['status', 'admin_notes']);
                    }
                }),

            Actions\Action::make('unblock_link')
                ->label('Link Engelini Kaldır')
                ->icon('heroicon-o-lock-open')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => (bool) ($this->record->link && $this->record->link->is_blocked))
                ->action(function (): void {
                    if ($this->record->link) {
                        $this->record->link->update(['is_blocked' => false]);
                        $this->record->update([
                            'admin_notes' => ($this->record->admin_notes ? $this->record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Link engeli kaldırıldı.',
                        ]);
                        $this->bustCaches();
                        Notification::make()->title('Link engeli kaldırıldı')->success()->send();
                        $this->record->refresh();
                        $this->refreshFormData(['admin_notes']);
                    }
                }),

            Actions\Action::make('resolve')
                ->label('Çözüldü İşaretle')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status !== 'resolved')
                ->action(function (): void {
                    $this->record->update([
                        'status' => 'resolved',
                        'resolved_at' => now(),
                        'admin_notes' => ($this->record->admin_notes ? $this->record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Şikayet çözüldü olarak işaretlendi.',
                    ]);
                    $this->bustCaches();
                    Notification::make()->title('Şikayet çözüldü olarak işaretlendi')->success()->send();
                    $this->record->refresh();
                    $this->refreshFormData(['status', 'admin_notes']);
                }),

            Actions\Action::make('reject')
                ->label('Şikayeti Reddet')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->status !== 'rejected')
                ->action(function (): void {
                    $this->record->update([
                        'status' => 'rejected',
                        'resolved_at' => now(),
                        'admin_notes' => ($this->record->admin_notes ? $this->record->admin_notes . "\n" : '') . '[' . now()->format('d.m.Y H:i') . '] Şikayet reddedildi.',
                    ]);
                    $this->bustCaches();
                    Notification::make()->title('Şikayet reddedildi')->warning()->send();
                    $this->record->refresh();
                    $this->refreshFormData(['status', 'admin_notes']);
                }),

            Actions\EditAction::make()->label('Düzenle'),
        ];
    }
}
