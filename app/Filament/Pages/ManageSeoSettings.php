<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Http\Controllers\SitemapController;
use App\Models\Setting;
use App\Services\Seo\IndexNow;
use App\Services\Seo\SeoTitle;
use App\Support\SiteSettings;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * Global SEO settings — Yoast "Settings" / Rank Math "Titles & Meta" +
 * "Local SEO" + "Webmaster tools" in one page. Stored in the key/value
 * `settings` table (same shape as ManageSettings), read via SiteSettings.
 */
final class ManageSeoSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static ?string $navigationGroup = 'SEO';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'seo-settings';

    protected static string $view = 'filament.pages.manage-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    /**
     * key => translatable?
     */
    public const KEYS = [
        // General / titles
        'seo_title_separator' => false,
        'seo_title_template' => true,
        'seo_title_template_website' => true,
        'seo_title_template_article' => true,
        'seo_default_title' => true,
        'seo_default_description' => true,
        'seo_default_image' => false,
        'seo_default_twitter_card' => false,
        // Knowledge Graph / Local SEO
        'seo_kg_type' => false,
        'seo_organization_name' => true,
        'seo_kg_alternate_name' => true,
        'seo_kg_logo' => false,
        'seo_kg_business_type' => false,
        'seo_kg_street' => true,
        'seo_kg_locality' => true,
        'seo_kg_region' => true,
        'seo_kg_postal_code' => false,
        'seo_kg_country' => false,
        'seo_kg_lat' => false,
        'seo_kg_lng' => false,
        'seo_kg_phone' => false,
        'seo_kg_email' => false,
        'seo_kg_price_range' => false,
        'seo_kg_area_served' => true,
        'seo_kg_hours' => false,
        'seo_schema_reviews' => false,
        // Webmaster tools
        'seo_verify_google' => false,
        'seo_verify_bing' => false,
        'seo_verify_yandex' => false,
        'seo_verify_baidu' => false,
        'seo_indexnow_enabled' => false,
        // Search appearance / indexing
        'seo_noindex_site' => false,
        'seo_noindex_paginated' => false,
        'seo_noindex_search' => false,
        'seo_noindex_post_category' => false,
        'seo_noindex_post_tag' => false,
        // Breadcrumbs
        'seo_breadcrumbs_enabled' => false,
        'seo_breadcrumb_home' => true,
        // Redirect on slug change
        'seo_slug_redirect' => false,
        'seo_slug_redirect_status' => false,
        // robots.txt + code
        'seo_robots_txt' => false,
        'seo_head_code' => false,
        'seo_body_code' => false,
    ];

    /** Defaults applied when a key has never been saved. */
    private const DEFAULTS = [
        'seo_title_separator' => '—',
        'seo_default_twitter_card' => 'summary_large_image',
        'seo_kg_type' => 'Organization',
        'seo_kg_country' => 'IR',
        'seo_noindex_search' => true,
        'seo_breadcrumbs_enabled' => true,
        'seo_slug_redirect' => true,
        'seo_slug_redirect_status' => '301',
    ];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.groups.SEO');
    }

    public static function getNavigationLabel(): string
    {
        return 'SEO settings';
    }

    public function getTitle(): string
    {
        return 'SEO settings';
    }

    public function mount(): void
    {
        $stored = Setting::query()->whereIn('key', array_keys(self::KEYS))->get()->keyBy('key');
        $data = [];

        foreach (self::KEYS as $key => $translatable) {
            $value = $stored->get($key)?->value;

            if ($translatable) {
                foreach (array_keys(config('locales.supported')) as $locale) {
                    $data[$key][$locale] = is_array($value) ? ($value[$locale] ?? '') : '';
                }
            } else {
                $data[$key] = is_array($value) && array_key_exists('value', $value)
                    ? $value['value']
                    : (self::DEFAULTS[$key] ?? null);
            }
        }

        $this->form->fill($data);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Tabs::make('seo-settings')
                    ->persistTabInQueryString()
                    ->tabs([
                        $this->generalTab(),
                        $this->knowledgeGraphTab(),
                        $this->searchAppearanceTab(),
                        $this->webmasterTab(),
                        $this->robotsTab(),
                        $this->codeTab(),
                    ]),
            ]);
    }

    private function generalTab(): Tabs\Tab
    {
        return Tabs\Tab::make('General')
            ->icon('heroicon-o-adjustments-horizontal')
            ->schema([
                Select::make('seo_title_separator')
                    ->label('Title separator')
                    ->native(false)
                    ->options(array_combine(SeoTitle::SEPARATORS, SeoTitle::SEPARATORS))
                    ->helperText('Used for %sep% in title templates.'),

                ...$this->perLocale('seo_title_template', fn (string $p) => TextInput::make($p)
                    ->label('Default title template')
                    ->placeholder(SeoTitle::DEFAULT_TEMPLATE)
                    ->helperText('Available variables: %title% · %sep% · %sitename% · %tagline% · %page%')),

                ...$this->perLocale('seo_title_template_website', fn (string $p) => TextInput::make($p)
                    ->label('Pages template')
                    ->placeholder('Use the default template')),

                ...$this->perLocale('seo_title_template_article', fn (string $p) => TextInput::make($p)
                    ->label('Posts template')
                    ->placeholder('Use the default template')),

                ...$this->perLocale('seo_default_title', fn (string $p) => TextInput::make($p)
                    ->label('Default title')
                    ->helperText('Used when the content has no title.')
                    ->maxLength(300)),

                ...$this->perLocale('seo_default_description', fn (string $p) => Textarea::make($p)
                    ->label('Default meta description')
                    ->rows(2)
                    ->maxLength(500)),

                Grid::make(2)->schema([
                    FileUpload::make('seo_default_image')
                        ->label('Default OG image')
                        ->image()
                        ->directory('seo')
                        ->disk('public')
                        ->helperText('1200 × 630 pixels. Used when the content has no image.'),

                    Select::make('seo_default_twitter_card')
                        ->label('Default X card')
                        ->native(false)
                        ->options([
                            'summary_large_image' => 'summary_large_image',
                            'summary' => 'summary',
                        ]),
                ]),
            ]);
    }

    private function knowledgeGraphTab(): Tabs\Tab
    {
        $isOrg = fn (Get $get): bool => $get('seo_kg_type') !== 'Person';
        $isLocal = fn (Get $get): bool => $get('seo_kg_type') !== 'Person' && filled($get('seo_kg_business_type'));

        return Tabs\Tab::make('Knowledge Graph & Local SEO')
            ->icon('heroicon-o-building-storefront')
            ->schema([
                Select::make('seo_kg_type')
                    ->label('Organization or Person')
                    ->native(false)
                    ->live()
                    ->options(['Organization' => 'Organization', 'Person' => 'Person']),

                ...$this->perLocale('seo_organization_name', fn (string $p) => TextInput::make($p)
                    ->label('Name')
                    ->maxLength(300)),

                ...$this->perLocale('seo_kg_alternate_name', fn (string $p) => TextInput::make($p)
                    ->label('Alternate name')
                    ->helperText('For example, the English name or brand abbreviation.')
                    ->maxLength(300)),

                FileUpload::make('seo_kg_logo')
                    ->label('Logo')
                    ->image()
                    ->directory('seo')
                    ->disk('public')
                    ->helperText('Use a square image of at least 112 × 112 pixels. Leave blank to use the 512-pixel site icon.')
                    ->visible($isOrg),

                Select::make('seo_kg_business_type')
                    ->label('Local business type')
                    ->native(false)
                    ->placeholder('Disable local SEO')
                    ->live()
                    ->visible($isOrg)
                    ->options([
                        'ProfessionalService' => 'ProfessionalService',
                        'LocalBusiness' => 'LocalBusiness',
                        'MarketingAgency' => 'Marketing agency (proposed Schema.org type)',
                    ]),

                Grid::make(2)->visible($isLocal)->schema([
                    ...$this->perLocale('seo_kg_street', fn (string $p) => TextInput::make($p)->label('Street address')),
                    ...$this->perLocale('seo_kg_locality', fn (string $p) => TextInput::make($p)->label('City')->placeholder('Kerman')),
                    ...$this->perLocale('seo_kg_region', fn (string $p) => TextInput::make($p)->label('Region')->placeholder('Kerman')),
                    TextInput::make('seo_kg_postal_code')->label('Postal code')->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('seo_kg_country')->label('Country code')->maxLength(2)->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('seo_kg_lat')->label('Latitude')->numeric()->extraInputAttributes(['dir' => 'ltr'])
                        ->rule('between:-90,90'),
                    TextInput::make('seo_kg_lng')->label('Longitude')->numeric()->extraInputAttributes(['dir' => 'ltr'])
                        ->rule('between:-180,180'),
                    TextInput::make('seo_kg_phone')->label('Phone')->tel()->extraInputAttributes(['dir' => 'ltr'])
                        ->placeholder('+98 34 ...'),
                    TextInput::make('seo_kg_email')->label('Email')->email()->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('seo_kg_price_range')->label('Price range')->placeholder('$$')->maxLength(10),
                    ...$this->perLocale('seo_kg_area_served', fn (string $p) => TextInput::make($p)->label('Area served')->placeholder('Iran')),
                ]),

                Repeater::make('seo_kg_hours')
                    ->label('Opening hours')
                    ->visible($isLocal)
                    ->addActionLabel('Add hours')
                    ->columns(3)
                    ->defaultItems(0)
                    ->schema([
                        CheckboxList::make('days')
                            ->label('Days')
                            ->columns(4)
                            ->columnSpanFull()
                            ->required()
                            ->options([
                                'Saturday' => 'Saturday', 'Sunday' => 'Sunday', 'Monday' => 'Monday', 'Tuesday' => 'Tuesday',
                                'Wednesday' => 'Wednesday', 'Thursday' => 'Thursday', 'Friday' => 'Friday',
                            ]),
                        TimePicker::make('opens')->label('Opens at')->seconds(false)->required(),
                        TimePicker::make('closes')->label('Closes at')->seconds(false)->required(),
                    ]),

                Toggle::make('seo_schema_reviews')
                    ->label('Testimonials as Review schema')
                    ->helperText('Off by default. Google does not show stars for self-serving organization reviews. Testimonials have no numeric rating, so no AggregateRating is generated.'),

                Placeholder::make('kg_same_as')
                    ->label('sameAs')
                    ->content(new HtmlString('Uses entries from Social media links.')),
            ]);
    }

    private function searchAppearanceTab(): Tabs\Tab
    {
        return Tabs\Tab::make('Search appearance')
            ->icon('heroicon-o-eye')
            ->schema([
                Toggle::make('seo_noindex_site')
                    ->label('Discourage search engines')
                    ->helperText(new HtmlString('<b style="color:#dc2626">Use on staging only.</b> This sets all pages to noindex and is enabled automatically when APP_ENV=staging.')),

                Toggle::make('seo_noindex_search')->label('Set internal search results to noindex'),
                Toggle::make('seo_noindex_paginated')->label('Set archive pages 2 and later to noindex')
                    ->helperText('Leave off to keep subsequent pages indexable with their own canonical URLs.'),
                Toggle::make('seo_noindex_post_category')->label('Set article categories to noindex'),
                Toggle::make('seo_noindex_post_tag')->label('Set article tags to noindex'),

                Toggle::make('seo_breadcrumbs_enabled')
                    ->label('Breadcrumbs')
                    ->helperText('Show breadcrumbs above all pages except Home and include BreadcrumbList in structured data.')
                    ->live(),
                ...$this->perLocale('seo_breadcrumb_home', fn (string $p) => TextInput::make($p)
                    ->label('Breadcrumb home label')
                    ->placeholder(__('seo.breadcrumbs.home'))),

                Toggle::make('seo_slug_redirect')
                    ->label('Redirect on slug change')
                    ->helperText('Redirect the old URL when an article, project, service, category, or tag slug changes.')
                    ->live(),
                Select::make('seo_slug_redirect_status')
                    ->label('Status code')
                    ->options([
                        '301' => '301 — Permanent (recommended)',
                        '302' => '302 — Temporary',
                        '303' => '303 — See Other',
                        '307' => '307 — Temporary, preserves method',
                        '308' => '308 — Permanent, preserves method',
                    ])
                    ->native(false)
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get): bool => (bool) $get('seo_slug_redirect')),
            ]);
    }

    private function webmasterTab(): Tabs\Tab
    {
        $code = fn (string $key, string $label, string $meta): TextInput => TextInput::make($key)
            ->label($label)
            ->extraInputAttributes(['dir' => 'ltr'])
            ->helperText("Enter the content value of the {$meta}, or paste the full tag to extract it automatically.")
            ->dehydrateStateUsing(fn (?string $state): ?string => self::extractContent($state));

        return Tabs\Tab::make('Webmaster tools')
            ->icon('heroicon-o-check-badge')
            ->schema([
                $code('seo_verify_google', 'Google Search Console', 'google-site-verification'),
                $code('seo_verify_bing', 'Bing Webmaster Tools', 'msvalidate.01'),
                $code('seo_verify_yandex', 'Yandex Webmaster', 'yandex-verification'),
                $code('seo_verify_baidu', 'Baidu Webmaster', 'baidu-site-verification'),

                Toggle::make('seo_indexnow_enabled')
                    ->label('Notify Bing and Yandex when content is published')
                    ->live()
                    ->helperText(fn (): HtmlString => new HtmlString(
                        'The key is generated automatically and available at <span dir="ltr"><a href="'.e(url('/'.IndexNow::ensureKey().'.txt')).'" target="_blank" style="text-decoration:underline">'.e(IndexNow::ensureKey()).'.txt</a></span>. Use the sitemap for Google.'
                    )),
            ]);
    }

    private function robotsTab(): Tabs\Tab
    {
        return Tabs\Tab::make('Customize robots.txt')
            ->icon('heroicon-o-document-text')
            ->schema([
                Textarea::make('seo_robots_txt')
                    ->label('robots.txt contents')
                    ->rows(12)
                    ->placeholder(SitemapController::DEFAULT_ROBOTS_RULES)
                    ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family: ui-monospace, monospace'])
                    ->helperText(new HtmlString('Leave blank to use the default. The <code>Sitemap:</code> line is appended automatically. <a href="/robots.txt" target="_blank" style="text-decoration:underline">View current robots.txt</a>')),
            ]);
    }

    private function codeTab(): Tabs\Tab
    {
        return Tabs\Tab::make('Custom code')
            ->icon('heroicon-o-code-bracket-square')
            ->schema([
                Placeholder::make('code_warning')->hiddenLabel()->content(new HtmlString(
                    '<span style="color:#dc2626">Code entered here runs as written on every page. Add code from trusted tools only. Google Analytics and Tag Manager are configured in .env.</span>'
                )),
                Textarea::make('seo_head_code')
                    ->label('Header code')
                    ->rows(6)
                    ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family: ui-monospace, monospace']),
                Textarea::make('seo_body_code')
                    ->label('Footer code')
                    ->rows(6)
                    ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family: ui-monospace, monospace']),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        DB::transaction(function () use ($state): void {
            $stored = Setting::query()->whereIn('key', array_keys(self::KEYS))->get()->keyBy('key');
            foreach (self::KEYS as $key => $translatable) {
                $old = $stored->get($key)?->value;
                $value = $translatable
                    ? array_replace(is_array($old) ? $old : [], $state[$key] ?? [])
                    : ['value' => array_key_exists($key, $state) ? $state[$key] : ($old['value'] ?? null)];
                Setting::updateOrCreate(
                    ['key' => $key],
                    [
                        'group' => 'seo',
                        'value' => $value,
                        'is_translatable' => $translatable,
                    ],
                );
            }
        });

        SiteSettings::flush();

        Notification::make()->success()->title('SEO settings saved')->send();
    }

    /** @return array<int, Action> */
    protected function getFormActions(): array
    {
        return [Action::make('save')->label('Save changes')->submit('save')];
    }

    /**
     * One field per supported locale (no tab chrome while only one locale is live).
     *
     * @param  Closure(string): Component  $make
     * @return list<Component>
     */
    private function perLocale(string $key, Closure $make): array
    {
        $locales = config('locales.supported');

        return collect($locales)->map(function (array $cfg, string $locale) use ($key, $make, $locales): Component {
            $field = $make("{$key}.{$locale}")->extraInputAttributes(['dir' => $cfg['direction'], 'lang' => $cfg['html_lang']]);

            return count($locales) > 1 ? $field->label($field->getLabel().' — '.$cfg['name']) : $field;
        })->values()->all();
    }

    /** Accept a full <meta ... content="X"> tag or a bare code. */
    public static function extractContent(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', $value, $m)) {
            return trim($m[1]);
        }

        return preg_replace('/[^A-Za-z0-9_\-=.]/', '', $value) ?: null;
    }
}
