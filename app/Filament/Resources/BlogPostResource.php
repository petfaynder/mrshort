<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BlogPostResource\Pages;
use App\Models\BlogPost;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSitemapService;
use App\Services\Seo\SeoTopicClusterService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'İçerik & SEO';
    protected static ?string $navigationLabel = 'Blog Yazıları';
    protected static ?string $modelLabel = 'Blog Yazısı';
    protected static ?string $pluralModelLabel = 'Blog Yazıları';
    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function bustSeoCaches(): void
    {
        SeoSitemapService::forgetCaches();
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug', 'excerpt', 'focus_keyword'];
    }

    public static function form(Form $form): Form
    {
        $localeOptions = collect(app(SeoLocaleService::class)->allLocaleMeta())
            ->mapWithKeys(fn (array $meta, string $code) => [$code => "{$meta['native']} ({$code})"])
            ->all();

        $clusterOptions = collect(SeoTopicClusterService::CLUSTERS)
            ->mapWithKeys(fn (array $meta, string $key) => [$key => $meta['label']])
            ->all();

        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Yazı İçeriği')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->label('Başlık')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (string $operation, $state, Forms\Set $set): void {
                                        if ($operation === 'create') {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                Forms\Components\TextInput::make('slug')
                                    ->label('Kısa Ad (URL Slug)')
                                    ->required()
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true),
                                Forms\Components\Textarea::make('excerpt')
                                    ->label('Özet')
                                    ->rows(3)
                                    ->maxLength(500)
                                    ->helperText('Liste sayfalarında gösterilecek kısa özet')
                                    ->columnSpanFull(),
                                Forms\Components\RichEditor::make('content')
                                    ->label('İçerik')
                                    ->required()
                                    ->columnSpanFull()
                                    ->fileAttachmentsDisk('public')
                                    ->fileAttachmentsDirectory('blog-attachments'),
                            ])->columns(2),

                        Forms\Components\Section::make('SEO, Konu Kümesi & Çok Dilli Yapı')
                            ->schema([
                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\Select::make('locale')
                                        ->label('İçerik Dili')
                                        ->options($localeOptions)
                                        ->default('en')
                                        ->required(),
                                    Forms\Components\TextInput::make('translation_group_id')
                                        ->label('Çeviri Grup Kimliği')
                                        ->maxLength(64)
                                        ->helperText('Aynı yazının farklı dildeki sürümlerini hreflang ile bağlamak için ortak grup kodu'),
                                    Forms\Components\TextInput::make('focus_keyword')
                                        ->label('Odak Anahtar Kelime')
                                        ->maxLength(180),
                                    Forms\Components\TextInput::make('topic_key')
                                        ->label('Konu Anahtarı (Topic Key)')
                                        ->maxLength(180)
                                        ->helperText('Otonom blog mükerrer konu kilidi için benzersiz konu anahtarı'),
                                    Forms\Components\Select::make('cluster_key')
                                        ->label('Konu Kümesi (Topic Cluster)')
                                        ->options($clusterOptions)
                                        ->searchable(),
                                    Forms\Components\Select::make('parent_post_id')
                                        ->label('Ana Yazı / Pillar Referansı')
                                        ->relationship('parentPost', 'title')
                                        ->searchable()
                                        ->preload(),
                                ]),
                                Forms\Components\Toggle::make('is_pillar')
                                    ->label('Ana Rehber (Pillar İçerik)')
                                    ->helperText('Bu yazı seçili konu kümesinin ana otorite rehberidir.'),
                                Forms\Components\KeyValue::make('meta_tags')
                                    ->label('Meta Etiketleri')
                                    ->keyLabel('Meta Adı')
                                    ->valueLabel('İçerik')
                                    ->addActionLabel('Meta Etiketi Ekle')
                                    ->reorderable(),
                            ])->collapsible(),

                        Forms\Components\Section::make('SSS (FAQPage JSON-LD)')
                            ->description('Buraya eklenen soru-cevaplar sayfa kaynağında FAQPage JSON-LD şeması olarak yayınlanır.')
                            ->schema([
                                Forms\Components\Repeater::make('faq_json')
                                    ->label('Sıkça Sorulan Sorular')
                                    ->schema([
                                        Forms\Components\TextInput::make('question')
                                            ->label('Soru')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Textarea::make('answer')
                                            ->label('Cevap')
                                            ->rows(2)
                                            ->required()
                                            ->maxLength(1000),
                                    ])
                                    ->addActionLabel('Yeni Soru Ekle')
                                    ->collapsible()
                                    ->defaultItems(0),
                            ])->collapsible(),
                    ])->columnSpan(2),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Yayın Durumu')
                            ->schema([
                                Forms\Components\Toggle::make('is_published')
                                    ->label('Yayında')
                                    ->live()
                                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set): void {
                                        if ($state && blank($get('published_at'))) {
                                            $set('published_at', now());
                                        }
                                    }),
                                Forms\Components\DateTimePicker::make('published_at')
                                    ->label('Yayın Tarihi')
                                    ->default(fn () => now())
                                    ->visible(fn (Forms\Get $get) => (bool) $get('is_published')),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label('Öne Çıkan'),
                            ]),
                        Forms\Components\Section::make('Kategori & Yazar')
                            ->schema([
                                Forms\Components\Select::make('category_id')
                                    ->label('Kategori')
                                    ->relationship('category', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')
                                            ->label('Kategori Adı')
                                            ->required()
                                            ->live(onBlur: true)
                                            ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                                        Forms\Components\TextInput::make('slug')
                                            ->label('Kısa Ad (Slug)')
                                            ->required(),
                                    ]),
                                Forms\Components\Select::make('author_id')
                                    ->label('Yazar')
                                    ->relationship('author', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => auth()->id()),
                            ]),
                        Forms\Components\Section::make('Öne Çıkan Görsel')
                            ->schema([
                                Forms\Components\FileUpload::make('featured_image')
                                    ->label('Kapak Görseli')
                                    ->image()
                                    ->directory('blog-posts')
                                    ->imageResizeMode('cover')
                                    ->imageCropAspectRatio('16:9'),
                            ]),
                    ])->columnSpan(1),
            ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('featured_image')
                    ->label('Görsel')
                    ->state(fn (BlogPost $record): ?string => $record->featured_image_url),
                Tables\Columns\TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable()
                    ->sortable()
                    ->limit(45),
                Tables\Columns\TextColumn::make('locale')
                    ->label('Dil')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper($state ?: 'en'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('cluster_key')
                    ->label('Küme')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => $state ? (SeoTopicClusterService::CLUSTERS[$state]['label'] ?? $state) : '-')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('is_pillar')
                    ->label('Pillar')
                    ->boolean()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('Yazar')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_published')
                    ->label('Yayında')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_featured')
                    ->label('Öne Çıkan')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('views')
                    ->label('Görüntülenme')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Yayın Tarihi')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('locale')
                    ->label('Dil')
                    ->options(collect(app(SeoLocaleService::class)->allLocaleMeta())
                        ->mapWithKeys(fn (array $meta, string $code) => [$code => "{$meta['native']} ({$code})"])
                        ->all()),
                Tables\Filters\SelectFilter::make('cluster_key')
                    ->label('Konu Kümesi')
                    ->options(collect(SeoTopicClusterService::CLUSTERS)
                        ->mapWithKeys(fn (array $meta, string $key) => [$key => $meta['label']])
                        ->all()),
                Tables\Filters\TernaryFilter::make('is_pillar')
                    ->label('Ana Rehber (Pillar)'),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Yayın Durumu'),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('Öne Çıkan'),
                Tables\Filters\SelectFilter::make('category_id')
                    ->relationship('category', 'name')
                    ->label('Kategori'),
            ])
            ->actions([
                Tables\Actions\Action::make('view_on_site')
                    ->label('Sitede Gör')
                    ->icon('heroicon-o-eye')
                    ->url(fn (BlogPost $record) => $record->url)
                    ->openUrlInNewTab()
                    ->visible(fn (BlogPost $record) => (bool) $record->is_published),
                Tables\Actions\EditAction::make()->label('Düzenle'),
                Tables\Actions\DeleteAction::make()
                    ->label('Sil')
                    ->after(fn () => self::bustSeoCaches()),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label('Seçilenleri Sil')
                        ->after(fn () => self::bustSeoCaches()),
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
            'index' => Pages\ListBlogPosts::route('/'),
            'create' => Pages\CreateBlogPost::route('/create'),
            'edit' => Pages\EditBlogPost::route('/{record}/edit'),
        ];
    }
}
