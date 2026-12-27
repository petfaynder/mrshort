<?php

namespace App\Filament\Resources\TeamResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TeamMembersRelationManager extends RelationManager
{
    protected static string $relationship = 'members';

    protected static ?string $title = 'Takım Üyeleri';

    protected static ?string $modelLabel = 'Takım Üyesi';

    protected static ?string $pluralModelLabel = 'Takım Üyeleri';

    protected static ?string $icon = 'heroicon-o-users';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required()
                    ->label('Kullanıcı'),
                Forms\Components\Select::make('role')
                    ->label('Rol')
                    ->options([
                        'leader' => 'Lider',
                        'officer' => 'Yetkili',
                        'member' => 'Üye',
                    ])
                    ->required()
                    ->default('member'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Üye')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Rol')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'leader' => 'Lider',
                        'officer' => 'Yetkili',
                        'member' => 'Üye',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'leader' => 'danger',
                        'officer' => 'warning',
                        'member' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Katılım Tarihi')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->after(fn () => $this->getOwnerRecord()->updateMemberCount()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->after(fn () => $this->getOwnerRecord()->updateMemberCount()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(fn () => $this->getOwnerRecord()->updateMemberCount()),
                ]),
            ]);
    }
}
