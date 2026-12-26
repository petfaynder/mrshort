<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\Link;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LinksRelationManager extends RelationManager
{
    protected static string $relationship = 'links';

    protected static ?string $title = 'Kısaltılan Linkler';

    protected static ?string $icon = 'heroicon-o-link';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('original_url')
                    ->label('Hedef URL')
                    ->required()
                    ->url()
                    ->maxLength(2000),
                Forms\Components\TextInput::make('code')
                    ->label('Kısa Kod (Boşsa otomatik)')
                    ->alphaDash()
                    ->nullable()
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('title')
                    ->label('Başlık')
                    ->maxLength(255),
                Forms\Components\Toggle::make('is_blocked')
                    ->label('Engelli (DMCA / İhlal)')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->label('Kısa Link')
                    ->formatStateUsing(fn (Link $record) => $record->shortLink())
                    ->copyable()
                    ->copyableState(fn (Link $record) => $record->shortLink()),
                Tables\Columns\TextColumn::make('original_url')
                    ->label('Hedef URL')
                    ->limit(40)
                    ->searchable()
                    ->tooltip(fn (Link $record) => $record->original_url),
                Tables\Columns\TextColumn::make('clicks')
                    ->label('Tıklama')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_hidden')
                    ->boolean()
                    ->trueIcon('heroicon-o-eye-slash')
                    ->falseIcon('heroicon-o-eye')
                    ->trueColor('warning')
                    ->falseColor('success')
                    ->label('Gizli'),
                Tables\Columns\IconColumn::make('is_blocked')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('success')
                    ->label('Engelli'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Yeni Link'),
            ])
            ->actions([
                Tables\Actions\Action::make('toggle_block')
                    ->label(fn (Link $record): string => $record->is_blocked ? 'Engeli Kaldır' : 'Engelle')
                    ->icon(fn (Link $record): string => $record->is_blocked ? 'heroicon-o-lock-open' : 'heroicon-o-no-symbol')
                    ->color(fn (Link $record): string => $record->is_blocked ? 'success' : 'warning')
                    ->requiresConfirmation()
                    ->action(function (Link $record): void {
                        $record->update(['is_blocked' => !$record->is_blocked]);
                        Notification::make()
                            ->title($record->is_blocked ? 'Link engellendi' : 'Link engeli kaldırıldı')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\Action::make('visit')
                    ->label('Hedefe Git')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Link $record): string => $record->original_url ?? '#')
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
}
