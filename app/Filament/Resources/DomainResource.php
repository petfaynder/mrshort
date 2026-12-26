<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DomainResource\Pages;
use App\Models\Domain;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class DomainResource extends Resource
{
    protected static ?string $model = Domain::class;

    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationGroup = 'Sistem & Ayarlar';

    protected static ?string $navigationLabel = 'Kısa Link Alan Adları';

    protected static ?string $modelLabel = 'Alan Adı';

    protected static ?string $pluralModelLabel = 'Alan Adları';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Alan Adı Bilgileri')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Görünen Ad')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('MRShort'),

                        Forms\Components\TextInput::make('domain')
                            ->label('Alan Adı (Domain)')
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true)
                            ->placeholder('mrshort.io')
                            ->helperText('Protokol (http/https) olmadan yalnızca alan adını girin'),

                        Forms\Components\Select::make('protocol')
                            ->label('Protokol')
                            ->options([
                                'https' => 'HTTPS (Önerilen)',
                                'http' => 'HTTP',
                            ])
                            ->default('https')
                            ->required(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif Alan Adı')
                            ->helperText('Aynı anda yalnızca bir alan adı aktif olabilir. Bunu aktif yaptığınızda diğerleri otomatik pasife alınır.')
                            ->default(false),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Görünen Ad')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('domain')
                    ->label('Alan Adı')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->description(fn (Domain $record): string => $record->getBaseUrl()),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Eklenme Tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktiflik Durumu'),
            ])
            ->actions([
                Tables\Actions\Action::make('verify_dns')
                    ->label('DNS Doğrula')
                    ->icon('heroicon-o-signal')
                    ->action(function (Domain $record) {
                        $host = trim((string) preg_replace('#^https?://#i', '', (string) $record->domain), '/');
                        $ip = $host !== '' ? gethostbyname($host) : '';

                        if ($host !== '' && $ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)) {
                            Notification::make()
                                ->title('DNS Doğrulaması Başarılı')
                                ->body("{$host} alan adı şu IP adresine çözümleniyor: {$ip}")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('DNS Çözümlenemedi')
                                ->body("{$host} için geçerli bir IP (A kaydı) çözümlenemedi. Lütfen DNS yönlendirmesini kontrol edin.")
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('setActive')
                    ->label('Aktif Yap')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Alan Adını Aktif Yap')
                    ->modalDescription('Yeni oluşturulacak tüm kısa linkler bu alan adını kullanacaktır.')
                    ->modalSubmitActionLabel('Evet, Aktif Yap')
                    ->hidden(fn (Domain $record): bool => (bool) $record->is_active)
                    ->action(function (Domain $record): void {
                        $record->setAsActive();

                        Notification::make()
                            ->title('Alan Adı Aktifleştirildi')
                            ->body("{$record->name} ({$record->domain}) artık aktif kısa link alan adıdır.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\DeleteAction::make()
                    ->label('Sil')
                    ->hidden(fn (Domain $record): bool => (bool) $record->is_active),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->action(function (Collection $records): void {
                            $active = $records->where('is_active', true);
                            $deletable = $records->where('is_active', false);

                            $deletable->each->delete();

                            if ($active->isNotEmpty()) {
                                Notification::make()
                                    ->title('Aktif alan adı silinemedi')
                                    ->body('Aktif kullanılan alan adı korunarak silme işleminden hariç tutuldu.')
                                    ->warning()
                                    ->send();
                            }

                            if ($deletable->isNotEmpty()) {
                                Notification::make()
                                    ->title("{$deletable->count()} alan adı silindi")
                                    ->success()
                                    ->send();
                            }
                        }),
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
            'index' => Pages\ListDomains::route('/'),
            'create' => Pages\CreateDomain::route('/create'),
            'edit' => Pages\EditDomain::route('/{record}/edit'),
        ];
    }
}
