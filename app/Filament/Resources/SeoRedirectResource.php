<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SeoRedirectResource\Pages;
use App\Models\SeoRedirect;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SeoRedirectResource extends Resource
{
    protected static ?string $model = SeoRedirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';

    protected static ?string $navigationGroup = 'İçerik & SEO';

    protected static ?string $navigationLabel = '301 Yönlendirmeler';

    protected static ?string $modelLabel = 'SEO Yönlendirme';

    protected static ?string $pluralModelLabel = '301 Yönlendirmeler';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Yönlendirme Kuralı')
                    ->schema([
                        Forms\Components\TextInput::make('from_path')
                            ->label('Kaynak Yol (Path)')
                            ->placeholder('/eski-sayfa')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->helperText('Başında / olacak şekilde yazın (örn. /old-blog-post).'),
                        Forms\Components\TextInput::make('to_url')
                            ->label('Hedef URL veya Yol')
                            ->placeholder('/blog/yeni-yazi')
                            ->required()
                            ->maxLength(500),
                        Forms\Components\Select::make('status_code')
                            ->label('HTTP Durum Kodu')
                            ->options([
                                301 => '301 — Kalıcı Yönlendirme (SEO için önerilen)',
                                302 => '302 — Geçici Yönlendirme',
                                307 => '307 — Geçici (Method Korunur)',
                            ])
                            ->default(301)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Forms\Components\TextInput::make('notes')
                            ->label('Not')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('from_path')
                    ->label('Kaynak')
                    ->searchable()
                    ->copyable()
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('to_url')
                    ->label('Hedef')
                    ->searchable()
                    ->limit(50)
                    ->fontFamily('mono'),
                Tables\Columns\TextColumn::make('status_code')
                    ->label('Kod')
                    ->badge()
                    ->color(fn (int $state): string => $state === 301 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('hits')
                    ->label('Hit')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_hit_at')
                    ->label('Son Kullanım')
                    ->since()
                    ->placeholder('-'),
            ])
            ->defaultSort('hits', 'desc')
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSeoRedirects::route('/'),
            'create' => Pages\CreateSeoRedirect::route('/create'),
            'edit' => Pages\EditSeoRedirect::route('/{record}/edit'),
        ];
    }
}
