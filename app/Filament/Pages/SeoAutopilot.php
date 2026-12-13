<?php

namespace App\Filament\Pages;

use App\Jobs\GenerateAutonomousBlogPostJob;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\Seo404Log;
use App\Models\SeoAutopilotLog;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Services\Seo\IndexNowService;
use App\Services\Seo\SeoBlogAutopilotService;
use Filament\Actions\Action;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoAutopilot extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'İçerik & SEO';

    protected static ?string $navigationLabel = 'SEO & Otonom Blog';

    protected static ?string $title = 'SEO & Tam Otomatik Blog Kontrol Merkezi';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.seo-autopilot';

    public ?array $data = [];

    public function mount(SeoBlogAutopilotService $autopilot): void
    {
        $autopilot->ensureDefaultVisualAssets();

        $this->form->fill([
            'seo_autopilot_enabled' => (bool) setting('seo_autopilot_enabled', config('seo.autopilot.enabled', false)),
            'seo_autopilot_cadence' => (string) setting('seo_autopilot_cadence', config('seo.autopilot.cadence', 'every_2_days')),
            'seo_autopilot_language' => (string) setting('seo_autopilot_language', config('seo.autopilot.language', 'en')),
            'seo_autopilot_visual_ratio' => (int) setting('seo_autopilot_visual_ratio', config('seo.autopilot.visual_ratio', 75)),
            'seo_ai_provider' => (string) setting('seo_ai_provider', config('seo.ai.provider', 'litellm_openai')),
            'seo_ai_base_url' => (string) setting('seo_ai_base_url', config('seo.ai.base_url', 'https://api.openai.com/v1')),
            'seo_ai_api_key' => (string) setting('seo_ai_api_key', config('seo.ai.api_key', '')),
            'seo_ai_models' => (string) setting('seo_ai_models', config('seo.ai.models', 'claude-sonnet-5,document-generator,gemini-3.5-flash-lite,groq-qwen3.8-27b')),
            'seo_indexnow_key' => app(IndexNowService::class)->getKey(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Tam Otomatik Yayınlama (FULL_AUTO)')
                    ->description('Etkinleştirildiğinde zamanlayıcı belirlediğiniz periyotta yeni, özgün ve site/panel görselleriyle zenginleştirilmiş SEO blog yazılarını insan onayı olmadan doğrudan yayınlar ve IndexNow bildirimi gönderir.')
                    ->schema([
                        Toggle::make('seo_autopilot_enabled')
                            ->label('Tam Otomatik Blog Yayınını Etkinleştir (FULL_AUTO)')
                            ->helperText('Scheduler her gün 09:30\'da seçili sıklığa göre otomatik yeni yazı üretip canlıya alır.')
                            ->columnSpanFull(),

                        Grid::make(3)->schema([
                            Select::make('seo_autopilot_cadence')
                                ->label('Yayın Sıklığı')
                                ->options([
                                    'daily' => 'Her Gün (1 yazı / gün)',
                                    'every_2_days' => '2 Günde Bir (Önerilen)',
                                    'twice_weekly' => 'Haftada 2 Yazı',
                                    'weekly' => 'Haftada 1 Yazı',
                                ])
                                ->required(),

                            Select::make('seo_autopilot_language')
                                ->label('İçerik Dili')
                                ->options([
                                    'en' => 'İngilizce (Global Trafik)',
                                    'tr' => 'Türkçe',
                                ])
                                ->required(),

                            TextInput::make('seo_autopilot_visual_ratio')
                                ->label('Site/Panel Görseli Ekleme Oranı (%)')
                                ->numeric()
                                ->minValue(0)
                                ->maxValue(100)
                                ->suffix('%')
                                ->helperText('Yazıların yüzde kaçında site & kullanıcı paneli ekran görüntüsü yer alsın (örn. 75%).')
                                ->required(),
                        ]),
                    ]),

                Section::make('AI Sağlayıcı & Model Zinciri (LiteLLM / OpenAI / Gemini)')
                    ->description('Mevcut LiteLLM sunucunuzu (botas-litellm vb.), OpenAI uyumlu bir endpoint\'i veya doğrudan Google Gemini API anahtarınızı kullanabilirsiniz.')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('seo_ai_provider')
                                ->label('AI Sağlayıcı')
                                ->options([
                                    'litellm_openai' => 'LiteLLM / OpenAI Uyumlu API',
                                    'gemini' => 'Google Gemini REST API',
                                ])
                                ->live()
                                ->required(),

                            TextInput::make('seo_ai_base_url')
                                ->label('API Base URL (LiteLLM / OpenAI)')
                                ->placeholder('http://botas-litellm:4000/v1 veya https://api.openai.com/v1')
                                ->visible(fn ($get) => $get('seo_ai_provider') === 'litellm_openai'),

                            TextInput::make('seo_ai_api_key')
                                ->label('API Anahtarı')
                                ->password()
                                ->revealable()
                                ->placeholder('sk-... veya AIza...'),

                            TextInput::make('seo_ai_models')
                                ->label('Yedekli Model Zinciri (virgülle ayırın)')
                                ->placeholder('claude-sonnet-5,gemini-2.5-flash,gpt-4o-mini')
                                ->helperText('İlk model hata verirse sıradaki modele otomatik geçer.')
                                ->required(),
                        ]),
                    ]),

                Section::make('Teknik SEO & IndexNow')
                    ->schema([
                        TextInput::make('seo_indexnow_key')
                            ->label('IndexNow Doğrulama Anahtarı')
                            ->helperText('Otomatik üretilir; /indexnow-key.txt üzerinden arama motorlarına sunulur.')
                            ->maxLength(128),
                    ]),
            ])
            ->statePath('data');
    }

    public function saveSettings(): void
    {
        $state = $this->form->getState();

        foreach ($state as $key => $value) {
            SiteSetting::set($key, is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''), 'seo');
        }

        // Ensure blog is enabled when autopilot is enabled
        if (!empty($state['seo_autopilot_enabled'])) {
            SiteSetting::set('blog_enabled', '1', 'blog');
        }

        Cache::forget('seo_sitemap_xml_v1');
        Cache::forget('seo_llms_txt_v1');

        Notification::make()
            ->title('SEO & Otonom Blog ayarları kaydedildi')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_now')
                ->label('Şimdi Otomatik Yazı Üret & Yayınla')
                ->icon('heroicon-o-bolt')
                ->color('primary')
                ->form([
                    TextInput::make('custom_topic')
                        ->label('Özel Konu (Opsiyonel)')
                        ->placeholder('Boş bırakırsanız konu havuzundan sıradaki özgün konu otomatik seçilir'),
                    TextInput::make('custom_keyword')
                        ->label('Odak Anahtar Kelime (Opsiyonel)')
                        ->placeholder('örn. best url shortener for telegram'),
                    Toggle::make('force_visuals')
                        ->label('Bu yazıda site / kullanıcı paneli görsellerini kesinlikle kullan')
                        ->default(true),
                    Toggle::make('run_in_queue')
                        ->label('Arka plan kuyruğunda (Queue) çalıştır')
                        ->default(true)
                        ->helperText('Kapalı bırakırsanız sonuç ekranda anında görünür (30-60 sn sürebilir).'),
                ])
                ->action(function (array $data, SeoBlogAutopilotService $autopilot): void {
                    $topic = filled($data['custom_topic'] ?? null) ? $data['custom_topic'] : null;
                    $keyword = filled($data['custom_keyword'] ?? null) ? $data['custom_keyword'] : null;
                    $forceVisuals = (bool) ($data['force_visuals'] ?? true);

                    if (!empty($data['run_in_queue'])) {
                        GenerateAutonomousBlogPostJob::dispatch($topic, $keyword, $forceVisuals);
                        Notification::make()
                            ->title('Otonom blog işi kuyruğa alındı')
                            ->body('Worker tamamlandığında yazı otomatik yayınlanacak ve aşağıdaki günlüğe düşecektir.')
                            ->success()
                            ->send();
                        return;
                    }

                    $log = $autopilot->runAutonomousPublish($topic, $keyword, $forceVisuals);

                    if ($log->status === 'OK') {
                        Notification::make()
                            ->title('Yazı otomatik üretildi ve yayınlandı!')
                            ->body("{$log->title} ({$log->word_count} kelime, {$log->visuals_embedded} görsel)")
                            ->success()
                            ->send();
                    } else {
                        Notification::make()
                            ->title('Otonom üretim uyarısı / hatası')
                            ->body($log->summary ?? 'Detaylar için aşağıdaki günlüğe bakın.')
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('refresh_seo_caches')
                ->label('Sitemap & IndexNow Yenile')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function (IndexNowService $indexNow): void {
                    Cache::forget('seo_sitemap_xml_v1');
                    Cache::forget('seo_llms_txt_v1');
                    $baseUrl = rtrim(config('app.url', url('/')), '/');
                    $res = $indexNow->submit([
                        "{$baseUrl}/",
                        "{$baseUrl}/payout-rates",
                        "{$baseUrl}/cpm-calculator",
                        "{$baseUrl}/blog",
                    ]);

                    Notification::make()
                        ->title('Sitemap & llms.txt önbelleği yenilendi')
                        ->body(($res['ok'] ?? false) ? 'IndexNow bildirimi başarıyla gönderildi.' : ($res['message'] ?? 'Önbellek temizlendi.'))
                        ->success()
                        ->send();
                }),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'stats' => [
                'published_posts' => Schema::hasTable('blog_posts') ? BlogPost::published()->count() : 0,
                'visual_assets' => Schema::hasTable('blog_visual_assets') ? BlogVisualAsset::where('is_active', true)->count() : 0,
                'active_redirects' => Schema::hasTable('seo_redirects') ? SeoRedirect::where('is_active', true)->count() : 0,
                'unresolved_404' => Schema::hasTable('seo_404_logs') ? Seo404Log::where('is_resolved', false)->count() : 0,
            ],
            'logs' => Schema::hasTable('seo_autopilot_logs')
                ? SeoAutopilotLog::latest()->limit(15)->get()
                : collect(),
            'endpoints' => [
                ['label' => 'sitemap.xml', 'url' => route('seo.sitemap')],
                ['label' => 'robots.txt', 'url' => route('seo.robots')],
                ['label' => 'llms.txt (GEO)', 'url' => route('seo.llms')],
                ['label' => 'CPM Hesaplayıcı', 'url' => route('seo.cpm-calculator')],
                ['label' => 'Blog', 'url' => route('blog.index')],
            ],
        ];
    }
}
