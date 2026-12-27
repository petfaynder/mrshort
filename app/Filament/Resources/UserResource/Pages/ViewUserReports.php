<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Resources\Pages\Page;
use Filament\Actions\Action;

class ViewUserReports extends Page
{
    protected static string $resource = UserResource::class;

    protected static string $view = 'filament.resources.user-resource.pages.view-user-reports';

    public $record;
    public ?User $user = null;

    public function mount($record): void
    {
        $this->record = $record;
        $this->user = User::findOrFail($record);
    }

    public function getTitle(): string
    {
        return $this->user ? "Raporlar: {$this->user->name}" : 'Kullanıcı Raporları';
    }

    public function getHeading(): string
    {
        return $this->user ? "Raporlar: {$this->user->name}" : 'Kullanıcı Raporları';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back_to_user')
                ->label('Kullanıcıya Dön')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(fn () => UserResource::getUrl('edit', ['record' => $this->record])),

            Action::make('send_warning')
                ->label('Uyarı Gönder')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('warning')
                ->form([
                    \Filament\Forms\Components\Textarea::make('warning_message')
                        ->label('Uyarı Mesajı')
                        ->required()
                        ->rows(4)
                        ->default('Your account has been flagged for suspicious activity. Please review our Terms of Service.')
                        ->placeholder('Your account has been flagged for suspicious activity...'),
                ])
                ->action(function (array $data): void {
                    if ($this->user) {
                        \App\Models\Ticket::create([
                            'user_id'  => $this->user->id,
                            'subject'  => '[Admin Warning] Account Activity Review',
                            'message'  => $data['warning_message'],
                            'status'   => 'open',
                            'category' => 'general',
                            'priority' => 'high',
                        ]);
                    }
                    \Filament\Notifications\Notification::make()
                        ->title('Kullanıcıya uyarı gönderildi')
                        ->success()
                        ->send();
                })
                ->modalHeading('Kullanıcıya Uyarı Gönder')
                ->modalDescription('Bu işlem kullanıcıya yüksek öncelikli bir destek bildirimi oluşturur.'),

            Action::make('deactivate_user')
                ->label('Kullanıcıyı Askıya Al')
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Bu kullanıcı askıya alınsın mı?')
                ->modalDescription('Kullanıcı hesabı dondurulacak ve sisteme giriş yapamayacaktır.')
                ->action(function (): void {
                    if ($this->user && $this->user->id !== auth()->id()) {
                        $this->user->update([
                            'status' => 'deactivated',
                            'deactivation_reason' => 'Trafik raporu incelemesi sonucu askıya alındı.',
                            'deactivated_at' => now(),
                        ]);
                        \App\Services\AuditService::logUserDeactivation(auth()->id(), $this->user->id, 'Trafik raporu incelemesi');
                        \Filament\Notifications\Notification::make()
                            ->title('Kullanıcı askıya alındı')
                            ->warning()
                            ->send();
                    }
                })
                ->visible(fn () => $this->user && $this->user->id !== auth()->id() && !in_array($this->user->status, ['deactivated', 'banned'], true)),
        ];
    }
}
