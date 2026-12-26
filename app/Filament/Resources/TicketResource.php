<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TicketResource\Pages;
use App\Models\Ticket;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Destek & Topluluk';

    protected static ?string $navigationLabel = 'Destek Talepleri';

    protected static ?string $modelLabel = 'Destek Talebi';

    protected static ?string $pluralModelLabel = 'Destek Talepleri';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['subject', 'user.name', 'user.email'];
    }

    public static function getNavigationBadge(): ?string
    {
        return cache()->remember('admin_nav_open_tickets', 60, function () {
            $count = static::getModel()::where('status', 'open')->count();
            return $count > 0 ? (string) $count : null;
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make()
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->relationship('user', 'name')
                            ->label('Kullanıcı')
                            ->searchable()
                            ->required()
                            ->disabledOn('edit'),
                        Forms\Components\TextInput::make('subject')
                            ->required()
                            ->label('Konu')
                            ->maxLength(191)
                            ->disabledOn('edit'),
                        Forms\Components\Select::make('category')
                            ->options([
                                'payment' => 'Ödeme',
                                'technical' => 'Teknik',
                                'account' => 'Hesap',
                                'general' => 'Genel',
                            ])
                            ->default('general')
                            ->label('Kategori')
                            ->required(),
                        Forms\Components\Select::make('priority')
                            ->options([
                                'low' => 'Düşük',
                                'medium' => 'Orta',
                                'high' => 'Yüksek',
                            ])
                            ->default('medium')
                            ->label('Öncelik')
                            ->required(),
                    ]),

                Forms\Components\Textarea::make('message')
                    ->required()
                    ->label('Mesaj İçeriği')
                    ->rows(4)
                    ->columnSpanFull()
                    ->visibleOn('create'),

                Forms\Components\Select::make('status')
                    ->options([
                        'open' => 'Açık',
                        'in_progress' => 'İşlemde',
                        'resolved' => 'Çözüldü',
                        'closed' => 'Kapatıldı',
                    ])
                    ->default('open')
                    ->label('Durum')
                    ->required(),

                Forms\Components\Section::make('Yazışma Geçmişi')
                    ->description('Mesaj geçmişini görüntüleyin ve yanıt gönderin')
                    ->visibleOn('edit')
                    ->schema([
                        Forms\Components\View::make('filament.components.ticket-conversation')
                            ->viewData(fn (?Ticket $record) => ['record' => $record?->load('replies.user')])
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('admin_reply')
                            ->label('Yönetici Yanıtı')
                            ->placeholder('Kullanıcıya yanıtınızı buraya yazın...')
                            ->rows(4)
                            ->hidden(fn (?Ticket $record) => !$record || in_array($record->status, ['closed', 'resolved'], true))
                            ->columnSpanFull(),

                        Forms\Components\Actions::make([
                            \Filament\Forms\Components\Actions\Action::make('send_reply')
                                ->label('Yanıt Gönder')
                                ->icon('heroicon-o-paper-airplane')
                                ->color('success')
                                ->action(function (?Ticket $record, \Filament\Resources\Pages\EditRecord $livewire) {
                                    if (!$record) {
                                        return;
                                    }

                                    $adminReply = trim((string) ($livewire->data['admin_reply'] ?? ''));

                                    if ($adminReply === '') {
                                        Notification::make()
                                            ->title('Yanıt alanı boş bırakılamaz')
                                            ->danger()
                                            ->send();
                                        return;
                                    }

                                    $record->replies()->create([
                                        'user_id' => auth()->id(),
                                        'message' => $adminReply,
                                    ]);

                                    if ($record->status === 'open') {
                                        $record->status = 'in_progress';
                                        $record->save();
                                    }

                                    // Sync Livewire form state so Save Changes does not overwrite status back to 'open'
                                    $livewire->data['status'] = $record->status;
                                    $livewire->data['admin_reply'] = null;
                                    $livewire->record = $record->load('replies.user');

                                    if ($record->user) {
                                        $record->user->update([
                                            'has_admin_message' => true,
                                            'admin_message_ticket_id' => $record->id,
                                        ]);

                                        Notification::make()
                                            ->title('Destek Talebinize Yanıt Verildi')
                                            ->body("\"{$record->subject}\" başlıklı talebinize yeni bir yanıt gönderildi.")
                                            ->info()
                                            ->sendToDatabase($record->user);
                                    }

                                    cache()->forget('admin_nav_open_tickets');
                                    cache()->forget('admin_exec_stats_v2');

                                    Notification::make()
                                        ->title('Yanıt başarıyla gönderildi!')
                                        ->success()
                                        ->send();
                                })
                                ->hidden(fn (?Ticket $record) => !$record || in_array($record->status, ['closed', 'resolved'], true)),
                        ]),
                    ])
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kullanıcı')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('subject')
                    ->label('Konu')
                    ->searchable()
                    ->sortable()
                    ->limit(45),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => 'Açık',
                        'in_progress' => 'İşlemde',
                        'closed' => 'Kapatıldı',
                        'resolved' => 'Çözüldü',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'danger',
                        'in_progress' => 'warning',
                        'closed' => 'gray',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'payment' => 'Ödeme',
                        'technical' => 'Teknik',
                        'account' => 'Hesap',
                        'general' => 'Genel',
                        default => $state,
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('priority')
                    ->label('Öncelik')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'low' => 'Düşük',
                        'medium' => 'Orta',
                        'high' => 'Yüksek',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'high' => 'danger',
                        'medium' => 'warning',
                        'low' => 'success',
                        default => 'gray',
                    })
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'open' => 'Açık',
                        'in_progress' => 'İşlemde',
                        'resolved' => 'Çözüldü',
                        'closed' => 'Kapatıldı',
                    ])
                    ->label('Durum'),
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'payment' => 'Ödeme',
                        'technical' => 'Teknik',
                        'account' => 'Hesap',
                        'general' => 'Genel',
                    ])
                    ->label('Kategori'),
                Tables\Filters\SelectFilter::make('priority')
                    ->options([
                        'low' => 'Düşük',
                        'medium' => 'Orta',
                        'high' => 'Yüksek',
                    ])
                    ->label('Öncelik'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Yanıtla')
                    ->icon('heroicon-o-chat-bubble-left-right'),
                Tables\Actions\Action::make('resolve')
                    ->label('Hızlı Çözümle')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Ticket $record) {
                        $record->update(['status' => 'resolved']);
                        cache()->forget('admin_nav_open_tickets');
                        cache()->forget('admin_exec_stats_v2');
                        Notification::make()->title('Talep çözüldü olarak işaretlendi')->success()->send();
                    })
                    ->visible(fn (Ticket $record) => !in_array($record->status, ['resolved', 'closed'], true)),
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
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
