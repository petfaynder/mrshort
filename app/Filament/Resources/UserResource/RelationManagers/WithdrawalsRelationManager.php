<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Filament\Resources\WithdrawalRequestResource;
use App\Models\WithdrawalRequest;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class WithdrawalsRelationManager extends RelationManager
{
    protected static string $relationship = 'withdrawalRequests';

    protected static ?string $title = 'Çekim Talepleri';

    protected static ?string $modelLabel = 'Çekim Talebi';

    protected static ?string $pluralModelLabel = 'Çekim Talepleri';

    protected static ?string $icon = 'heroicon-o-banknotes';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('amount')
                    ->label('Tutar')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                Forms\Components\Select::make('payment_method')
                    ->label('Ödeme Yöntemi')
                    ->options([
                        'PayPal' => 'PayPal',
                        'Bank Transfer' => 'Banka Havalesi',
                        'Crypto' => 'Kripto (USDT / BTC)',
                        'Papara' => 'Papara',
                    ])
                    ->required(),
                Forms\Components\Select::make('status')
                    ->label('Durum')
                    ->options([
                        'pending' => 'Beklemede',
                        'approved' => 'Onaylandı',
                        'completed' => 'Ödendi',
                        'cancelled' => 'İptal Edildi',
                    ])
                    ->default('pending')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Tutar')
                    ->money('USD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Yöntem'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Durum')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Beklemede',
                        'approved' => 'Onaylandı',
                        'completed' => 'Tamamlandı',
                        'cancelled' => 'İptal Edildi',
                        'rejected' => 'Reddedildi',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'info',
                        'completed' => 'success',
                        'cancelled', 'rejected' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Tarih')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('inspect')
                    ->label('Detay & İşlem')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (WithdrawalRequest $record): string => WithdrawalRequestResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
