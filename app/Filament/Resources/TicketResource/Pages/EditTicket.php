<?php

namespace App\Filament\Resources\TicketResource\Pages;

use App\Filament\Resources\TicketResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditTicket extends EditRecord
{
    protected static string $resource = TicketResource::class;

    protected ?string $pendingAdminReply = null;

    public function mount($record): void
    {
        $this->record = $this->resolveRecord($record)->load('replies.user');
        $this->fillForm();
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $reply = trim((string) ($data['admin_reply'] ?? ''));
        $this->pendingAdminReply = $reply !== '' ? $reply : null;
        unset($data['admin_reply']);

        if ($this->pendingAdminReply !== null && ($data['status'] ?? $this->record->status) === 'open') {
            $data['status'] = 'in_progress';
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if ($this->pendingAdminReply !== null) {
            $replyMessage = $this->pendingAdminReply;
            $this->pendingAdminReply = null;

            $this->record->replies()->create([
                'user_id' => auth()->id(),
                'message' => $replyMessage,
            ]);

            if ($this->record->user) {
                $this->record->user->update([
                    'has_admin_message' => true,
                    'admin_message_ticket_id' => $this->record->id,
                ]);

                Notification::make()
                    ->title('Destek Talebinize Yanıt Verildi')
                    ->body("\"{$this->record->subject}\" başlıklı talebinize yeni bir yanıt gönderildi.")
                    ->info()
                    ->sendToDatabase($this->record->user);
            }

            $this->data['admin_reply'] = null;
            $this->data['status'] = $this->record->status;
            $this->record = $this->record->load('replies.user');
        }

        cache()->forget('admin_nav_open_tickets');
        cache()->forget('admin_exec_stats_v2');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Sil')
                ->after(function (): void {
                    cache()->forget('admin_nav_open_tickets');
                    cache()->forget('admin_exec_stats_v2');
                }),
        ];
    }
}
