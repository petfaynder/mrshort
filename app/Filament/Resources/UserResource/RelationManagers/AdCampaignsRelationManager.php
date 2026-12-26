<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AdCampaignsRelationManager extends RelationManager
{
    protected static string $relationship = 'adCampaigns';

    protected static ?string $title = 'Reklam Kampanyaları';

    protected static ?string $icon = 'heroicon-o-megaphone';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Hidden::make('campaign_type')
                    ->default('user'),
                Forms\Components\TextInput::make('name')
                    ->label('Kampanya Adı')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('targeting_rules.popup_url')
                    ->label('Hedef URL')
                    ->url()
                    ->required(),
                Forms\Components\TextInput::make('budget')
                    ->label('Bütçe')
                    ->numeric()
                    ->prefix('$')
                    ->default(10)
                    ->required(),
                Forms\Components\Select::make('payment_status')
                    ->label('Ödeme Durumu')
                    ->options([
                        'paid' => 'Ödendi',
                        'unpaid' => 'Ödenmedi',
                    ])
                    ->default('paid')
                    ->required(),
                Forms\Components\Select::make('approval_status')
                    ->label('Onay Durumu')
                    ->options([
                        'pending' => 'Bekliyor',
                        'approved' => 'Onaylandı',
                        'rejected' => 'Reddedildi',
                    ])
                    ->default('approved')
                    ->required(),
                Forms\Components\Toggle::make('is_active')
                    ->label('Yayında')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Kampanya')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('budget')
                    ->label('Bütçe')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Ödeme')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'paid' ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('approval_status')
                    ->label('Onay')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('total_clicks')
                    ->numeric()
                    ->sortable()
                    ->label('Tıklama'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Yayında')
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
