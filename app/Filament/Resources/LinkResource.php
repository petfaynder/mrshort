<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LinkResource\Pages;
use App\Models\Link;
use Filament\Forms;
use Filament\Forms\Components\TextInput as FormTextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LinkResource extends Resource
{
    protected static ?string $model = Link::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'Yayıncılar & Linkler';

    protected static ?string $navigationLabel = 'Linkler';

    protected static ?string $modelLabel = 'Link';

    protected static ?string $pluralModelLabel = 'Linkler';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user']);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['code', 'original_url', 'title'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return [
            'Hedef' => \Illuminate\Support\Str::limit($record->original_url, 48),
            'Tıklama' => number_format((int) $record->clicks),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Link Detayları')
                    ->schema([
                        FormTextInput::make('original_url')
                            ->label('Hedef (Uzun) URL')
                            ->required()
                            ->url()
                            ->maxLength(2048)
                            ->columnSpanFull(),
                        FormTextInput::make('code')
                            ->label('Kısa Kod (Boş bırakılırsa otomatik üretilir)')
                            ->alphaDash()
                            ->maxLength(32)
                            ->unique(ignoreRecord: true)
                            ->rule(static fn () => function (string $attribute, $value, \Closure $fail): void {
                                if (filled($value) && Link::isReservedCode((string) $value)) {
                                    $fail('Bu kısa kod sistem tarafından rezerve edilmiştir ve kullanılamaz.');
                                }
                            })
                            ->nullable(),
                        FormTextInput::make('title')
                            ->label('Başlık')
                            ->nullable()
                            ->maxLength(255),
                        Forms\Components\Select::make('user_id')
                            ->label('Sahibi (Kullanıcı)')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->nullable(),
                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Son Kullanma Tarihi')
                            ->nullable(),
                        Forms\Components\Toggle::make('is_hidden')
                            ->label('Kullanıcı Panelinde Gizli')
                            ->default(false),
                        Forms\Components\Toggle::make('is_blocked')
                            ->label('Engelli (DMCA / İhlal)')
                            ->default(false),
                        Forms\Components\Toggle::make('use_wordpress')
                            ->label('WordPress Geçişini Kullan')
                            ->default(false),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(50)
            ->paginated([10, 25, 50, 100])
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kısa Kod')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->copyable()
                    ->copyableState(fn (Link $record): string => $record->shortLink()),
                Tables\Columns\TextColumn::make('short_url')
                    ->label('Kısa Link')
                    ->state(fn (Link $record): string => $record->shortLink())
                    ->url(fn (Link $record): string => $record->shortLink(), shouldOpenInNewTab: true)
                    ->color('info')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('original_url')
                    ->label('Hedef URL')
                    ->searchable()
                    ->limit(42)
                    ->tooltip(fn (Link $record): string => $record->original_url),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Yayıncı')
                    ->placeholder('Misafir')
                    ->searchable()
                    ->url(fn (Link $record): ?string => $record->user_id
                        ? UserResource::getUrl('edit', ['record' => $record->user_id])
                        : null
                    )
                    ->color('primary'),
                Tables\Columns\TextColumn::make('clicks')
                    ->label('Tıklama')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_blocked')
                    ->label('Engelli')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_blocked')
                    ->label('Engel Durumu'),
                Tables\Filters\TernaryFilter::make('is_hidden')
                    ->label('Gizli Linkler'),
                Tables\Filters\SelectFilter::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->label('Yayıncı'),
                Filter::make('code')
                    ->form([
                        FormTextInput::make('code')->label('Kısa Kod Ara'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => !empty($data['code'])
                        ? $query->where('code', 'like', "%{$data['code']}%")
                        : $query),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\Action::make('toggle_block')
                    ->label(fn (Link $record): string => $record->is_blocked ? 'Engeli Kaldır' : 'Engelle')
                    ->icon(fn (Link $record): string => $record->is_blocked ? 'heroicon-o-lock-open' : 'heroicon-o-no-symbol')
                    ->color(fn (Link $record): string => $record->is_blocked ? 'success' : 'warning')
                    ->requiresConfirmation()
                    ->action(function (Link $record) {
                        $record->update(['is_blocked' => !$record->is_blocked]);
                        Notification::make()
                            ->title($record->is_blocked ? 'Link engellendi' : 'Link engeli kaldırıldı')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('visit')
                    ->label('Hedefe Git')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Link $record) => $record->original_url)
                    ->openUrlInNewTab(),
                Tables\Actions\DeleteAction::make()->label('Sil'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('block_selected')
                        ->label('Seçilenleri Engelle')
                        ->icon('heroicon-o-no-symbol')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (\Illuminate\Database\Eloquent\Collection $records) => $records->each->update(['is_blocked' => true])),
                    Tables\Actions\BulkAction::make('unblock_selected')
                        ->label('Engeli Kaldır')
                        ->icon('heroicon-o-lock-open')
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(fn (\Illuminate\Database\Eloquent\Collection $records) => $records->each->update(['is_blocked' => false])),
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
            'index' => Pages\ListLinks::route('/'),
            'create' => Pages\CreateLink::route('/create'),
            'edit' => Pages\EditLink::route('/{record}/edit'),
            'hidden' => Pages\ListHiddenLinks::route('/hidden'),
            'inactive' => Pages\ListInactiveLinks::route('/inactive'),
        ];
    }
}
