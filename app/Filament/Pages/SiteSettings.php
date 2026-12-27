<?php

namespace App\Filament\Pages;

use App\Models\AuditLog;
use App\Models\SiteSetting;
use App\Services\AuditService;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Actions\Action as FormAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\HtmlString;

class SiteSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static string $view = 'filament.pages.site-settings';
    protected static ?string $navigationGroup = 'Sistem & Ayarlar';
    protected static ?string $navigationLabel = 'Site Ayarları';
    protected static ?string $title = 'Site Ayarları';
    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    /**
     * All boolean toggle setting keys for consistent hydration and persistence.
     */
    protected array $booleanFields = [
        'adblock_detection_enabled',
        'click_reduction_enabled',
        'wordpress_enabled',
        'blog_enabled',
        'blog_on_shortlink_page',
        'blog_comments_enabled',
        'url_safety_enabled',
        'enable_https_short_links',
        'email_account_activation',
        'close_registration',
        'maintenance_mode',
        'display_homepage_stats',
        'display_cookie_notification',
        'enable_referrals',
        'withdrawals_enabled',
        'notify_new_user',
        'notify_withdrawal',
        'notify_ticket',
        'notify_dmca',
        'notify_admin_new_user',
        'notify_admin_new_withdrawal',
        'notify_user_withdrawal_approved',
        'notify_user_withdrawal_completed',
        'notify_user_withdrawal_cancelled',
        'popup_user_campaigns_enabled',
        'queue_emails',
        'queue_analytics',
        'content_themes_enabled',
        'content_theme_adult_enabled',
        'content_theme_gaming_enabled',
        'content_theme_download_enabled',
        'content_theme_video_enabled',
        'captcha_enabled',
        'captcha_on_login',
        'captcha_on_register',
        'captcha_on_forgot_password',
        'captcha_on_contact',
        'captcha_on_shortlink',
        'captcha_on_home_shortener',
        'seo_autopilot_enabled',
    ];

    /**
     * Sensitive secret keys that must always be encrypted at rest.
     */
    protected array $encryptedFields = [
        'captcha_secret_key',
        'mail_password',
        'google_safe_browsing_key',
        'phishtank_api_key',
        'wordpress_api_token',
        'seo_ai_api_key',
        'cryptomus_api_key',
        'gumroad_access_token',
    ];

    public function mount(): void
    {
        $this->loadSettings();
    }

    protected function loadSettings(): void
    {
        $defaults = [
            'site_name' => 'MRShort',
            'timezone' => 'UTC',
            'logo_url' => '',
            'favicon_url' => '',
            'contact_email' => '',
            'admin_email' => '',
            'maintenance_mode' => false,
            'display_homepage_stats' => true,
            'fake_users_base' => 0,
            'fake_links_base' => 0,
            'fake_clicks_base' => 0,
            'display_cookie_notification' => true,
            'currency_code' => 'USD',
            'currency_symbol' => '$',
            'currency_position' => 'before',
            'price_decimals' => 2,
            'link_code_length' => 6,
            'alias_min_length' => 4,
            'alias_max_length' => 16,
            'mass_shrinker_limit' => 20,
            'default_cpm_rate' => 0.001,
            'enable_referrals' => true,
            'referral_commission_rate' => 15,
            'paid_views_per_day' => 1,
            'click_reduction_enabled' => false,
            'click_record_ratio' => 100,
            'click_guarantee_count' => 5,
            'close_registration' => false,
            'email_account_activation' => true,
            'signup_bonus' => 0,
            'enable_https_short_links' => true,
            'url_safety_enabled' => false,
            'blog_enabled' => false,
            'blog_posts_per_page' => 10,
            'blog_on_shortlink_page' => false,
            'blog_comments_enabled' => false,
            'mail_mailer' => 'smtp',
            'mail_host' => '',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => '',
            'mail_password' => '',
            'notify_admin_new_user' => false,
            'notify_admin_new_withdrawal' => true,
            'notify_ticket' => true,
            'notify_dmca' => true,
            'notify_user_withdrawal_approved' => true,
            'notify_user_withdrawal_completed' => true,
            'notify_user_withdrawal_cancelled' => true,
            'delete_inactive_links_months' => 0,
            'delete_unverified_users_months' => 0,
            'withdrawals_enabled' => true,
            'min_withdrawal_amount' => 5,
            'withdraw_business_days' => 4,
            'bank_transfer_instructions' => '',
            'cryptomus_merchant_id' => config('services.cryptomus.merchant_id', ''),
            'cryptomus_api_key' => config('services.cryptomus.payment_key', ''),
            'gumroad_product_id' => config('services.gumroad.product_id', ''),
            'gumroad_access_token' => config('services.gumroad.access_token', ''),
            'seo_og_image' => config('seo.default_og_image', '/images/og/mrshort-og-default.png'),
            'adblock_detection_enabled' => true,
            'popup_admin_weight' => 70,
            'popup_user_campaigns_enabled' => true,
            'wordpress_enabled' => false,
            'wordpress_pages_count' => 2,
            'wordpress_wait_time' => 5,
            'queue_emails' => true,
            'queue_analytics' => false,
            'cache_ttl_default' => 3600,
            'cache_ttl_leaderboard' => 3600,
            'cache_ttl_settings' => 3600,
            'content_themes_enabled' => true,
            'content_theme_adult_enabled' => true,
            'content_theme_gaming_enabled' => true,
            'content_theme_download_enabled' => true,
            'content_theme_video_enabled' => true,
            'captcha_enabled' => false,
            'captcha_provider' => 'turnstile',
            'captcha_turnstile_theme' => config('services.turnstile.theme', 'auto'),
            'captcha_site_key' => config('services.turnstile.site_key', ''),
            'captcha_secret_key' => config('services.turnstile.secret_key', ''),
            'captcha_v3_min_score' => 0.5,
            'captcha_on_login' => false,
            'captcha_on_register' => true,
            'captcha_on_forgot_password' => true,
            'captcha_on_contact' => true,
            'captcha_on_shortlink' => true,
            'captcha_on_home_shortener' => false,
        ];

        for ($step = 1; $step <= 10; $step++) {
            $defaults["thirdparty_ads_step_{$step}"] = [];
        }

        $loaded = $defaults;

        $settings = SiteSetting::all();
        foreach ($settings as $setting) {
            $dbValue = SiteSetting::castValue($setting);
            if (in_array($setting->key, $this->booleanFields, true)) {
                $dbValue = is_bool($dbValue)
                    ? $dbValue
                    : ($dbValue === '1' || $dbValue === 1 || $dbValue === 'true');
            } elseif (str_starts_with($setting->key, 'thirdparty_ads_step_')) {
                if (is_string($dbValue)) {
                    $decoded = json_decode($dbValue, true);
                    $dbValue = is_array($decoded) ? array_values($decoded) : [];
                } elseif (is_array($dbValue)) {
                    $dbValue = array_values($dbValue);
                } else {
                    $dbValue = [];
                }
            }
            $loaded[$setting->key] = $dbValue;
        }

        $this->form->fill($loaded);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        $this->getGeneralTab(),
                        $this->getSeoTab(),
                        $this->getCurrencyTab(),
                        $this->getLinksTab(),
                        $this->getEarningsTab(),
                        $this->getUsersTab(),
                        $this->getSecurityTab(),
                        $this->getCaptchaTab(),
                        $this->getBlogTab(),
                        $this->getSocialTab(),
                        $this->getEmailTab(),
                        $this->getCronTab(),
                        $this->getWithdrawTab(),
                        $this->getIntegrationTab(),
                        $this->getAdvertisingTab(),
                        $this->getWordPressTab(),
                        $this->getPerformanceTab(),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    protected function getGeneralTab(): Tab
    {
        return Tab::make('Genel')
            ->icon('heroicon-o-home')
            ->schema([
                Section::make('Site Bilgileri & Marka')
                    ->schema([
                        TextInput::make('site_name')
                            ->label('Site Adı')
                            ->placeholder('MRShort'),
                        Select::make('timezone')
                            ->label('Zaman Dilimi')
                            ->options(function () {
                                $timezones = [];
                                foreach (\DateTimeZone::listIdentifiers() as $tz) {
                                    $parts = explode('/', $tz, 2);
                                    $continent = $parts[0];
                                    $city = str_replace('_', ' ', $parts[1] ?? $tz);
                                    $offset = (new \DateTimeZone($tz))->getOffset(new \DateTime()) / 3600;
                                    $sign = $offset >= 0 ? '+' : '-';
                                    $offsetStr = sprintf('UTC%s%02d:%02d', $sign, abs((int) $offset), abs(($offset - (int) $offset) * 60));
                                    $timezones[$continent]["$tz"] = "$city ($offsetStr)";
                                }
                                return $timezones;
                            })
                            ->searchable()
                            ->default('UTC')
                            ->helperText('Site genelindeki tüm tarih ve saat hesaplamalarını etkiler.'),
                        TextInput::make('logo_url')
                            ->label('Logo URL')
                            ->placeholder('/images/logo.svg veya https://...'),
                        TextInput::make('favicon_url')
                            ->label('Favicon URL')
                            ->placeholder('/favicon.svg veya https://...'),
                        TextInput::make('contact_email')
                            ->label('İletişim E-postası')
                            ->email()
                            ->placeholder('iletisim@mrshort.io'),
                        TextInput::make('admin_email')
                            ->label('Yönetici Bildirim E-postası')
                            ->email()
                            ->placeholder('admin@mrshort.io'),
                    ])->columns(2),
                Section::make('Bakım Modu')
                    ->schema([
                        Toggle::make('maintenance_mode')
                            ->label('Bakım Modunu Etkinleştir')
                            ->helperText('Etkinleştirildiğinde ziyaretçiler bakım sayfasını görür (yöneticiler erişmeye devam eder).'),
                        Textarea::make('maintenance_message')
                            ->label('Bakım Mesajı')
                            ->placeholder('Şu anda planlı bakım çalışması yapıyoruz. Lütfen kısa süre sonra tekrar deneyin.')
                            ->rows(3),
                    ])->columns(2),
                Section::make('Anasayfa Sayaçları')
                    ->description('Anasayfada gösterilen istatistik sayaçlarına eklenecek taban değerler')
                    ->schema([
                        Toggle::make('display_homepage_stats')
                            ->label('Sayaçları Göster')
                            ->default(true),
                        TextInput::make('fake_users_base')
                            ->label('Kullanıcı Sayacı Ek Değeri')
                            ->numeric()
                            ->default(0)
                            ->helperText('Gerçek sayıya eklenir'),
                        TextInput::make('fake_links_base')
                            ->label('Link Sayacı Ek Değeri')
                            ->numeric()
                            ->default(0),
                        TextInput::make('fake_clicks_base')
                            ->label('Tıklama Sayacı Ek Değeri')
                            ->numeric()
                            ->default(0),
                    ])->columns(4),
                Section::make('Çerez Bildirimi')
                    ->schema([
                        Toggle::make('display_cookie_notification')
                            ->label('Çerez Uyarı Bandını Göster')
                            ->helperText('KVKK / GDPR uyumlu çerez bilgilendirmesi')
                            ->default(true),
                    ]),
            ]);
    }

    protected function getSeoTab(): Tab
    {
        return Tab::make('SEO')
            ->icon('heroicon-o-magnifying-glass')
            ->schema([
                Section::make('Meta Etiketleri')
                    ->schema([
                        TextInput::make('seo_meta_title')
                            ->label('Meta Başlık (Title)')
                            ->placeholder('MRShort - #1 Link Kısaltma Servisi')
                            ->maxLength(70)
                            ->helperText('Google arama sonuçlarında görünen başlık (maks. 70 karakter)'),
                        Textarea::make('seo_keywords')
                            ->label('Anahtar Kelimeler (Keywords)')
                            ->placeholder('link kısaltma, url shortener, link kısalt para kazan')
                            ->rows(2)
                            ->helperText('Virgül ile ayırın'),
                        Textarea::make('seo_description')
                            ->label('Meta Açıklama (Description)')
                            ->placeholder('Linklerinizi kısaltın ve her tıklamadan yüksek CPM oranlarıyla kazanç elde edin.')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('Google arama sonuçlarında görünen açıklama (maks. 160 karakter)'),
                        TextInput::make('seo_og_image')
                            ->label('Varsayılan OpenGraph / Sosyal Paylaşım Görseli (PNG)')
                            ->placeholder('/images/og/mrshort-og-default.png')
                            ->helperText('Özel görseli olmayan sayfalar için kullanılan 1200x630 PNG sosyal paylaşım görseli yolu veya URL\'si.'),
                    ]),
            ]);
    }

    protected function getCurrencyTab(): Tab
    {
        return Tab::make('Para Birimi')
            ->icon('heroicon-o-currency-dollar')
            ->schema([
                Section::make('Para Birimi Ayarları')
                    ->description('Site genelinde görüntülenen para birimi formatı')
                    ->schema([
                        TextInput::make('currency_code')
                            ->label('Para Birimi Kodu')
                            ->placeholder('USD')
                            ->maxLength(5)
                            ->default('USD'),
                        TextInput::make('currency_symbol')
                            ->label('Para Birimi Sembolü')
                            ->placeholder('$')
                            ->maxLength(5)
                            ->default('$'),
                        Select::make('currency_position')
                            ->label('Sembol Konumu')
                            ->options([
                                'before' => 'Önce ($50)',
                                'after' => 'Sonra (50$)',
                            ])
                            ->default('before'),
                        TextInput::make('price_decimals')
                            ->label('Ondalık Basamak')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(4)
                            ->default(2)
                            ->helperText('Tutarlarda gösterilecek ondalık hane sayısı'),
                    ])->columns(4),
            ]);
    }

    protected function getLinksTab(): Tab
    {
        return Tab::make('Linkler')
            ->icon('heroicon-o-link')
            ->schema([
                Section::make('Link Oluşturma')
                    ->schema([
                        TextInput::make('link_code_length')
                            ->label('Kısa Kod Uzunluğu')
                            ->numeric()
                            ->minValue(4)
                            ->maxValue(12)
                            ->default(6)
                            ->helperText('Otomatik üretilen kısa link karakter sayısı'),
                        TextInput::make('alias_min_length')
                            ->label('Min. Özel Kod Uzunluğu')
                            ->numeric()
                            ->default(4),
                        TextInput::make('alias_max_length')
                            ->label('Maks. Özel Kod Uzunluğu')
                            ->numeric()
                            ->default(16),
                        TextInput::make('mass_shrinker_limit')
                            ->label('Toplu Kısaltıcı Limiti')
                            ->numeric()
                            ->default(20)
                            ->helperText('Tek seferde kısaltılabilecek maksimum URL'),
                    ])->columns(4),
                Section::make('Kısıtlamalar')
                    ->schema([
                        Textarea::make('banned_words')
                            ->label('Yasaklı Kelimeler')
                            ->placeholder('warez,phishing,malware')
                            ->helperText('Virgülle ayırın. Bu kelimeleri içeren URL\'ler engellenir.')
                            ->rows(2),
                        Textarea::make('disallowed_domains')
                            ->label('Yasaklı Alan Adları')
                            ->placeholder('bit.ly,adf.ly,goo.gl')
                            ->helperText('Virgülle ayırın. Bu alan adlarına ait linkler kısaltılamaz.')
                            ->rows(2),
                        Textarea::make('reserved_aliases')
                            ->label('Rezerve Kısa Kodlar')
                            ->placeholder('admin,api,login,register')
                            ->helperText('Bu özel takma adlar kullanıcılar tarafından alınamaz.')
                            ->rows(2),
                    ])->columns(3),
            ]);
    }

    protected function getEarningsTab(): Tab
    {
        return Tab::make('Kazanç & CPM')
            ->icon('heroicon-o-banknotes')
            ->schema([
                Section::make('CPM Ayarları')
                    ->schema([
                        TextInput::make('default_cpm_rate')
                            ->label('Varsayılan CPM Oranı')
                            ->numeric()
                            ->step(0.0001)
                            ->default(0.001)
                            ->helperText('Özel oranı tanımlanmamış ülkeler için 1000 gösterim başı ücret'),
                    ]),
                Section::make('Referans Sistemi')
                    ->schema([
                        Toggle::make('enable_referrals')
                            ->label('Referans Sistemini Etkinleştir')
                            ->default(true),
                        TextInput::make('referral_commission_rate')
                            ->label('Referans Komisyonu (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(15)
                            ->helperText('Davet edilen kullanıcının kazancından verilecek yüzde pay'),
                    ])->columns(2),
                Section::make('Tıklama Limitleri')
                    ->schema([
                        TextInput::make('paid_views_per_day')
                            ->label('Günlük Ücretli Tekil Gösterim (IP Başına)')
                            ->numeric()
                            ->default(1)
                            ->helperText('Aynı IP adresinden 24 saatte sayılacak maksimum ücretli tıklama'),
                        Textarea::make('block_referrer_domains')
                            ->label('Kazanç Sayılmayacak Referrer Alan Adları')
                            ->placeholder('traffic-exchange.com')
                            ->helperText('Bu sitelerden gelen tıklamalara ödeme yapılmaz')
                            ->rows(2),
                    ])->columns(2),
                Section::make('Gelişmiş Tıklama Örnekleme')
                    ->schema([
                        Toggle::make('click_reduction_enabled')
                            ->label('Tıklama Örneklemeyi (Sampling) Etkinleştir')
                            ->default(false)
                            ->helperText('Etkinleştirildiğinde tıklamaların yalnızca belirlenen yüzdesi ücretlendirilir'),
                        TextInput::make('click_record_ratio')
                            ->label('Kayıt Oranı (%)')
                            ->numeric()
                            ->minValue(10)
                            ->maxValue(100)
                            ->default(100)
                            ->suffix('%')
                            ->helperText('Ücretlendirilecek tıklama yüzdesi (100 = tümü)'),
                        TextInput::make('click_guarantee_count')
                            ->label('Garantili İlk Tıklama Sayısı')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(50)
                            ->default(5)
                            ->helperText('Her kullanıcının gün içindeki ilk X geçerli tıklaması her zaman sayılır'),
                    ])->columns(3)
                    ->collapsed()
                    ->collapsible(),
            ]);
    }

    protected function getUsersTab(): Tab
    {
        return Tab::make('Kullanıcılar')
            ->icon('heroicon-o-users')
            ->schema([
                Section::make('Kayıt Ayarları')
                    ->schema([
                        Toggle::make('close_registration')
                            ->label('Yeni Kayıtları Kapat')
                            ->helperText('Etkinleştirildiğinde yeni üye kaydı kabul edilmez'),
                        Toggle::make('email_account_activation')
                            ->label('E-posta Doğrulaması Zorunlu')
                            ->default(true),
                        TextInput::make('signup_bonus')
                            ->label('Kayıt Bonusu')
                            ->numeric()
                            ->default(0)
                            ->prefix('$')
                            ->helperText('Yeni kayıt olan kullanıcılara verilecek başlangıç bakiyesi'),
                    ])->columns(3),
                Section::make('Kısıtlamalar')
                    ->schema([
                        Textarea::make('reserved_usernames')
                            ->label('Rezerve Kullanıcı Adları')
                            ->placeholder('admin,root,support,help')
                            ->helperText('Kayıt sırasında kullanılamayacak kullanıcı adları')
                            ->rows(2),
                    ]),
            ]);
    }

    protected function getSecurityTab(): Tab
    {
        return Tab::make('Güvenlik')
            ->icon('heroicon-o-shield-check')
            ->schema([
                Section::make('HTTPS')
                    ->schema([
                        Toggle::make('enable_https_short_links')
                            ->label('Kısa Linklerde HTTPS Zorunlu')
                            ->default(true)
                            ->helperText('Üretilen kısa linkler https:// ile başlar'),
                    ]),
                Section::make('URL Güvenlik Kontrolü')
                    ->description('Zararlı ve oltalama (phishing) URL tespiti için API entegrasyonları')
                    ->schema([
                        Toggle::make('url_safety_enabled')
                            ->label('URL Güvenlik Tarayıcısını Etkinleştir')
                            ->helperText('Link kısaltılırken zararlı yazılım taraması yapar'),
                        TextInput::make('google_safe_browsing_key')
                            ->label('Google Safe Browsing API Anahtarı')
                            ->password()
                            ->revealable()
                            ->helperText('Zararlı yazılım ve phishing tespiti için'),
                        TextInput::make('phishtank_api_key')
                            ->label('PhishTank API Anahtarı')
                            ->password()
                            ->revealable()
                            ->helperText('Phishing URL veritabanı doğrulaması için'),
                    ])->columns(3),
            ]);
    }

    protected function getCaptchaTab(): Tab
    {
        return Tab::make('Captcha & Turnstile')
            ->icon('heroicon-o-shield-check')
            ->schema([
                Section::make('Cloudflare Turnstile & Captcha Ayarları')
                    ->description('Link geçiş sayfalarında (tüm temalar dahil) ve formlarda bot koruması sağlar. Cloudflare Dashboard → Turnstile → Add Widget bölümünden alan adınız için Site Key ve Secret Key oluşturup buraya girebilirsiniz.')
                    ->schema([
                        Toggle::make('captcha_enabled')
                            ->label('Captcha Korumasını Etkinleştir')
                            ->live(),
                        Select::make('captcha_provider')
                            ->label('Sağlayıcı')
                            ->options([
                                'turnstile' => 'Cloudflare Turnstile (Önerilen)',
                                'recaptcha_v2' => 'Google reCAPTCHA v2 (Checkbox)',
                                'recaptcha_v2_invisible' => 'Google reCAPTCHA v2 (Invisible)',
                                'recaptcha_v3' => 'Google reCAPTCHA v3 (Score-based)',
                                'hcaptcha' => 'hCaptcha',
                            ])
                            ->default('turnstile')
                            ->live(),
                        Select::make('captcha_turnstile_theme')
                            ->label('Turnstile Teması')
                            ->options([
                                'auto' => 'Otomatik (Sayfa Temasına Göre)',
                                'dark' => 'Koyu (Dark)',
                                'light' => 'Açık (Light)',
                            ])
                            ->default('auto')
                            ->dehydrated(true)
                            ->visible(fn ($get) => ($get('captcha_provider') ?? 'turnstile') === 'turnstile'),
                        TextInput::make('captcha_site_key')
                            ->label('Site Key')
                            ->placeholder('0x4AAAAAAA...'),
                        TextInput::make('captcha_secret_key')
                            ->label('Secret Key')
                            ->password()
                            ->revealable()
                            ->placeholder('0x4AAAAAAA...'),
                        TextInput::make('captcha_v3_min_score')
                            ->label('v3 Minimum Puan')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(1)
                            ->step(0.1)
                            ->default(0.5)
                            ->dehydrated(true)
                            ->helperText('Yalnızca reCAPTCHA v3 için minimum başarı puanı')
                            ->visible(fn ($get) => $get('captcha_provider') === 'recaptcha_v3'),
                    ])->columns(3),
                Section::make('Aktif Olduğu Sayfalar')
                    ->description('Turnstile / Captcha doğrulamasının hangi sayfalarda zorunlu olacağını seçin')
                    ->schema([
                        Toggle::make('captcha_on_shortlink')
                            ->label('Link Geçiş Sayfaları (Adım 1 — Sunucu Tarafı Zorunlu)')
                            ->helperText('Tüm temalar (Varsayılan, Adult, Download, Gaming, Video) üzerinde geçerlidir ve /complete atlamasını engeller.')
                            ->default(true),
                        Toggle::make('captcha_on_register')->label('Kayıt Formu')->default(true),
                        Toggle::make('captcha_on_login')->label('Giriş Formu')->default(false),
                        Toggle::make('captcha_on_forgot_password')->label('Şifre Sıfırlama')->default(true),
                        Toggle::make('captcha_on_contact')->label('İletişim Formu')->default(true),
                        Toggle::make('captcha_on_home_shortener')->label('Anasayfa Kısaltıcı')->default(false),
                    ])->columns(2),
            ]);
    }

    protected function getBlogTab(): Tab
    {
        return Tab::make('Blog')
            ->icon('heroicon-o-document-text')
            ->schema([
                Section::make('Blog Ayarları')
                    ->schema([
                        Toggle::make('blog_enabled')
                            ->label('Blog Sistemini Etkinleştir')
                            ->live(),
                        TextInput::make('blog_posts_per_page')
                            ->label('Sayfa Başına Yazı Sayısı')
                            ->numeric()
                            ->default(10),
                        Toggle::make('blog_on_shortlink_page')
                            ->label('Geçiş Sayfasında Blog Göster')
                            ->helperText('Link geçiş sayfasında rastgele blog içeriği gösterir'),
                    ])->columns(3),
                Section::make('Yorumlar')
                    ->schema([
                        Toggle::make('blog_comments_enabled')
                            ->label('Yorumları Etkinleştir'),
                        TextInput::make('disqus_shortname')
                            ->label('Disqus Shortname')
                            ->placeholder('siteniz')
                            ->helperText('Disqus hesabınızdaki site kısa adı'),
                    ])->columns(2),
            ]);
    }

    protected function getSocialTab(): Tab
    {
        return Tab::make('Sosyal Medya')
            ->icon('heroicon-o-share')
            ->schema([
                Section::make('Sosyal Medya Bağlantıları')
                    ->description('Alt bilgi (footer) ve üst menüde gösterilecek resmi sosyal medya adresleri')
                    ->schema([
                        TextInput::make('facebook_url')
                            ->label('Facebook')
                            ->url()
                            ->placeholder('https://facebook.com/sayfaniz'),
                        TextInput::make('twitter_url')
                            ->label('Twitter / X')
                            ->url()
                            ->placeholder('https://x.com/profiliniz'),
                        TextInput::make('instagram_url')
                            ->label('Instagram')
                            ->url()
                            ->placeholder('https://instagram.com/profiliniz'),
                        TextInput::make('youtube_url')
                            ->label('YouTube')
                            ->url()
                            ->placeholder('https://youtube.com/@kanaliniz'),
                        TextInput::make('linkedin_url')
                            ->label('LinkedIn')
                            ->url()
                            ->placeholder('https://linkedin.com/company/sirketiniz'),
                    ])->columns(3),
            ]);
    }

    protected function getEmailTab(): Tab
    {
        return Tab::make('E-posta & SMTP')
            ->icon('heroicon-o-envelope')
            ->schema([
                Section::make('SMTP Sunucu Yapılandırması')
                    ->description('Sistem e-postalarının gönderileceği posta sunucusu ayarları')
                    ->schema([
                        Select::make('mail_mailer')
                            ->label('E-posta Sürücüsü (Mailer)')
                            ->options([
                                'smtp' => 'SMTP',
                                'log' => 'Log (Geliştirme / Kayıt)',
                                'sendmail' => 'Sendmail',
                            ])
                            ->default('smtp'),
                        TextInput::make('mail_host')
                            ->label('SMTP Sunucusu (Host)')
                            ->placeholder('smtp.mailgun.org'),
                        TextInput::make('mail_port')
                            ->label('SMTP Port')
                            ->numeric()
                            ->default(587)
                            ->placeholder('587'),
                        Select::make('mail_encryption')
                            ->label('Şifreleme (Encryption)')
                            ->options([
                                'tls' => 'TLS',
                                'ssl' => 'SSL',
                                'null' => 'Yok (Şifresiz)',
                            ])
                            ->default('tls'),
                        TextInput::make('mail_username')
                            ->label('SMTP Kullanıcı Adı')
                            ->placeholder('postmaster@mrshort.io'),
                        TextInput::make('mail_password')
                            ->label('SMTP Şifresi')
                            ->password()
                            ->revealable(),
                    ])->columns(3),
                Section::make('Gönderici Bilgileri')
                    ->schema([
                        TextInput::make('mail_from_address')
                            ->label('Gönderen E-posta Adresi')
                            ->email()
                            ->placeholder('noreply@mrshort.io'),
                        TextInput::make('mail_from_name')
                            ->label('Gönderen Adı')
                            ->placeholder('MRShort'),
                    ])->columns(2),
                Section::make('Yönetici Bildirimleri')
                    ->description('Yönetici e-posta adresine gönderilecek sistem uyarıları')
                    ->schema([
                        Toggle::make('notify_admin_new_user')
                            ->label('Yeni Kullanıcı Kaydı'),
                        Toggle::make('notify_admin_new_withdrawal')
                            ->label('Yeni Para Çekme Talebi')
                            ->default(true),
                        Toggle::make('notify_ticket')
                            ->label('Yeni Destek Talebi')
                            ->default(true),
                        Toggle::make('notify_dmca')
                            ->label('Yeni DMCA Şikayeti')
                            ->default(true),
                    ])->columns(4),
                Section::make('Kullanıcı Bildirimleri')
                    ->description('Kullanıcılara gönderilecek işlem e-postaları')
                    ->schema([
                        Toggle::make('notify_user_withdrawal_approved')
                            ->label('Çekim Talebi Onaylandı')
                            ->default(true),
                        Toggle::make('notify_user_withdrawal_completed')
                            ->label('Ödeme Tamamlandı')
                            ->default(true),
                        Toggle::make('notify_user_withdrawal_cancelled')
                            ->label('Çekim Talebi İptal / Reddedildi')
                            ->default(true),
                    ])->columns(3),
            ]);
    }

    protected function getCronTab(): Tab
    {
        return Tab::make('Zamanlanmış Görevler')
            ->icon('heroicon-o-clock')
            ->schema([
                Section::make('Otomatik Temizlik')
                    ->description('Periyodik temizlik görevleri (0 = devre dışı)')
                    ->schema([
                        TextInput::make('delete_inactive_links_months')
                            ->label('Pasif Linkleri Sil (Ay)')
                            ->numeric()
                            ->default(0)
                            ->helperText('X ay boyunca hiç tıklama almayan linkler silinir (0 = kapalı)'),
                        TextInput::make('delete_unverified_users_months')
                            ->label('Doğrulanmamış Kullanıcıları Sil (Ay)')
                            ->numeric()
                            ->default(0)
                            ->helperText('X ay içinde e-postasını doğrulamayan hesaplar silinir (0 = kapalı)'),
                    ])->columns(2),
            ]);
    }

    protected function getWithdrawTab(): Tab
    {
        return Tab::make('Çekim & Ödeme')
            ->icon('heroicon-o-credit-card')
            ->schema([
                Section::make('Para Çekme Ayarları')
                    ->schema([
                        Toggle::make('withdrawals_enabled')
                            ->label('Para Çekme Taleplerini Etkinleştir')
                            ->default(true),
                        TextInput::make('min_withdrawal_amount')
                            ->label('Minimum Çekim Tutarı')
                            ->numeric()
                            ->step(0.01)
                            ->default(5)
                            ->prefix('$'),
                        TextInput::make('withdraw_business_days')
                            ->label('Tahmini İşlem Süresi (İş Günü)')
                            ->numeric()
                            ->default(4)
                            ->helperText('Kullanıcılara gösterilen tahmini ödeme süresi'),
                        Textarea::make('bank_transfer_instructions')
                            ->label('Banka Havalesi / EFT Talimatları — Reklamveren & Yayıncı')
                            ->placeholder('Banka adı, alıcı ünvanı, IBAN ve açıklama kısmına yazılması gereken bilgileri buraya girin...')
                            ->rows(4)
                            ->columnSpanFull(),
                    ])->columns(3),
                Section::make('Reklamveren Ödeme Geçitleri (Cryptomus & Gumroad)')
                    ->description('Self-serve reklamveren kampanya ödemeleri için kripto (Cryptomus) ve kredi kartı (Gumroad) bağlantı bilgileri. Yapılandırılmayan geçitler reklamveren panelinde otomatik gizlenir.')
                    ->schema([
                        TextInput::make('cryptomus_merchant_id')
                            ->label('Cryptomus Merchant ID')
                            ->placeholder('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx'),
                        TextInput::make('cryptomus_api_key')
                            ->label('Cryptomus Payment API Key')
                            ->password()
                            ->revealable()
                            ->placeholder('Şifreli saklanır'),
                        TextInput::make('gumroad_product_id')
                            ->label('Gumroad Ürün Kodu (Permalink / ID)')
                            ->placeholder('mrshort-ads'),
                        TextInput::make('gumroad_access_token')
                            ->label('Gumroad Access Token')
                            ->password()
                            ->revealable()
                            ->placeholder('Webhook doğrulaması için şifreli saklanır'),
                    ])->columns(2),
            ]);
    }

    protected function getIntegrationTab(): Tab
    {
        return Tab::make('Entegrasyon')
            ->icon('heroicon-o-code-bracket')
            ->schema([
                Section::make('Özel Kod Enjeksiyonu')
                    ->description('Sayfalara eklenecek özel JavaScript / CSS / Analitik kodları')
                    ->schema([
                        Textarea::make('front_head_code')
                            ->label('Herkese Açık Sayfalar — <head>')
                            ->placeholder('<script>...</script>')
                            ->helperText('Anasayfa, giriş, kayıt vb.')
                            ->rows(4),
                        Textarea::make('member_head_code')
                            ->label('Üye Paneli — <head>')
                            ->placeholder('<script>...</script>')
                            ->helperText('Dashboard, linkler, çekimler vb.')
                            ->rows(4),
                        Textarea::make('footer_code')
                            ->label('Tüm Sayfalar — Footer (</body> öncesi)')
                            ->placeholder('<script>...</script>')
                            ->helperText('Tüm sayfalarda </body> etiketinden hemen önce eklenir')
                            ->rows(4),
                    ])->columns(3),
            ]);
    }

    protected function getAdvertisingTab(): Tab
    {
        $createStepRepeater = function (int $stepNumber) {
            return Repeater::make("thirdparty_ads_step_{$stepNumber}")
                ->label("{$stepNumber}. Sayfa Reklam Kodları")
                ->schema([
                    TextInput::make('name')
                        ->label('Reklam Adı')
                        ->placeholder('Örn: AdMaven Pop-under, PropellerAds In-Page Push')
                        ->required(),
                    Textarea::make('code')
                        ->label('JS Kodu')
                        ->rows(4)
                        ->required()
                        ->extraAttributes(['class' => 'font-mono text-sm'])
                        ->helperText('Reklam firmasından aldığınız tam script kodunu yapıştırın'),
                ])
                ->columns(1)
                ->collapsible()
                ->collapsed()
                ->itemLabel(fn (array $state): ?string => $state['name'] ?? 'Yeni Reklam Kodu')
                ->addActionLabel('Yeni Reklam Kodu Ekle')
                ->defaultItems(0);
        };

        return Tab::make('Reklam & Geçiş')
            ->icon('heroicon-o-megaphone')
            ->schema([
                Section::make('AdBlock Koruması')
                    ->schema([
                        Toggle::make('adblock_detection_enabled')
                            ->label('AdBlock Algılamayı Etkinleştir')
                            ->default(true)
                            ->helperText('Etkinleştirildiğinde reklam engelleyici kullanan ziyaretçilerden geçişe devam etmek için AdBlock kapatmaları istenir.'),
                    ]),
                Section::make('İçerik Teması Sistemi')
                    ->description('Etkinleştirildiğinde geçiş sayfaları hedef URL kategorisine göre (Adult, Gaming, Download, Video) otomatik özel tema gösterir.')
                    ->schema([
                        Toggle::make('content_themes_enabled')
                            ->label('Kategori Bazlı Geçiş Temalarını Etkinleştir')
                            ->default(true)
                            ->live()
                            ->helperText('Hedef URL türüne göre özel tema uygular. Kapatılırsa tüm linkler standart geçiş sayfasını kullanır.'),
                        Section::make('Aktif Tema Kategorileri')
                            ->description('Özel tema kullanacak içerik kategorilerini seçin. Kapatılan kategoriler standart geçiş sayfasına düşer.')
                            ->schema([
                                Toggle::make('content_theme_adult_enabled')
                                    ->label('🔞 Yetişkin (+18) Teması')
                                    ->default(true)
                                    ->dehydrated(true)
                                    ->helperText('+18 hedefli linkler için özel geçiş arayüzü.'),
                                Toggle::make('content_theme_gaming_enabled')
                                    ->label('🎮 Oyun Teması')
                                    ->default(true)
                                    ->dehydrated(true)
                                    ->helperText('Oyun ve yayıncı platformu linkleri için özel geçiş arayüzü.'),
                                Toggle::make('content_theme_download_enabled')
                                    ->label('📥 İndirme (Download) Teması')
                                    ->default(true)
                                    ->dehydrated(true)
                                    ->helperText('Dosya barındırma linkleri için özel geçiş arayüzü.'),
                                Toggle::make('content_theme_video_enabled')
                                    ->label('▶️ Video Teması')
                                    ->default(true)
                                    ->dehydrated(true)
                                    ->helperText('Video platformu linkleri için özel geçiş arayüzü.'),
                            ])
                            ->columns(2)
                            ->visible(fn (Get $get) => (bool) $get('content_themes_enabled')),
                    ])
                    ->columns(1),
                Section::make('Pop-under Öncelik & Davranış Ayarları')
                    ->description('Yönetici ve reklamveren pop-under kampanyaları arasındaki gösterim ağırlığını yapılandırın')
                    ->schema([
                        TextInput::make('popup_admin_weight')
                            ->label('Yönetici Pop-under Ağırlığı (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(70)
                            ->helperText('Yönetici pop-under gösterilme olasılığı (kullanıcı kampanyası ağırlığı = 100 - yönetici)'),
                        Toggle::make('popup_user_campaigns_enabled')
                            ->label('Kullanıcı Pop-under Kampanyalarını Etkinleştir')
                            ->default(true)
                            ->helperText('Kapatıldığında yalnızca yönetici pop-under reklamları gösterilir'),
                    ])->columns(2),
                Section::make('Sayfa Bazlı Üçüncü Parti Reklam Kodları')
                    ->description('Her reklam geçiş sayfası için ayrı üçüncü parti reklam kodları ekleyin. Pop-under, in-page push, native ads vb. her türlü JS kodu desteklenir.')
                    ->schema([
                        $createStepRepeater(1),
                        $createStepRepeater(2),
                        $createStepRepeater(3),
                        $createStepRepeater(4),
                        $createStepRepeater(5),
                        $createStepRepeater(6),
                        $createStepRepeater(7),
                        $createStepRepeater(8),
                        $createStepRepeater(9),
                        $createStepRepeater(10),
                    ])
                    ->columns(1)
                    ->collapsible(),
            ]);
    }

    protected function getWordPressTab(): Tab
    {
        return Tab::make('WordPress')
            ->icon('heroicon-o-globe-alt')
            ->schema([
                Section::make('WordPress Entegrasyonu')
                    ->description('AdSense gelir optimizasyonu için WordPress blogunuzu bağlayın')
                    ->schema([
                        Toggle::make('wordpress_enabled')
                            ->label('WordPress Entegrasyonunu Etkinleştir')
                            ->live()
                            ->helperText('Linklerin WordPress blogunuz üzerinden yönlendirilmesine izin verir'),
                        TextInput::make('wordpress_domain')
                            ->label('WordPress Blog URL')
                            ->url()
                            ->placeholder('https://blog.siteniz.com')
                            ->helperText('WordPress blog adresiniz'),
                        TextInput::make('wordpress_api_token')
                            ->label('API Anahtarı (Token)')
                            ->password()
                            ->revealable()
                            ->helperText('Bu anahtarı WordPress eklenti ayarlarınıza kopyalayın')
                            ->suffixAction(
                                FormAction::make('generateToken')
                                    ->icon('heroicon-o-arrow-path')
                                    ->tooltip('Yeni anahtar üret')
                                    ->action(function ($set) {
                                        $set('wordpress_api_token', bin2hex(random_bytes(32)));
                                    })
                            ),
                    ])->columns(1),
                Section::make('Yönlendirme Sayfası Ayarları')
                    ->description('Ziyaretçilerin WordPress geçiş sayfalarındaki deneyimini yapılandırın')
                    ->schema([
                        TextInput::make('wordpress_pages_count')
                            ->label('Sayfa Sayısı')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(5)
                            ->default(2)
                            ->helperText('Ana siteye dönmeden önce gösterilecek AdSense sayfası adedi'),
                        TextInput::make('wordpress_wait_time')
                            ->label('Bekleme Süresi (Saniye)')
                            ->numeric()
                            ->minValue(3)
                            ->maxValue(30)
                            ->default(5)
                            ->helperText('Her sayfada beklenecek saniye'),
                    ])->columns(2),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $existingSettings = SiteSetting::all()->keyBy('key');
        $changedKeys = [];

        foreach ($state as $key => $value) {
            if (in_array($key, $this->booleanFields, true)) {
                $value = (bool) $value;
            } elseif (is_array($value)) {
                if (str_starts_with($key, 'thirdparty_ads_') || array_is_list($value)) {
                    $value = array_values($value);
                }
            }

            $setting = $existingSettings->get($key);
            $isEncrypted = in_array($key, $this->encryptedFields, true) || (bool) ($setting?->is_encrypted ?? false);

            // Determine type BEFORE converting bool to '1'/'0' or encoding JSON
            $type = $isEncrypted ? 'string' : $this->guessType($value, $key);

            if (is_bool($value)) {
                $storedValue = $value ? '1' : '0';
            } elseif (is_array($value)) {
                $storedValue = json_encode($value);
            } else {
                $storedValue = $value !== null ? (string) $value : null;
            }

            $previousComparable = $setting ? SiteSetting::castValue($setting) : null;
            if ($previousComparable !== $value) {
                $changedKeys[] = $key;
            }

            if ($isEncrypted && filled($storedValue)) {
                $storedValue = Crypt::encryptString((string) $storedValue);
            }

            if ($setting) {
                $setting->update([
                    'value' => $storedValue,
                    'type' => $type,
                    'is_encrypted' => $isEncrypted,
                ]);
            } else {
                SiteSetting::create([
                    'group' => $this->guessGroup($key),
                    'key' => $key,
                    'value' => $storedValue,
                    'type' => $type,
                    'is_encrypted' => $isEncrypted,
                ]);
            }
        }

        SiteSetting::clearCache();

        $newTimezone = $state['timezone'] ?? null;
        if ($newTimezone && $newTimezone !== '') {
            config(['app.timezone' => $newTimezone]);
            date_default_timezone_set($newTimezone);
        }

        $this->recordSettingsAuditLog($changedKeys);

        Notification::make()
            ->title('Site ayarları başarıyla kaydedildi.')
            ->success()
            ->send();
    }

    protected function recordSettingsAuditLog(array $changedKeys): void
    {
        $summary = count($changedKeys) > 0
            ? 'Site ayarları güncellendi (' . implode(', ', array_slice($changedKeys, 0, 12)) . (count($changedKeys) > 12 ? '...' : '') . ').'
            : 'Site ayarları kaydedildi.';

        try {
            if (method_exists(AuditService::class, 'logSettingsChange')) {
                $ref = new \ReflectionMethod(AuditService::class, 'logSettingsChange');
                $params = $ref->getParameters();
                $firstType = isset($params[0]) ? (string) $params[0]->getType() : '';

                if (str_contains($firstType, 'int')) {
                    if ($ref->getNumberOfRequiredParameters() <= 2) {
                        AuditService::logSettingsChange((int) auth()->id(), $summary);
                    } else {
                        AuditService::logSettingsChange((int) auth()->id(), 'site_settings', $changedKeys);
                    }
                } elseif (str_contains($firstType, 'array')) {
                    AuditService::logSettingsChange($changedKeys);
                } else {
                    AuditService::logSettingsChange($summary);
                }
                return;
            }

            if (method_exists(AuditService::class, 'log')) {
                AuditService::log('settings_changed', $summary);
                return;
            }
        } catch (\Throwable) {
            // Fall through to AuditLog model logging
        }

        try {
            AuditLog::log('settings_changed', $summary);
        } catch (\Throwable) {
            AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'settings_changed',
                'description' => $summary,
                'ip_address' => request()->ip(),
                'method' => request()->method(),
            ]);
        }
    }

    protected function guessGroup(string $key): string
    {
        $prefixes = [
            'site_' => 'general',
            'logo_' => 'general',
            'favicon_' => 'general',
            'contact_' => 'general',
            'admin_email' => 'general',
            'seo_' => 'seo',
            'currency_' => 'currency',
            'price_' => 'currency',
            'link_' => 'links',
            'alias_' => 'links',
            'banned_' => 'links',
            'disallowed_' => 'links',
            'reserved_aliases' => 'links',
            'mass_' => 'links',
            'referral_' => 'earnings',
            'default_cpm_' => 'earnings',
            'paid_' => 'earnings',
            'block_' => 'earnings',
            'enable_referrals' => 'earnings',
            'click_' => 'earnings',
            'close_' => 'users',
            'email_account_' => 'users',
            'signup_' => 'users',
            'reserved_usernames' => 'users',
            'captcha_' => 'captcha',
            'url_safety_' => 'security',
            'google_safe_' => 'security',
            'phishtank_' => 'security',
            'enable_https_' => 'security',
            'blog_' => 'blog',
            'disqus_' => 'blog',
            'facebook_' => 'social',
            'twitter_' => 'social',
            'instagram_' => 'social',
            'youtube_' => 'social',
            'linkedin_' => 'social',
            'mail_' => 'email',
            'notify_' => 'email',
            'delete_' => 'cron',
            'withdrawals_' => 'withdraw',
            'min_withdrawal_' => 'withdraw',
            'withdraw_' => 'withdraw',
            'bank_transfer_' => 'withdraw',
            'cryptomus_' => 'withdraw',
            'gumroad_' => 'withdraw',
            'front_' => 'integration',
            'member_' => 'integration',
            'footer_' => 'integration',
            'maintenance_' => 'general',
            'display_' => 'general',
            'fake_' => 'general',
            'timezone' => 'general',
            'adblock_' => 'advertising',
            'popup_' => 'advertising',
            'thirdparty_ads_' => 'advertising',
            'content_theme' => 'advertising',
            'wordpress_' => 'wordpress',
            'cache_' => 'performance',
            'queue_' => 'performance',
        ];

        foreach ($prefixes as $prefix => $group) {
            if (str_starts_with($key, $prefix)) {
                return $group;
            }
        }

        return 'general';
    }

    protected function guessType(mixed $value, ?string $key = null): string
    {
        if ($key !== null && in_array($key, $this->booleanFields, true)) {
            return 'boolean';
        }
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_array($value)) {
            return 'json';
        }
        if (is_float($value) || (is_numeric($value) && str_contains((string) $value, '.'))) {
            return 'float';
        }
        if (is_int($value) || (is_string($value) && preg_match('/^-?(0|[1-9]\d*)$/', $value))) {
            return 'number';
        }

        return 'string';
    }

    protected function getPerformanceTab(): Tab
    {
        return Tab::make('Performans')
            ->icon('heroicon-o-bolt')
            ->schema([
                Section::make('Sistem Durumu')
                    ->description('Mevcut önbellek ve kuyruk altyapısı durumu')
                    ->schema([
                        Placeholder::make('cache_driver')
                            ->label('Önbellek Sürücüsü')
                            ->content(fn () => strtoupper((string) config('cache.default'))),
                        Placeholder::make('session_driver')
                            ->label('Oturum Sürücüsü')
                            ->content(fn () => strtoupper((string) config('session.driver'))),
                        Placeholder::make('queue_driver')
                            ->label('Kuyruk Sürücüsü')
                            ->content(fn () => strtoupper((string) config('queue.default'))),
                        Placeholder::make('redis_status')
                            ->label('Redis Durumu')
                            ->content(function () {
                                try {
                                    if (config('cache.default') === 'redis') {
                                        Redis::ping();
                                        return new HtmlString('<span class="text-green-500 font-semibold">✓ Bağlı</span>');
                                    }
                                    return new HtmlString('<span class="text-gray-500">Yapılandırılmadı</span>');
                                } catch (\Exception) {
                                    return new HtmlString('<span class="text-red-500 font-semibold">✗ Bağlantı Yok</span>');
                                }
                            }),
                        Placeholder::make('opcache_status')
                            ->label('OPcache Durumu')
                            ->content(function () {
                                if (function_exists('opcache_get_status')) {
                                    $status = @opcache_get_status(false);
                                    if ($status && !empty($status['opcache_enabled'])) {
                                        $memory = round($status['memory_usage']['used_memory'] / 1024 / 1024, 1);
                                        return new HtmlString("<span class='text-green-500 font-semibold'>✓ Aktif ({$memory}MB kullanımda)</span>");
                                    }
                                }
                                return new HtmlString('<span class="text-yellow-500">Devre Dışı</span>');
                            }),
                        Placeholder::make('php_version')
                            ->label('PHP Sürümü')
                            ->content(fn () => PHP_VERSION),
                    ])->columns(3),
                Section::make('Önbellek Süreleri (TTL)')
                    ->description('Verilerin bellekte tutulma sürelerini yapılandırın')
                    ->schema([
                        TextInput::make('cache_ttl_default')
                            ->label('Varsayılan Önbellek Süresi (sn)')
                            ->numeric()
                            ->default(3600)
                            ->helperText('3600 = 1 saat'),
                        TextInput::make('cache_ttl_leaderboard')
                            ->label('Liderlik Tablosu Önbellek Süresi (sn)')
                            ->numeric()
                            ->default(3600)
                            ->helperText('Sıralama yenilenme aralığı'),
                        TextInput::make('cache_ttl_settings')
                            ->label('Site Ayarları Önbellek Süresi (sn)')
                            ->numeric()
                            ->default(3600)
                            ->helperText('Site ayarlarının önbellekte tutulma süresi'),
                    ])->columns(3),
                Section::make('Kuyruk (Queue) Ayarları')
                    ->description('Arka plan görev işleme yapılandırması')
                    ->schema([
                        Toggle::make('queue_emails')
                            ->label('E-postaları Kuyrukta Gönder')
                            ->default(true)
                            ->helperText('Kullanıcı isteklerini bekletmeden e-postaları arka planda gönderir'),
                        Toggle::make('queue_analytics')
                            ->label('Analitik İşlemeyi Kuyruğa Al')
                            ->default(false)
                            ->disabled()
                            ->dehydrated(true)
                            ->helperText('Yakında — Tıklama analitiklerini arka planda işler'),
                    ])->columns(2),
                Section::make('Önbellek Yönetimi')
                    ->description('Sistem önbelleklerini tek tıkla temizleyin veya optimize edin')
                    ->schema([
                        Actions::make([
                            FormAction::make('clear_app_cache')
                                ->label('Uygulama Önbelleğini Temizle')
                                ->icon('heroicon-o-trash')
                                ->color('danger')
                                ->requiresConfirmation()
                                ->action(function () {
                                    Artisan::call('cache:clear');
                                    Notification::make()
                                        ->title('Uygulama önbelleği temizlendi')
                                        ->success()
                                        ->send();
                                }),
                            FormAction::make('clear_view_cache')
                                ->label('Görünüm (View) Önbelleğini Temizle')
                                ->icon('heroicon-o-eye-slash')
                                ->color('warning')
                                ->requiresConfirmation()
                                ->action(function () {
                                    Artisan::call('view:clear');
                                    Notification::make()
                                        ->title('Görünüm önbelleği temizlendi')
                                        ->success()
                                        ->send();
                                }),
                            FormAction::make('clear_config_cache')
                                ->label('Yapılandırma Önbelleğini Temizle')
                                ->icon('heroicon-o-cog-6-tooth')
                                ->color('warning')
                                ->requiresConfirmation()
                                ->action(function () {
                                    Artisan::call('config:clear');
                                    Notification::make()
                                        ->title('Yapılandırma önbelleği temizlendi')
                                        ->success()
                                        ->send();
                                }),
                            FormAction::make('optimize')
                                ->label('Uygulamayı Optimize Et')
                                ->icon('heroicon-o-rocket-launch')
                                ->color('success')
                                ->requiresConfirmation()
                                ->modalDescription('Daha yüksek performans için yapılandırma, rota ve görünümleri önbelleğe alır.')
                                ->action(function () {
                                    Artisan::call('optimize');
                                    Notification::make()
                                        ->title('Uygulama optimize edildi')
                                        ->success()
                                        ->send();
                                }),
                        ])->fullWidth(),
                    ]),
            ]);
    }
}
