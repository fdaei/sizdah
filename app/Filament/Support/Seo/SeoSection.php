<?php

declare(strict_types=1);

namespace App\Filament\Support\Seo;

use App\Enums\SchemaArticleType;
use App\Enums\SchemaPageType;
use App\Filament\Pages\SeoGuide;
use App\Models\SeoMeta;
use App\Services\Seo\OgImageCheck;
use App\Services\Seo\SeoAnalyzer;
use App\Services\Seo\SeoTitle;
use App\Support\Preview;
use App\Support\SiteSettings;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The Yoast-style SEO meta box, added to every content resource:
 *
 *   SEO · Readability · Social · Schema · Advanced
 *
 * Fields are stored under `seo.{locale}.*` (persisted by HandlesTranslations
 * into seo_meta). The slug lives here too — Yoast edits it in the snippet
 * editor — but keeps its `translations.{locale}.{slugField}` state path, so
 * the title→slug auto-fill and translation persistence are unchanged.
 *
 * Analysis is computed server-side by SeoAnalyzer on each Livewire round
 * trip (SEO fields are live), so the panel and the stored table score can
 * never disagree.
 */
final class SeoSection
{
    public static function make(SeoContext $ctx): Component
    {
        $locales = config('locales.supported');

        $perLocale = fn (string $locale): array => [self::innerTabs($ctx, $locale)];

        $body = count($locales) > 1
            ? [Tabs::make('seo-locales')->tabs(collect($locales)->map(
                fn (array $cfg, string $locale): Tabs\Tab => Tabs\Tab::make($cfg['name'])
                    ->schema($perLocale($locale)),
            )->values()->all())]
            : $perLocale((string) array_key_first($locales));

        return Section::make('Yoast SEO')
            ->description(new HtmlString(
                'Page metadata, SEO and readability analysis, social previews, schema, and indexing settings. '
                .'<a href="'.e(SeoGuide::getUrl()).'" target="_blank" style="text-decoration:underline">SEO guide</a>'
            ))
            ->icon('heroicon-o-magnifying-glass-circle')
            ->collapsible()
            ->columnSpanFull()
            ->schema($body);
    }

    private static function innerTabs(SeoContext $ctx, string $locale): Tabs
    {
        $dir = config("locales.supported.{$locale}.direction");

        return Tabs::make("seo-{$locale}")
            ->extraAttributes(['data-content-direction' => $dir])
            ->tabs([
                Tabs\Tab::make('SEO')
                    ->icon('heroicon-o-magnifying-glass')
                    ->badge(fn (Get $get, ?Model $record): string => (string) self::analysis($ctx, $get, $locale, $record)['seo']['score'])
                    ->badgeColor(fn (Get $get, ?Model $record): string => self::color(self::analysis($ctx, $get, $locale, $record)['seo']['score']))
                    ->schema(self::seoTab($ctx, $locale)),

                Tabs\Tab::make('Readability')
                    ->icon('heroicon-o-book-open')
                    ->badge(fn (Get $get, ?Model $record): string => (string) self::analysis($ctx, $get, $locale, $record)['readability']['score'])
                    ->badgeColor(fn (Get $get, ?Model $record): string => self::color(self::analysis($ctx, $get, $locale, $record)['readability']['score']))
                    ->schema([
                        Placeholder::make("seo_readability_{$locale}")
                            ->hiddenLabel()
                            ->content(fn (Get $get, ?Model $record): HtmlString => self::panel(
                                self::analysis($ctx, $get, $locale, $record)['readability'],
                                'Readability analysis',
                            )),
                    ]),

                Tabs\Tab::make('Social')
                    ->icon('heroicon-o-share')
                    ->schema(self::socialTab($ctx, $locale)),

                Tabs\Tab::make('Schema')
                    ->icon('heroicon-o-code-bracket')
                    ->schema(self::schemaTab($ctx, $locale)),

                Tabs\Tab::make('Advanced')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema(self::advancedTab($locale)),
            ]);
    }

