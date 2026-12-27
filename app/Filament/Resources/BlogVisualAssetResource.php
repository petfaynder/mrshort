<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlogVisualAssetResource\Pages;
use App\Models\BlogVisualAsset;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class BlogVisualAssetResource extends Resource
{
    protected static ?string $model = BlogVisualAsset::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'İçerik & SEO';

    protected static ?string $navigationLabel = 'Blog Site Görselleri';

    protected static ?string $modelLabel = 'Site / Panel Görseli';

    protected static ?string $pluralModelLabel = 'Blog Site Görselleri';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Görsel Bilgileri')
                    ->description('Buraya eklediğiniz gerçek site veya kullanıcı paneli PNG ekran görüntüleri, tam otomatik blog motoru tarafından ilgili yazılara otomatik yerleştirilir.')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(180)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, Forms\Set $set, ?BlogVisualAsset $record) => !$record ? $set('key', Str::slug($state)) : null),

                        Forms\Components\TextInput::make('key')
                            ->label('Benzersiz Anahtar')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(100),

                        Forms\Components\Select::make('category')
                            ->label('Ekran Kategorisi')
                            ->options([
                                'homepage' => 'Anasayfa / Kısaltıcı',
                                'dashboard' => 'Kullanıcı Paneli (Dashboard)',
                                'payouts' => 'CPM & Ödeme Oranları',
                                'calculator' => 'CPM Hesaplayıcı',
                                'tools' => 'Yayıncı Araçları (API / WP / Mass)',
                                'gamification' => 'VIP, Telegram Bonus & Oyunlaştırma',
                                'analytics' => 'Raporlar & Grafikler',
                                'general' => 'Genel',
                            ])
                            ->default('dashboard')
                            ->required(),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Otonom Blogda Kullan')
                            ->default(true),

                        Forms\Components\FileUpload::make('image_path')
                            ->label('Ekran Görüntüsü Yükle (PNG / WebP / JPG)')
                            ->image()
                            ->disk('public')
                            ->directory('blog-visuals')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn ($state, string $operation): bool => $operation === 'create' || filled($state))
                            ->helperText('Gerçek kullanıcı panelinizden veya sitenizden aldığınız PNG/WebP ekran görüntüsünü yükleyebilirsiniz.')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('alt_text')
                            ->label('SEO Alt Metni (Alt Text)')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('caption')
                            ->label('Görsel Alt Yazısı (Figcaption)')
                            ->maxLength(300)
                            ->columnSpanFull(),

                        Forms\Components\TagsInput::make('tags')
                            ->label('Eşleşme Etiketleri')
                            ->placeholder('dashboard, earnings, telegram, cpm...')
                            ->helperText('AI blog başlığı bu etiketlerle eşleştiğinde bu görseli öncelikli seçer.')
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('resolved_url')
                    ->label('Önizleme')
                    ->state(fn (BlogVisualAsset $record): string => $record->resolved_url),
                Tables\Columns\TextColumn::make('title')
                    ->label('Görsel')
                    ->searchable()
                    ->description(fn (BlogVisualAsset $record): string => $record->key),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'homepage' => 'Ana Sayfa',
                        'dashboard' => 'Kullanıcı Paneli',
                        'payouts', 'payout_rates' => 'Ödeme Oranları',
                        'tools' => 'Araçlar',
                        'gamification' => 'VIP & Oyunlaştırma',
                        'calculator', 'cpm_calculator' => 'CPM Hesaplayıcı',
                        'analytics' => 'Raporlar & Grafikler',
                        'general' => 'Genel',
                        default => (string) ($state ?: 'Genel'),
                    })
                    ->color('primary'),
                Tables\Columns\TextColumn::make('usage_count')
                    ->label('Kullanım')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('usage_count', 'desc')
            ->actions([
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\DeleteAction::make()->label('Sil'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Seçilenleri Sil'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlogVisualAssets::route('/'),
            'create' => Pages\CreateBlogVisualAsset::route('/create'),
            'edit' => Pages\EditBlogVisualAsset::route('/{record}/edit'),
        ];
    }
}
