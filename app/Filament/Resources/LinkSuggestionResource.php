<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LinkSuggestionResource\Pages;
use App\Models\LinkSuggestion;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class LinkSuggestionResource extends Resource
{
    protected static ?string $model = LinkSuggestion::class;

    protected static ?string $navigationIcon = 'heroicon-o-light-bulb';

    protected static ?string $navigationGroup = 'İçerik & SEO';

    protected static ?string $navigationLabel = 'Link Önerileri';

    protected static ?string $modelLabel = 'Link Önerisi';

    protected static ?string $pluralModelLabel = 'Link Önerileri';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Öneri İçeriği')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Örn: Post at Peak Hours'),
                        Forms\Components\Textarea::make('text')
                            ->label('Açıklama')
                            ->required()
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Örn: Share your links between 18:00–22:00 for best results.'),
                    ]),
                Forms\Components\Section::make('Görünüm Ayarları')
                    ->schema([
                        Forms\Components\TextInput::make('icon')
                            ->label('Material Symbol İkonu')
                            ->required()
                            ->maxLength(50)
                            ->default('lightbulb')
                            ->placeholder('Örn: trending_up, public, attach_money')
                            ->helperText('Google Material Symbols ikon adını kullanın (fonts.google.com/icons)'),
                        Forms\Components\Select::make('color')
                            ->label('Renk Teması')
                            ->required()
                            ->options([
                                'green'  => '🟢 Yeşil',
                                'blue'   => '🔵 Mavi',
                                'amber'  => '🟡 Kehribar',
                                'purple' => '🟣 Mor',
                                'rose'   => '🔴 Gül',
                                'cyan'   => '🔵 Camgöbeği',
                                'orange' => '🟠 Turuncu',
                                'teal'   => '🟢 Turkuaz',
                                'indigo' => '🔵 İndigo',
                                'pink'   => '🩷 Pembe',
                            ])
                            ->default('blue'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText('Pasif öneriler kullanıcı panelinde gösterilmez'),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sıralama')
                            ->numeric()
                            ->default(0)
                            ->helperText('Küçük sayı = yüksek öncelik (yalnızca yönetim sıralaması için)'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        $colorLabels = [
            'green'  => 'Yeşil',
            'blue'   => 'Mavi',
            'amber'  => 'Kehribar',
            'purple' => 'Mor',
            'rose'   => 'Gül',
            'cyan'   => 'Camgöbeği',
            'orange' => 'Turuncu',
            'teal'   => 'Turkuaz',
            'indigo' => 'İndigo',
            'pink'   => 'Pembe',
        ];

        return $table
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable()
                    ->width('60px'),
                Tables\Columns\TextColumn::make('icon')
                    ->label('İkon')
                    ->formatStateUsing(fn (string $state): string => '<span class="material-symbols-outlined text-xl align-middle" title="' . e($state) . '">' . e($state) . '</span>')
                    ->html()
                    ->width('80px'),
                Tables\Columns\TextColumn::make('color')
                    ->label('Renk')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $colorLabels[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'green'  => 'success',
                        'blue'   => 'info',
                        'amber'  => 'warning',
                        'purple' => 'gray',
                        'rose'   => 'danger',
                        'cyan'   => 'info',
                        'orange' => 'warning',
                        'teal'   => 'success',
                        'indigo' => 'info',
                        'pink'   => 'danger',
                        default  => 'gray',
                    })
                    ->width('100px'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->limit(40),
                Tables\Columns\TextColumn::make('text')
                    ->label('Açıklama')
                    ->searchable()
                    ->limit(60)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Sıra')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Durum')
                    ->placeholder('Tümü')
                    ->trueLabel('Sadece Aktifler')
                    ->falseLabel('Sadece Pasifler'),
                Tables\Filters\SelectFilter::make('color')
                    ->label('Renk')
                    ->options($colorLabels),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\DeleteAction::make()->label('Sil'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->headerActions([
                Tables\Actions\Action::make('seedDefaults')
                    ->label('Varsayılan Önerileri Yükle')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalHeading('Varsayılan Önerileri Yükle')
                    ->modalDescription('Yapılandırma dosyasındaki 50 varsayılan öneri yüklenecektir. Mevcut önerilerin üzerine yazılmaz.')
                    ->action(function () {
                        if (LinkSuggestion::count() > 0) {
                            Notification::make()
                                ->title('Tabloda zaten veri mevcut. Yeniden yüklemek için önce tüm önerileri temizleyin.')
                                ->warning()
                                ->send();
                            return;
                        }

                        $suggestions = config('link_suggestions', []);
                        foreach ($suggestions as $index => $item) {
                            LinkSuggestion::create([
                                'icon'       => $item['icon'],
                                'color'      => $item['color'],
                                'title'      => $item['title'],
                                'text'       => $item['text'],
                                'is_active'  => true,
                                'sort_order' => $index,
                            ]);
                        }

                        Notification::make()
                            ->title(count($suggestions) . ' varsayılan öneri başarıyla yüklendi.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListLinkSuggestions::route('/'),
            'create' => Pages\CreateLinkSuggestion::route('/create'),
            'edit'   => Pages\EditLinkSuggestion::route('/{record}/edit'),
        ];
    }
}