    /** @return list<Component> */
    private static function seoTab(SeoContext $ctx, string $locale): array
    {
        $p = "seo.{$locale}";
        $required = $locale === config('locales.fallback');

        return [
            Placeholder::make("seo_serp_{$locale}")
                ->label('Google preview')
                ->content(fn (Get $get, ?Model $record): HtmlString => new HtmlString(view('filament.seo.serp-preview', [
                    'title' => $ctx->title((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                    'description' => $ctx->description((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                    'url' => self::previewUrl($ctx, $get, $locale),
                    'dir' => config("locales.supported.{$locale}.direction"),
                ])->render())),

            TextInput::make("{$p}.title")
                ->label('SEO title')
                ->placeholder(SeoTitle::DEFAULT_TEMPLATE)
                ->helperText('Leave blank to use the default template. Available variables: %title% · %sep% · %sitename% · %tagline% · %page%')
                ->maxLength(250)
                ->live(debounce: 500),

            ...($ctx->slugField === null ? [] : [
                TextInput::make("translations.{$locale}.{$ctx->slugField}")
                    ->label('Slug')
                    ->prefix(self::urlPrefix($ctx))
                    ->required($required)
                    ->maxLength($ctx->slugMaxLength)
                    ->live(onBlur: true)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state === null ? null : self::cleanSlug($state))
                    ->rule(fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($ctx, $locale, $record): void {
                        if ($ctx->slugTable === null || blank($value)) {
                            return;
                        }
                        if (self::cleanSlug((string) $value) === '') {
                            $fail('The slug must contain at least one letter or number.');

                            return;
                        }
                        $taken = DB::table($ctx->slugTable)
                            ->where('locale', $locale)
                            ->where($ctx->slugField, self::cleanSlug((string) $value))
                            ->when($record?->exists, fn ($q) => $q->where($ctx->slugForeignKey, '!=', $record->getKey()))
                            ->exists();
                        if ($taken) {
                            $fail('This slug is already in use.');
                        }
                    })
                    ->helperText('Persian letters are allowed. Spaces become hyphens.'),
            ]),

            Textarea::make("{$p}.description")
                ->label('Meta description')
                ->rows(3)
                ->maxLength(500)
                ->live(debounce: 500)
                ->helperText('Recommended: 120–156 characters.'),

            Grid::make(2)->schema([
                TextInput::make("{$p}.focus_keyword")
                    ->label('Focus keyphrase')
                    ->maxLength(191)
                    ->live(debounce: 500),

                TagsInput::make("{$p}.secondary_keywords")
                    ->label('Related keyphrases')
                    ->placeholder('Type a keyphrase and press Enter')
                    ->live(),
            ]),

            Toggle::make("{$p}.cornerstone")
                ->label('Cornerstone content')
                ->helperText('Mark a major, comprehensive page to apply a stricter text length check.')
                ->live(),

            Placeholder::make("seo_analysis_{$locale}")
                ->hiddenLabel()
                ->content(fn (Get $get, ?Model $record): HtmlString => self::panel(
                    self::analysis($ctx, $get, $locale, $record)['seo'],
                    'SEO analysis',
                )),
        ];
    }

    /** @return list<Component> */
    private static function socialTab(SeoContext $ctx, string $locale): array
    {
        $p = "seo.{$locale}";

        $image = fn (string $name, string $label): FileUpload => FileUpload::make("{$p}.{$name}")
            ->label($label)
            ->image()
            ->imageEditor()
            ->disk('public')
            ->directory('seo')
            ->maxSize(5 * 1024)
            ->live()
            ->helperText(fn (mixed $state): HtmlString => new HtmlString(
                e(OgImageCheck::warning(...OgImageCheck::dimensions(self::uploadPath($state))) ?? 'Recommended size: 1200 × 630 pixels.')
            ));

        $preview = fn (string $network): Placeholder => Placeholder::make("seo_{$network}_preview_{$locale}")
            ->label('Preview')
            ->content(fn (Get $get, ?Model $record): HtmlString => new HtmlString(view('filament.seo.social-preview', [
                'network' => $network,
                'title' => $get("{$p}.{$network}_title") ?: ($network === 'twitter' ? $get("{$p}.og_title") : null)
                    ?: $ctx->title((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                'description' => $get("{$p}.{$network}_description") ?: ($network === 'twitter' ? $get("{$p}.og_description") : null)
                    ?: $ctx->description((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                'image' => self::previewImage($ctx, $get, $locale, $network),
                'host' => parse_url((string) config('app.url'), PHP_URL_HOST),
                'card' => $get("{$p}.twitter_card") ?: (self::previewImage($ctx, $get, $locale, 'og') ? SiteSettings::get('seo_default_twitter_card', null, 'summary_large_image') : 'summary'),
                'dir' => config("locales.supported.{$locale}.direction"),
            ])->render()));

        return [
            Fieldset::make('Facebook / Open Graph')->columns(1)->schema([
                $preview('og'),
                TextInput::make("{$p}.og_title")->label('Facebook title')->maxLength(250)->live(debounce: 500),
                Textarea::make("{$p}.og_description")->label('Facebook description')->rows(2)->maxLength(500)->live(debounce: 500),
                $image('og_image', 'Facebook image'),
                Placeholder::make("seo_messenger_preview_{$locale}")
                    ->label('LinkedIn, Telegram, and WhatsApp previews')
                    ->content(fn (Get $get, ?Model $record): HtmlString => new HtmlString(view('filament.seo.messenger-preview', [
                        'title' => $get("{$p}.og_title")
                            ?: $ctx->title((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                        'description' => $get("{$p}.og_description") ?: $ctx->description((array) $get("translations.{$locale}"), (array) $get($p), $locale, $record),
                        'image' => self::previewImage($ctx, $get, $locale, 'og'),
                        'host' => parse_url((string) config('app.url'), PHP_URL_HOST),
                        'dir' => config("locales.supported.{$locale}.direction"),
                    ])->render())),
                Select::make("{$p}.og_type")->label('og:type')->native(false)
                    ->placeholder($ctx->isArticle ? 'article (default)' : 'website (default)')
                    ->options(['website' => 'website', 'article' => 'article', 'profile' => 'profile']),
            ]),
            Fieldset::make('X / Twitter')->columns(1)->schema([
                $preview('twitter'),
                TextInput::make("{$p}.twitter_title")->label('X title')->maxLength(250)->live(debounce: 500)
                    ->helperText('Use the Facebook title'),
                Textarea::make("{$p}.twitter_description")->label('X description')->rows(2)->maxLength(500)->live(debounce: 500),
                $image('twitter_image', 'X image'),
                Select::make("{$p}.twitter_card")->label('Card type')->native(false)->live()
                    ->placeholder('summary_large_image (default)')
                    ->options(['summary_large_image' => 'summary_large_image', 'summary' => 'summary']),
            ]),
        ];
    }

    /** @return list<Component> */
    private static function schemaTab(SeoContext $ctx, string $locale): array
    {
        $p = "seo.{$locale}";

        return [
            Select::make("{$p}.schema_type")
                ->label('Page type')
                ->native(false)
                ->placeholder("Default ({$ctx->defaultPageType})")
                ->options(SchemaPageType::options())
                ->live(),

            ...($ctx->isArticle ? [
                Select::make("{$p}.article_type")
                    ->label('Article type')
                    ->native(false)
                    ->placeholder('BlogPosting')
                    ->options(SchemaArticleType::options())
                    ->live(),
            ] : []),

            Fieldset::make('Schema fields')
                ->columns(2)
                ->schema([
                    TextInput::make("{$p}.schema_data.headline")->label('headline')->maxLength(110)
                        ->visible($ctx->isArticle),
                    TextInput::make("{$p}.schema_data.service_type")->label('serviceType')
                        ->visible(fn (Get $get): bool => $ctx->defaultPageType === 'Service' || $get("{$p}.schema_type") === 'Service'),
                    TextInput::make("{$p}.schema_data.area_served")->label('areaServed')
                        ->placeholder('Iran')
                        ->visible(fn (Get $get): bool => $ctx->defaultPageType === 'Service' || $get("{$p}.schema_type") === 'Service'),
                    TextInput::make("{$p}.schema_data.about")->label('about'),
                    TextInput::make("{$p}.schema_data.keywords")->label('keywords')
                        ->helperText('Uses the focus and related keyphrases when left blank.'),
                ]),

            Select::make("{$p}.schema_data.mode")
                ->label('Schema output')
                ->native(false)
                ->placeholder('Automatic and custom (default)')
                ->options([
                    'auto' => 'Auto',
                    'replace' => 'Replace with custom',
                    'off' => 'Off',
                ]),

            Textarea::make("{$p}.custom_schema")
                ->label('Custom JSON-LD')
                ->rows(8)
                ->extraInputAttributes(['dir' => 'ltr', 'style' => 'font-family: ui-monospace, monospace'])
                ->helperText('Enter a JSON-LD object or array without a <script> tag. It is added to the page’s @graph.')
                ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                    if (blank($value)) {
                        return;
                    }
                    $decoded = json_decode((string) $value, true);
                    if (! is_array($decoded)) {
                        $fail('Invalid JSON: '.json_last_error_msg());
                    }
                }),
        ];
    }

    /** @return list<Component> */
    private static function advancedTab(string $locale): array
    {
        $p = "seo.{$locale}";

        return [
            Grid::make(2)->schema([
                Select::make("{$p}.robots_index")
                    ->label('Allow search engines to show this in search results?')
                    ->native(false)
                    ->placeholder('Default')
                    ->options([1 => 'Yes (index)', 0 => 'No (noindex)']),
                Select::make("{$p}.robots_follow")
                    ->label('Should search engines follow links?')
                    ->native(false)
                    ->placeholder('follow')
                    ->options([1 => 'Yes (follow)', 0 => 'No (nofollow)']),
            ]),

            CheckboxList::make("{$p}.robots_advanced.flags")
                ->label('Meta robots advanced')
                ->columns(3)
                ->options([
                    'noarchive' => 'No Archive',
                    'nosnippet' => 'No Snippet',
                    'noimageindex' => 'No Image Index',
                ]),

            Grid::make(3)->schema([
                TextInput::make("{$p}.robots_advanced.max_snippet")->label('max-snippet')->numeric()->minValue(-1)
                    ->placeholder('-1'),
                Select::make("{$p}.robots_advanced.max_image_preview")->label('max-image-preview')->native(false)
                    ->placeholder('large')
                    ->options(['none' => 'none', 'standard' => 'standard', 'large' => 'large']),
                TextInput::make("{$p}.robots_advanced.max_video_preview")->label('max-video-preview')->numeric()->minValue(-1)
                    ->placeholder('-1'),
            ]),

            TextInput::make("{$p}.canonical_url")
                ->label('Canonical URL')
                ->url()
                ->maxLength(500)
                ->extraInputAttributes(['dir' => 'ltr'])
                ->helperText('Uses the current page URL when left blank.'),

            TextInput::make("{$p}.breadcrumb_title")
                ->label('Breadcrumbs title')
                ->maxLength(191),

            Fieldset::make('Sitemap')->columns(3)->schema([
                Toggle::make("{$p}.exclude_from_sitemap")->label('Exclude from sitemap'),
                Select::make("{$p}.sitemap_priority")->label('Priority')->native(false)->placeholder('Automatic')
                    ->options(collect(range(10, 0))->mapWithKeys(fn (int $i): array => [(string) ($i / 10) => number_format($i / 10, 1)])->all()),
                Select::make("{$p}.sitemap_changefreq")->label('Change frequency')->native(false)->placeholder('Automatic')
                    ->options(array_combine($f = ['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'], $f)),
            ]),
        ];
    }

    // ── helpers ─────────────────────────────────────────────────────────

    /** Memoised per request+state so badge, colour and panel share one run. */
    private static function analysis(SeoContext $ctx, Get $get, string $locale, ?Model $record): array
    {
        static $memo = [];

        $translation = (array) $get("translations.{$locale}");
        $seo = (array) $get("seo.{$locale}");
        // Livewire's temporary uploads can be present in the form state before saving.
        // JSON handles those objects without invoking their forbidden PHP serialization.
        $key = md5(json_encode([$translation, $seo, $locale, $record?->getMorphClass(), $record?->getKey()], JSON_THROW_ON_ERROR));

        return $memo[$key] ??= SeoAnalyzer::analyze($ctx->analysisInput($translation, $seo, $locale, $record));
    }

    private static function panel(array $result, string $heading): HtmlString
    {
        return new HtmlString(view('filament.seo.analysis-panel', [
            'heading' => $heading,
            'score' => $result['score'],
            'checks' => $result['checks'],
        ])->render());
    }

    public static function color(?int $score): string
    {
        return match (SeoMeta::rating($score)) {
            'good' => 'success',
            'ok' => 'warning',
            'bad' => 'danger',
            default => 'gray',
        };
    }

    private static function urlPrefix(SeoContext $ctx): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'sizdahmarketing.com';

        return $host.'/'.($ctx->pathPrefix ? trim($ctx->pathPrefix, '/').'/' : '');
    }

    private static function previewUrl(SeoContext $ctx, Get $get, string $locale): string
    {
        if ($ctx->slugField === null && filled($get('key'))) {
            $pageUrl = Preview::pageUrl((string) $get('key'));
            if ($pageUrl !== null) {
                return preg_replace('~^https?://~i', '', $pageUrl) ?? $pageUrl;
            }
        }

        $slug = $ctx->slugField ? (string) $get("translations.{$locale}.{$ctx->slugField}") : '';

        return rtrim(self::urlPrefix($ctx).$slug, '/');
    }

    /** Persian-safe slug: keep letters/digits of any script, hyphenate the rest. */
    public static function cleanSlug(string $value): string
    {
        $value = strtr(trim($value), ['ي' => 'ی', 'ك' => 'ک', "\u{200C}" => '-']);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', '-', $value) ?? $value;

        return mb_strtolower(trim($value, '-'));
    }

    private static function uploadPath(mixed $state): ?string
    {
        if (is_array($state)) {
            $state = reset($state);
        }
        if ($state instanceof TemporaryUploadedFile) {
            return $state->getRealPath() ?: null;
        }

        return is_string($state) && $state !== '' ? Storage::disk('public')->path($state) : null;
    }

    private static function uploadUrl(mixed $state): ?string
    {
        if (is_array($state)) {
            $state = reset($state);
        }
        if ($state instanceof TemporaryUploadedFile) {
            return $state->isPreviewable() ? $state->temporaryUrl() : null;
        }

        return is_string($state) && $state !== '' ? Storage::disk('public')->url($state) : null;
    }

    private static function previewImage(SeoContext $ctx, Get $get, string $locale, string $network): ?string
    {
        $p = "seo.{$locale}";
        $state = ($network === 'twitter' ? $get("{$p}.twitter_image") : null)
            ?: $get("{$p}.og_image")
            ?: ($ctx->imageField ? $get($ctx->imageField) : null);

        return self::uploadUrl($state) ?: self::uploadUrl(SiteSettings::get('seo_default_image', $locale));
    }
}
