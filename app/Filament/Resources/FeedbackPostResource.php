<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FeedbackPostResource\Pages;
use App\Models\FeedbackComment;
use App\Models\FeedbackPost;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FeedbackPostResource extends Resource
{
    protected static ?string $model = FeedbackPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'Destek & Topluluk';
    protected static ?string $navigationLabel = 'Geri Bildirimler';
    protected static ?string $modelLabel = 'Geri Bildirim';
    protected static ?string $pluralModelLabel = 'Geri Bildirimler';
    protected static ?int $navigationSort = 3;

    public static function statusOptions(): array
    {
        return [
            'review' => 'İnceleniyor',
            'planned' => 'Planlandı',
            'in_progress' => 'Geliştiriliyor',
            'completed' => 'Tamamlandı',
            'declined' => 'Reddedildi',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->label('Kullanıcı')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required(),
                Forms\Components\TextInput::make('title')
                    ->label('Başlık')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                Forms\Components\TextInput::make('slug')
                    ->label('Kısa Ad (Slug)')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Forms\Components\Select::make('status')
                    ->label('Durum')
                    ->options(self::statusOptions())
                    ->required()
                    ->default('review'),
                Forms\Components\Textarea::make('description')
                    ->label('Açıklama')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Gönderen')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('vote_count')
                    ->sortable()
                    ->numeric()
                    ->label('Oy'),
                Tables\Columns\TextColumn::make('comment_count')
                    ->sortable()
                    ->numeric()
                    ->label('Yorum'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'review' => 'gray',
                        'planned' => 'info',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'declined' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Durum')
                    ->options(self::statusOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('official_response')
                    ->label('Resmi Yanıt Yaz')
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->color('info')
                    ->modalHeading(fn (FeedbackPost $record): string => "Resmi Yanıt Yaz: {$record->title}")
                    ->form([
                        Forms\Components\Textarea::make('response_text')
                            ->label('Resmi Yönetici Yanıtı')
                            ->placeholder('Kullanıcılara görünür resmi yanıtınızı yazın...')
                            ->required()
                            ->rows(4),
                        Forms\Components\Select::make('new_status')
                            ->label('Durumu Güncelle')
                            ->options(self::statusOptions())
                            ->default(fn (FeedbackPost $record): string => $record->status)
                            ->required(),
                    ])
                    ->action(function (FeedbackPost $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $beforeCount = (int) ($record->comment_count ?? 0);

                            $payload = [
                                'user_id' => auth()->id(),
                                'is_official_response' => true,
                            ];

                            foreach (['body', 'comment', 'content', 'message'] as $textCol) {
                                if (Schema::hasColumn('feedback_comments', $textCol)) {
                                    $payload[$textCol] = trim((string) $data['response_text']);
                                    break;
                                }
                            }

                            if (method_exists($record, 'comments')) {
                                $record->comments()->create($payload);
                            } else {
                                $fk = Schema::hasColumn('feedback_comments', 'feedback_post_id')
                                    ? 'feedback_post_id'
                                    : 'post_id';
                                $payload[$fk] = $record->id;
                                FeedbackComment::create($payload);
                            }

                            if (!empty($data['new_status']) && $data['new_status'] !== $record->status) {
                                $record->update(['status' => $data['new_status']]);
                            }

                            if ((int) ($record->fresh()?->comment_count ?? $beforeCount) === $beforeCount) {
                                $record->increment('comment_count');
                            }
                        });

                        Notification::make()
                            ->title('Resmi yanıt yayınlandı')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\Action::make('approve')
                    ->label('Planla')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(fn (FeedbackPost $record) => $record->update(['status' => 'planned']))
                    ->visible(fn (FeedbackPost $record) => $record->status === 'review'),
                Tables\Actions\Action::make('reject')
                    ->label('Reddet')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->action(fn (FeedbackPost $record) => $record->update(['status' => 'declined']))
                    ->visible(fn (FeedbackPost $record) => $record->status !== 'declined'),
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
            'index' => Pages\ListFeedbackPosts::route('/'),
            'create' => Pages\CreateFeedbackPost::route('/create'),
            'edit' => Pages\EditFeedbackPost::route('/{record}/edit'),
        ];
    }
}
