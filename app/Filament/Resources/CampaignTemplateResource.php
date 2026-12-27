<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CampaignTemplateResource\Pages;
use App\Models\CampaignTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Section;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\BadgeColumn;
use App\Enums\StepType;
use App\Enums\AdType;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\CheckboxList;
use App\Models\Country;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\Model; // Import Model for default closure

use Illuminate\Support\Str;

class CampaignTemplateResource extends Resource
{
    protected static ?string $model = CampaignTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Finans & Reklam';

    protected static ?string $navigationLabel = 'Reklam Şablonları';

    protected static ?string $modelLabel = 'Reklam Şablonu';

    protected static ?string $pluralModelLabel = 'Reklam Şablonları';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Şablon Bilgileri')
                    ->schema([
                        TextInput::make('name')
                            ->label('Şablon Adı')
                            ->required()
                            ->maxLength(255)
                            ->helperText('Reklam şablonunuz için açıklayıcı bir isim girin.'),

                        TextInput::make('slug')
                            ->label('Şablon Kısa Adı')
                            ->unique(ignoreRecord: true)
                            ->required()
                            ->helperText('URL ve kodlarda kullanılacak benzersiz tanımlayıcı'),

                        Select::make('category')
                            ->label('Şablon Kategorisi')
                            ->options([
                                'quick_start' => 'Hızlı Başlat',
                                'brand_awareness' => 'Marka Bilinirliği',
                                'lead_generation' => 'Potansiyel Müşteri Kazanımı',
                                'traffic_drive' => 'Trafik Artırma',
                                'custom' => 'Özel Şablon',
                            ])
                            ->required()
                            ->live()
                            ->helperText('Şablonun hangi kategoriye ait olduğunu seçin.'),

                        Textarea::make('description')
                            ->label('Şablon Açıklaması')
                            ->rows(3)
                            ->maxLength(1000)
                            ->helperText('Şablonun ne işe yaradığını açıklayan kısa bir metin.'),

                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true)
                            ->helperText('Şablonun kullanıcılar ve kampanyalar tarafından kullanılabilir olup olmadığını belirler.'),

                        TextInput::make('sort_order')
                            ->label('Sıralama Düzeni')
                            ->numeric()
                            ->default(0)
                            ->helperText('Şablonların listelenme sırasını belirler (küçük sayılar önce gösterilir).'),
                    ])
                    ->columns(2),

                Section::make('🌍 Hedef Kitle')
                    ->schema([
                        Select::make('targeting_countries')
                            ->label('🎯 Hedef Ülkeler')
                            ->multiple()
                            ->searchable()
                            ->options(function () {
                                try {
                                    $countries = Country::query()
                                        ->whereNotNull('name')
                                        ->where('name', '!=', '')
                                        ->orderBy('name')
                                        ->pluck('name', 'iso_code')
                                        ->toArray();
                                    
                                    return ['ALL' => 'Tüm Ülkeler'] + $countries;
                                } catch (\Exception $e) {
                                    \Log::error('Country loading error: ' . $e->getMessage());
                                    return ['ALL' => 'Tüm Ülkeler'];
                                }
                            })
                            ->getSearchResultsUsing(function (string $search): array {
                                try {
                                    $countries = Country::query()
                                        ->whereNotNull('name')
                                        ->where('name', 'like', "%{$search}%")
                                        ->orderBy('name')
                                        ->limit(50)
                                        ->pluck('name', 'iso_code')
                                        ->toArray();
                                    
                                    if (str_contains(strtolower('Tüm Ülkeler'), strtolower($search)) || str_contains(strtolower('all'), strtolower($search))) {
                                        return ['ALL' => 'Tüm Ülkeler'] + $countries;
                                    }
                                    
                                    return $countries;
                                } catch (\Exception $e) {
                                    return [];
                                }
                            })
                            ->getOptionLabelUsing(function ($value): ?string {
                                if ($value === 'ALL') {
                                    return 'Tüm Ülkeler';
                                }
                                return Country::where('iso_code', $value)->value('name');
                            })
                            ->preload()
                            ->helperText('Hangi ülkelerdeki kullanıcıları hedefleyeceğinizi seçin. "Tüm Ülkeler" seçeneği ile global hedefleme yapabilirsiniz.'),

                        CheckboxList::make('targeting_devices')
                            ->label('📱 Hedef Cihazlar')
                            ->options([
                                'Desktop' => '💻 Masaüstü',
                                'Mobile' => '📱 Mobil',
                                'Tablet' => '📟 Tablet',
                            ])
                            ->columns(3)
                            ->helperText('Reklamlarınızın hangi cihaz türlerinde gösterileceğini seçin.'),

                        CheckboxList::make('targeting_os')
                            ->label('⚙️ Hedef İşletim Sistemleri')
                            ->options([
                                'iOS' => '🍎 iOS',
                                'Android' => '🤖 Android',
                                'Windows' => '🪟 Windows',
                                'macOS' => '💻 macOS',
                                'Linux' => '🐧 Linux',
                                'Other' => 'Diğer',
                            ])
                            ->columns(3)
                            ->helperText('Reklamlarınızın hangi işletim sistemlerinde gösterileceğini seçin.'),

                        CheckboxList::make('targeting_ages')
                            ->label('👥 Hedef Yaş Grupları')
                            ->options([
                                '18-24' => '18-24 yaş',
                                '25-34' => '25-34 yaş',
                                '35-44' => '35-44 yaş',
                                '45-54' => '45-54 yaş',
                                '55+' => '55+ yaş',
                            ])
                            ->columns(3)
                            ->helperText('Reklamlarınızın hangi yaş gruplarına gösterileceğini seçin.'),
                    ])
                    ->columns(2),

                Section::make('⏰ Zamanlama ve Limitler')
                    ->schema([
                        DatePicker::make('start_date')
                            ->label('Başlangıç Tarihi')
                            ->nullable()
                            ->helperText('Şablonu kullanan kampanyaların ne zaman başlayacağını belirleyin.'),
                        DatePicker::make('end_date')
                            ->label('Bitiş Tarihi')
                            ->nullable()
                            ->helperText('Şablonu kullanan kampanyaların ne zaman sona ereceğini belirleyin. Boş bırakılırsa bakiye bitene kadar devam eder.'),
                        TextInput::make('daily_click_limit')
                            ->label('Günlük Tıklama Limiti')
                            ->numeric()
                            ->nullable()
                            ->helperText('Şablonu kullanan kampanyaların bir günde alabileceği maksimum tıklama sayısını belirleyin.'),
                        Forms\Components\Group::make()
                            ->schema([
                                TextInput::make('frequency_cap')
                                    ->label('Sıklık Sınırı')
                                    ->numeric()
                                    ->nullable()
                                    ->helperText('Bir kullanıcının reklamı ne sıklıkla görebileceğini sınırlayın.'),
                                Select::make('frequency_cap_unit')
                                    ->label('Birim')
                                    ->options([
                                        'hour' => 'Saat',
                                        'day' => 'Gün',
                                        'week' => 'Hafta',
                                        'month' => 'Ay',
                                    ])
                                    ->nullable()
                                    ->helperText('Sıklık sınırı için zaman birimini seçin.'),
                            ])
                            ->columns(2),
                        
                        // Campaign Schedule (Görseldeki gibi)
                        Forms\Components\Fieldset::make('Kampanya Takvimi')
                            ->schema([
                                Forms\Components\Placeholder::make('schedule_info')
                                    ->content('Reklamlarınızın haftanın hangi günleri ve günün hangi saatlerinde gösterileceğini seçin. UTC+3 zaman dilimine göre gösterilir.'),
                                Repeater::make('campaign_schedule')
                                    ->label('')
                                    ->schema([
                                        Hidden::make('day_of_week'),
                                        CheckboxList::make('hours')
                                            ->label(fn (Get $get): string => match ($get('day_of_week')) {
                                                'Mon' => 'Pazartesi',
                                                'Tue' => 'Salı',
                                                'Wed' => 'Çarşamba',
                                                'Thu' => 'Perşembe',
                                                'Fri' => 'Cuma',
                                                'Sat' => 'Cumartesi',
                                                'Sun' => 'Pazar',
                                                default => 'Gün Seçimi',
                                            })
                                            ->options(fn () => collect(range(0, 23))->mapWithKeys(fn ($hour) => [sprintf('%02d', $hour) => sprintf('%02d', $hour)]))
                                            ->columns(8)
                                            ->gridDirection('row'),
                                    ])
                                    ->default(function (): array {
                                        $allHours = collect(range(0, 23))->map(fn ($hour) => sprintf('%02d', $hour))->toArray();
                                        return collect(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
                                            ->map(fn (string $day) => ['day_of_week' => $day, 'hours' => $allHours])
                                            ->toArray();
                                    })
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->itemLabel(fn (array $state): ?string => match ($state['day_of_week'] ?? null) {
                                        'Mon' => 'Pazartesi',
                                        'Tue' => 'Salı',
                                        'Wed' => 'Çarşamba',
                                        'Thu' => 'Perşembe',
                                        'Fri' => 'Cuma',
                                        'Sat' => 'Cumartesi',
                                        'Sun' => 'Pazar',
                                        default => 'Gün',
                                    }),
                            ])
                            ->columns(1),
                    ])
                    ->columns(2),

                Section::make('Reklam Adımları ve İçerikleri')
                    ->schema([
                        Repeater::make('campaignTemplateSteps')
                            ->relationship('campaignTemplateSteps')
                            ->label('Adımlar')
                            ->schema([
                                TextInput::make('step_number')
                                    ->label('Adım Sırası')
                                    ->numeric()
                                    ->required()
                                    ->default(1)
                                    ->live()
                                    ->dehydrated()
                                    ->disabled(),
                                
                                Select::make('step_type')
                                    ->label('Adım Türü')
                                    ->options(StepType::class)
                                    ->required()
                                    ->live()
                                    ->helperText('Reklam adımının türünü seçin (örn: Geçiş Reklamı, Banner Sayfası).'),

                                TextInput::make('wait_time')
                                    ->label('Bekleme Süresi (Saniye)')
                                    ->numeric()
                                    ->default(5)
                                    ->suffix('saniye')
                                    ->helperText('Reklam gösterilmeden önce beklenecek süreyi belirleyin.'),

                                Toggle::make('show_popup')
                                    ->label('Bu Adımda Pop-up Gösterilsin mi?')
                                    ->default(false)
                                    ->helperText('Bu adımda ek bir pop-up reklam gösterilip gösterilmeyeceğini belirler.'),

                                Toggle::make('show_linked_popup')
                                    ->label('Bağlı Pop-up Kampanyası Gösterilsin mi?')
                                    ->default(false)
                                    ->helperText('Bu adımda mevcut bir pop-up reklam kampanyasının rastgele seçilip gösterilip gösterilmeyeceğini belirler.'),

                                // popup_ad_campaign_id alanı kaldırıldı, çünkü seçim LinkController'da rastgele yapılacak.

                                Repeater::make('campaignTemplateAds')
                                    ->relationship('campaignTemplateAds')
                                    ->label('Reklam İçerikleri')
                                    ->schema([
                                        Select::make('ad_type')
                                            ->label('Reklam Türü')
                                            ->options([
                                                AdType::Banner->value => AdType::Banner->getLabel(),
                                                AdType::Popup->value => AdType::Popup->getLabel(),
                                                AdType::Html->value => AdType::Html->getLabel(),
                                                AdType::ThirdParty->value => AdType::ThirdParty->getLabel(),
                                            ])
                                            ->required()
                                            ->live()
                                            ->afterStateUpdated(function (Set $set) {
                                                $set('ad_data', []); // Reklam türü değiştiğinde ad_data'yı sıfırla
                                            })
                                            ->helperText('Bu adımda gösterilecek reklamın türünü seçin. Seçiminize göre aşağıdaki "Reklam Detayları" alanı değişecektir.'),

                                        Fieldset::make('Reklam Detayları')
                                            ->schema(fn (Get $get): array => match ($get('ad_type')) {
                                                AdType::Banner->value => [
                                                    Select::make('ad_data.size')
                                                        ->label('Banner Boyutu')
                                                        ->options([
                                                            '728x90' => '728×90 (Leaderboard)',
                                                            '300x250' => '300×250 (Medium Rectangle)',
                                                            '320x50' => '320×50 (Mobile Banner)',
                                                            '160x600' => '160×600 (Wide Skyscraper)',
                                                        ])
                                                        ->required()
                                                        ->helperText('Banner reklamının boyutunu seçin.'),
                                                    Forms\Components\FileUpload::make('ad_data.image')
                                                        ->label('Banner Görseli')
                                                        ->image()
                                                        ->directory('campaign-banners')
                                                        ->maxSize(2048) // 2MB
                                                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/gif', 'image/svg+xml', 'image/webp'])
                                                        ->nullable()
                                                        ->helperText('Banner görselini yükleyin. Desteklenen formatlar: JPG, PNG, GIF, SVG, WEBP (Max: 2MB).'),
                                                    TextInput::make('ad_data.url')
                                                        ->label('Hedef URL')
                                                        ->url()
                                                        ->nullable()
                                                        ->required(fn (Get $get): bool => !filled($get('ad_data.custom_js')) && !filled($get('ad_data.image')))
                                                        ->helperText('Banner tıklandığında gidilecek URL.'),
                                                    Textarea::make('ad_data.custom_js')
                                                        ->label('Özel JavaScript Kodu')
                                                        ->rows(6)
                                                        ->nullable()
                                                        ->extraAttributes(['class' => 'font-mono text-sm'])
                                                        ->required(fn (Get $get): bool => !filled($get('ad_data.url')) && !filled($get('ad_data.image')))
                                                        ->helperText('Banner için özel JavaScript kodu ekleyebilirsiniz. URL veya görsel yerine bu kod çalıştırılır.'),
                                                ],
                                                AdType::Popup->value => [
                                                    TextInput::make('ad_data.url')
                                                        ->label('Pop-under URL')
                                                        ->url()
                                                        ->nullable()
                                                        ->required(fn (Get $get): bool => !filled($get('ad_data.js_code')))
                                                        ->helperText('Kullanıcı sayfaya tıkladığında arka planda açılacak URL.'),
                                                    Textarea::make('ad_data.js_code')
                                                        ->label('Özel Pop-up / Pop-under JS Kodu (Opsiyonel)')
                                                        ->rows(4)
                                                        ->nullable()
                                                        ->extraAttributes(['class' => 'font-mono text-sm'])
                                                        ->helperText('URL yerine doğrudan pop-under JS ağ kodu çalıştırmak isterseniz buraya ekleyebilirsiniz.'),
                                                ],
                                                AdType::Html->value => [
                                                    Select::make('ad_data.size')
                                                        ->label('Reklam Alanı Boyutu (Opsiyonel)')
                                                        ->options([
                                                            '728x90' => '728×90 (Leaderboard)',
                                                            '300x250' => '300×250 (Medium Rectangle)',
                                                            '160x600' => '160×600 (Wide Skyscraper)',
                                                        ])
                                                        ->nullable()
                                                        ->placeholder('Esnek / Varsayılan Boyut')
                                                        ->helperText('HTML reklam kutusunun yerleşeceği boyutu seçebilirsiniz.'),
                                                    Textarea::make('ad_data.content')
                                                        ->label('HTML Kodu')
                                                        ->rows(6)
                                                        ->required()
                                                        ->columnSpanFull()
                                                        ->extraAttributes(['class' => 'font-mono text-sm'])
                                                        ->helperText('Gösterilecek özel HTML reklam kodunu girin.'),
                                                ],
                                                AdType::ThirdParty->value => [
                                                    Select::make('ad_data.size')
                                                        ->label('Reklam Alanı Boyutu (Opsiyonel)')
                                                        ->options([
                                                            '728x90' => '728×90 (Leaderboard)',
                                                            '300x250' => '300×250 (Medium Rectangle)',
                                                            '160x600' => '160×600 (Wide Skyscraper)',
                                                        ])
                                                        ->nullable()
                                                        ->placeholder('Esnek / Varsayılan Boyut')
                                                        ->helperText('Üçüncü parti reklam etiketinin yerleşeceği slot boyutunu seçin.'),
                                                    Textarea::make('ad_data.code')
                                                        ->label('Üçüncü Parti Reklam Kodu (HTML/JS)')
                                                        ->rows(6)
                                                        ->required()
                                                        ->columnSpanFull()
                                                        ->extraAttributes(['class' => 'font-mono text-sm'])
                                                        ->helperText('Google Ads, Adsterra, PropellerAds gibi üçüncü parti reklam kodlarını buraya yapıştırın.'),
                                                ],
                                                default => [
                                                    Placeholder::make('no_ad_type_selected')
                                                        ->content(new HtmlString('<p class="text-sm text-gray-500">Lütfen bir reklam türü seçin.</p>')),
                                                ],
                                            })
                                            ->columns(2)
                                            ->visible(fn (Get $get) => filled($get('ad_type'))),
                                    ])
                                    ->columns(1)
                                    ->defaultItems(1)
                                    ->minItems(1)
                                    ->collapsible()
                                    ->itemLabel(function (array $state): ?string {
                                        $adType = $state['ad_type'] ?? null;
                                        if (!filled($adType)) {
                                            return 'Yeni Reklam İçeriği';
                                        }
                                        $enum = $adType instanceof AdType ? $adType : AdType::tryFrom((string) $adType);
                                        $label = $enum?->getLabel() ?? (string) $adType;
                                        $size = $state['ad_data']['size'] ?? null;
                                        $url = $state['ad_data']['url'] ?? null;
                                        $details = array_filter([
                                            filled($size) ? $size : null,
                                            filled($url) ? Str::limit((string) $url, 32) : null,
                                        ]);
                                        return $details ? "{$label} (" . implode(' • ', $details) . ')' : $label;
                                    }),
                            ])
                            ->columns(1)
                            ->defaultItems(1)
                            ->minItems(1)
                            ->collapsible()
                            ->itemLabel(function (array $state): ?string {
                                $num = $state['step_number'] ?? '?';
                                $typeLabel = null;
                                if (!empty($state['step_type'])) {
                                    $stepEnum = $state['step_type'] instanceof StepType
                                        ? $state['step_type']
                                        : StepType::tryFrom((string) $state['step_type']);
                                    $typeLabel = $stepEnum && method_exists($stepEnum, 'getLabel')
                                        ? $stepEnum->getLabel()
                                        : (string) ($stepEnum?->value ?? $state['step_type']);
                                }
                                $wait = isset($state['wait_time']) && $state['wait_time'] !== '' ? " • {$state['wait_time']} sn" : '';
                                return "Adım {$num}" . ($typeLabel ? " — {$typeLabel}" : '') . $wait;
                            })
                            ->orderColumn('step_number'),
                    ]),

                Section::make('📊 Trafik Bilgileri')
                    ->schema([
                        TextInput::make('estimated_traffic')
                            ->label('Tahmini Trafik')
                            ->numeric()
                            ->disabled()
                            ->default(0)
                            ->helperText('Seçilen hedeflemeye göre kampanyanızın alabileceği tahmini toplam trafik.'),
                        TextInput::make('available_traffic')
                            ->label('Mevcut Trafik')
                            ->numeric()
                            ->disabled()
                            ->default(0)
                            ->helperText('Seçilen hedefleme kriterlerine uygun mevcut toplam trafik.'),
                    ])
                    ->columns(2),

                Section::make('Bütçe ve Performans')
                    ->schema([
                        TextInput::make('default_budget')
                            ->label('Varsayılan Günlük Bütçe')
                            ->numeric()
                            ->prefix('$')
                            ->default(100.00)
                            ->minValue(0)
                            ->maxValue(99999999.99)
                            ->helperText('Şablonu kullanan kampanyalar için varsayılan günlük bütçe (max: $99,999,999.99).'),

                        TextInput::make('estimated_ctr')
                            ->label('Tahmini Tıklama Oranı (CTR)')
                            ->numeric()
                            ->suffix('%')
                            ->default(2.0)
                            ->helperText('Şablonu kullanan kampanyalar için tahmini tıklama oranı.'),

                        TextInput::make('estimated_cpc')
                            ->label('Tahmini Tıklama Başına Maliyet (CPC)')
                            ->numeric()
                            ->prefix('$')
                            ->default(1.00)
                            ->helperText('Şablonu kullanan kampanyalar için tahmini tıklama başına maliyet.'),

                        TextInput::make('estimated_reach')
                            ->label('Tahmini Erişim')
                            ->numeric()
                            ->default(100000)
                            ->helperText('Şablonu kullanan kampanyalar için tahmini erişim sayısı.'),

                        TextInput::make('estimated_conversions')
                            ->label('Tahmini Dönüşümler')
                            ->numeric()
                            ->default(2000)
                            ->helperText('Şablonu kullanan kampanyalar için tahmini dönüşüm sayısı.'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Şablon Adı')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string =>
                        match($state) {
                            'quick_start' => 'Hızlı Başlat',
                            'brand_awareness' => 'Marka Bilinirliği',
                            'lead_generation' => 'Potansiyel Müşteri',
                            'traffic_drive' => 'Trafik Artırma',
                            'custom' => 'Özel',
                            default => $state
                        }
                    )
                    ->color(fn (string $state): string =>
                        match($state) {
                            'quick_start' => 'success',
                            'brand_awareness' => 'info',
                            'lead_generation' => 'warning',
                            'traffic_drive' => 'danger',
                            'custom' => 'gray',
                            default => 'gray'
                        }
                    ),

                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),

                TextColumn::make('campaignTemplateSteps.count')
                    ->label('Adım Sayısı')
                    ->counts('campaignTemplateSteps')
                    ->badge()
                    ->color('success'),

                TextColumn::make('default_budget')
                    ->label('Varsayılan Bütçe')
                    ->money('USD')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Oluşturulma Tarihi')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options([
                        'quick_start' => 'Hızlı Başlat',
                        'brand_awareness' => 'Marka Bilinirliği',
                        'lead_generation' => 'Potansiyel Müşteri Kazanımı',
                        'traffic_drive' => 'Trafik Artırma',
                        'custom' => 'Özel Şablon',
                    ]),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktif Şablonlar'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ReplicateAction::make()
                    ->label('Şablonu Kopyala')
                    ->excludeAttributes(['slug', 'campaign_template_steps_count'])
                    ->beforeReplicaSaved(function (CampaignTemplate $replica): void {
                        $replica->name = $replica->name . ' (Kopya)';
                        $replica->slug = Str::slug($replica->name) . '-' . Str::lower(Str::random(4));
                    })
                    ->after(function (CampaignTemplate $record, CampaignTemplate $replica): void {
                        $record->loadMissing('campaignTemplateSteps.campaignTemplateAds');
                        foreach ($record->campaignTemplateSteps as $step) {
                            $clonedStep = $replica->campaignTemplateSteps()->create([
                                'step_number' => $step->step_number,
                                'step_type' => $step->step_type,
                                'wait_time' => $step->wait_time,
                                'show_popup' => $step->show_popup,
                                'show_linked_popup' => $step->show_linked_popup,
                            ]);
                            foreach ($step->campaignTemplateAds as $ad) {
                                $clonedStep->campaignTemplateAds()->create([
                                    'ad_type' => $ad->ad_type,
                                    'ad_data' => $ad->ad_data,
                                ]);
                            }
                        }
                        cache()->forget('admin_nav_active_campaign_templates');
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order');
    }

    public static function getRelations(): array
    {
        return [
            // RelationManagers\CampaignTemplateStepsRelationManager::class, // Will create this later
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCampaignTemplates::route('/'),
            'create' => Pages\CreateCampaignTemplate::route('/create'),
            'edit' => Pages\EditCampaignTemplate::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return cache()->remember('admin_nav_active_campaign_templates', 120, function () {
            if (!\Schema::hasTable('campaign_templates')) {
                return null;
            }
            try {
                return (string) static::getModel()::where('is_active', true)->count();
            } catch (\Exception $e) {
                return null;
            }
        });
    }
}


