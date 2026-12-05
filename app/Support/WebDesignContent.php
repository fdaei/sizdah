<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\SectionType;
use App\Models\Page;
use App\Models\Project;
use App\Services\ContentTransformer;
use App\Services\MediaTransformer;
use App\Services\Seo\SectionSeoAnalyzer;
use Illuminate\Database\Eloquent\Builder;

final class WebDesignContent
{
    public const ASSETS = '/site/images/sizdah/services/web-design/';

    public const PROJECT_ART = [
        'zoodex' => 'Zoodex',
        'brand-mark' => 'Brand mark',
        'arian-khodro' => 'Arian Khodro',
    ];

    public static function sharedCta(string $locale): ?array
    {
        $section = Page::query()->key('services')->published()->first()?->sections()
            ->ofType(SectionType::FinalCta)->visible()->with(['translations', 'items.translations'])->first();

        return $section ? ContentTransformer::section($section, $locale) : null;
    }

    public static function resolve(?array $saved, string $locale, ?array $sharedCta = null): array
    {
        $defaults = self::defaults($locale, $sharedCta);

        foreach ($defaults as $key => $section) {
            if (is_array($saved[$key] ?? null)) {
                $defaults[$key] = array_replace($section, $saved[$key]);
            }
        }

        return $defaults;
    }

    private static function defaults(string $locale, ?array $sharedCta): array
    {
        $copy = __('web_design', locale: $locale);
        $contact = route('contact', absolute: false);
        $packagesAnchor = '#web-design-packages';
        $heading = fn (string $title, string $eyebrow = '', string $description = ''): array => [
            'enabled' => true, 'title' => $title, 'eyebrow' => $eyebrow, 'description' => $description,
        ];
        $more = fn (string $url): array => ['link_label' => $copy['view_more'], 'link_url' => $url];

        $comparison = [];
        foreach ($copy['comparison'] as $name => $features) {
            $rows = [];
            foreach ($features as $label => $values) {
                $rows[] = ['label' => $label] + collect($values)->mapWithKeys(fn ($value, $i): array => [
                    'column_'.($i + 1) => match ($value) {
                        true => '✓', false => '—', default => $value
                    },
                ])->all();
            }
            $comparison[] = ['name' => $name, 'rows' => $rows];
        }

        return [
            'hero' => [
                'eyebrow' => $copy['eyebrow'],
                'consultation_label' => $copy['consultation'], 'consultation_url' => $contact,
                'projects_label' => $copy['view_work'], 'projects_url' => '#web-design-projects',
            ],
            'audio' => $heading($copy['listen']) + [
                'file_path' => null, 'url' => config('services.web_design.audio_url'),
            ],
            'overview' => [
                'enabled' => true,
                'entries' => array_map(fn (array $paragraphs): array => [
                    'title' => $copy['overview_title'], 'paragraphs' => $paragraphs,
                ], $copy['overview']),
                'feature_title' => $copy['overview_feature_title'],
                'feature_paragraphs' => $copy['overview'][1] ?? [],
                'image_path' => null, 'image_alt' => $copy['overview_photo_alt'],
            ] + $more($packagesAnchor),
            'packages' => $heading($copy['packages_title'], $copy['packages_eyebrow'], $copy['branding_description']) + [
                'starting_price' => $copy['starting_price'], 'price_unit' => $copy['price_unit'],
                'contact_label' => $copy['consultation'], 'contact_url' => $contact,
                'columns' => array_map(fn (array $package): array => [
                    ...$package, 'description' => $copy['package_audience'],
                ], $copy['packages']),
                'comparison' => $comparison,
            ],
            'projects' => $heading($copy['work_title'], $copy['work_eyebrow'], $copy['branding_description']) + [
                'items' => collect($copy['projects'])->map(fn ($alt, $asset): array => [
                    'asset' => $asset, 'image_path' => null, 'alt' => $alt, 'project_id' => null, 'url' => null,
                ])->values()->all(),
                'link_label' => $copy['view_more'],
            ],
            'offerings' => $heading($copy['offerings_title'], $copy['eyebrow'], $copy['branding_description']) + ['items' => $copy['offerings']],
            'faq' => $heading($copy['faq_title'], $copy['faq_eyebrow'], $copy['faq_description']) + ['items' => $copy['faqs']],
            'reviews' => $heading($copy['reviews_title'], $copy['reviews_eyebrow'], $copy['reviews_description']) + [
                'form_title' => $copy['review_title'], 'form_description' => $copy['review_description'],
                'rating_label' => $copy['rating'], 'name_label' => $copy['name'], 'brand_label' => __('forms.contact.brand', locale: $locale),
                'message_label' => $copy['message'], 'submit_label' => $copy['submit'], 'moderation' => $copy['moderation'],
                'empty_label' => $copy['review_empty'], 'more_label' => $copy['view_reviews'],
            ],
            'final_cta' => [
                'enabled' => $sharedCta !== null,
                'title' => $sharedCta['title'] ?? null, 'eyebrow' => $sharedCta['eyebrow'] ?? null,
                'description' => $sharedCta['description'] ?? null, 'subtitle' => $sharedCta['subtitle'] ?? null,
                'button_label' => $sharedCta['primaryCta']['label'] ?? null,
                'button_url' => $sharedCta['primaryCta']['url'] ?? null,
                'secondary_label' => $sharedCta['secondaryCta']['label'] ?? null,
                'secondary_url' => $sharedCta['secondaryCta']['url'] ?? null,
                'image_path' => null, 'image_alt' => $sharedCta['image']['alt'] ?? null,
            ],
        ];
    }

    public static function finalCta(array $cta, ?array $shared): ?array
    {
        if (! $cta['enabled']) {
            return null;
        }

        return array_replace($shared ?? [], [
            'eyebrow' => $cta['eyebrow'], 'title' => $cta['title'],
            'description' => $cta['description'], 'subtitle' => $cta['subtitle'],
            'primaryCta' => self::cta($cta['button_label'], $cta['button_url'], $shared['primaryCta'] ?? []),
            'secondaryCta' => self::cta($cta['secondary_label'], $cta['secondary_url'], $shared['secondaryCta'] ?? []),
            'image' => MediaTransformer::make($cta['image_path'], $cta['image_alt'])
                ?? (isset($shared['image']) ? array_replace($shared['image'], ['alt' => $cta['image_alt']]) : null),
        ]);
    }

    private static function cta(?string $label, ?string $url, array $shared): ?array
    {
        return filled($label) && filled($url) ? array_replace($shared, ['label' => $label, 'url' => $url]) : null;
    }

    public static function projectImage(array $item): ?string
    {
        if (filled($item['image_path'] ?? null)) {
            return MediaTransformer::url($item['image_path']);
        }

        $asset = $item['asset'] ?? '';

        return isset(self::PROJECT_ART[$asset]) ? self::ASSETS.$asset.'.webp' : null;
    }

    public static function publishedProjects(string $locale): Builder
    {
        return Project::query()->published()->withTranslations($locale)
            ->whereHas('translations', fn ($query) => $query
                ->where('locale', $locale)->whereNotNull('slug')->where('slug', '!=', ''))
            ->orderBy('sort_order')->orderByDesc('published_at')->orderBy('id');
    }

    public static function portfolio(array $section, string $locale): array
    {
        $projects = self::publishedProjects($locale)->get()->keyBy('id');
        $projectsBySlug = $projects->keyBy(fn (Project $project) => $project->slugForLocale($locale));
        $featured = [];
        $featuredIds = [];

        foreach ($section['items'] as $item) {
            $project = null;
            if (filled($item['project_id'] ?? null)) {
                $project = $projects->get($item['project_id']);
            } elseif (filled($item['url'] ?? null)) {
                $project = $projectsBySlug->get(self::legacyProjectSlug($item['url']) ?? '');
            } else {
                $slugs = match ($item['asset'] ?? null) {
                    'zoodex' => ['زودکس', 'zoodex'],
                    'arian-khodro' => ['آریان-خودرو', 'arian-khodro'],
                    default => [],
                };
                $project = $projectsBySlug->only($slugs)->first();
            }

            $image = self::projectImage($item);
            if ($project === null && $image === null) {
                continue;
            }
            if ($project !== null) {
                $featuredIds[] = $project->id;
            }
            $featured[] = [
                'title' => $project?->getTranslation('title', $locale) ?? $item['alt'] ?? '',
                'alt' => $item['alt'] ?? '',
                'image' => $image ?? self::projectCover($project),
                'url' => $project?->url($locale, absolute: false),
                'asset' => $item['asset'] ?? null,
            ];
        }

        return [
            'featured' => $featured,
            'additional' => $projects->except($featuredIds)->map(fn (Project $project): array => [
                'title' => (string) $project->getTranslation('title', $locale),
                'alt' => (string) $project->getTranslation('cover_alt', $locale),
                'image' => self::projectCover($project),
                'url' => $project->url($locale, absolute: false),
                'asset' => null,
            ])->values()->all(),
        ];
    }

    private static function projectCover(?Project $project): ?string
    {
        $path = $project?->cover_path ?: $project?->banner_path;

        return filled($path) ? MediaTransformer::url($path) : null;
    }

    private static function legacyProjectSlug(string $url): ?string
    {
        $parts = parse_url(PublicUrl::withoutLegacyPrefix($url));
        $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        if ($parts === false || (isset($parts['host']) && ! in_array($parts['host'], [$siteHost, 'www.'.$siteHost], true))) {
            return null;
        }

        return preg_match('~^/work/([^/]+)/?$~', rawurldecode($parts['path'] ?? ''), $matches) ? $matches[1] : null;
    }

    /** @return array{0: array, 1: array, 2: ?string} */
    public static function seoInput(string $key, array $section, string $locale, array $translation = []): array
    {
        $t = [
            'focus_keyword' => $section['focus_keyword'] ?? null,
            'title' => $section['title'] ?? null,
            'description' => $section['description'] ?? null,
        ];
        $items = [];
        $image = null;

        switch ($key) {
            case 'hero':
                $t['title'] = $translation['title'] ?? null;
                $t['description'] = $translation['description'] ?? null;
                $t['image_alt'] = $translation['image_alt'] ?? null;
                $t['primary_cta_label'] = $section['consultation_label'] ?? null;
                $t['primary_cta_url'] = $section['consultation_url'] ?? null;
                $t['secondary_cta_label'] = $section['projects_label'] ?? null;
                $t['secondary_cta_url'] = $section['projects_url'] ?? null;
                $image = self::ASSETS.'hero.webp';
                break;
            case 'overview':
                $entries = array_values($section['entries'] ?? []);
                $t['title'] = $entries[0]['title'] ?? $section['feature_title'] ?? null;
                $t['description'] = self::lines($entries[0]['paragraphs'] ?? [], 'paragraph');
                $items = array_map(fn (array $entry) => [
                    'title' => $entry['title'] ?? null, 'description' => self::lines($entry['paragraphs'] ?? [], 'paragraph'),
                ], array_slice($entries, 1));
                $items[] = [
                    'title' => $section['feature_title'] ?? null,
                    'description' => self::lines($section['feature_paragraphs'] ?? [], 'paragraph'),
                ];
                $t['image_alt'] = $section['image_alt'] ?? null;
                $image = SectionSeoAnalyzer::imagePathFromForm($section['image_path'] ?? null) ?? self::ASSETS.'workshop.webp';
                break;
            case 'packages':
                $items = array_map(fn (array $column): array => [
                    'title' => $column['name'] ?? null, 'description' => $column['description'] ?? null,
                ], $section['columns'] ?? []);
                $t['content'] = collect($section['comparison'] ?? [])->pluck('rows')->flatten(1)->pluck('label')->all();
                break;
            case 'projects':
                $projectItems = array_values($section['items'] ?? []);
                $items = array_map(fn (array $item): array => ['title' => $item['alt'] ?? null], $projectItems);
                $first = $projectItems[0] ?? [];
                $t['image_alt'] = $first['alt'] ?? null;
                $image = SectionSeoAnalyzer::imagePathFromForm($first['image_path'] ?? null) ?? self::projectImage(['asset' => $first['asset'] ?? null]);
                break;
            case 'offerings':
                $items = array_map(fn (array $item): array => $item + [
                    'features' => self::lines($item['items'] ?? [], 'item'),
                ], $section['items'] ?? []);
                break;
            case 'faq':
                $items = array_map(fn (array $item): array => [
                    'title' => $item['question'] ?? null, 'description' => $item['answer'] ?? null,
                ], $section['items'] ?? []);
                break;
            case 'final_cta':
                $t['image_alt'] = $section['image_alt'] ?? null;
                $t['primary_cta_label'] = $section['button_label'] ?? null;
                $t['primary_cta_url'] = $section['button_url'] ?? null;
                $t['secondary_cta_label'] = $section['secondary_label'] ?? null;
                $t['secondary_cta_url'] = $section['secondary_url'] ?? null;
                $image = SectionSeoAnalyzer::imagePathFromForm($section['image_path'] ?? null);
                break;
        }

        return [$t, array_map(fn (array $item): array => ['translations' => [$locale => $item]], $items), $image];
    }

    private static function lines(array $values, string $field): array
    {
        return array_values(array_filter(array_map(
            fn ($value) => is_array($value) ? ($value[$field] ?? null) : $value,
            $values,
        ), 'is_string'));
    }

    public static function seoHtml(array $content, string $locale): string
    {
        $html = [];
        foreach ($content as $key => $section) {
            if ($key === 'hero' || ! ($section['enabled'] ?? false)) {
                continue;
            }

            [$t, $items, $image] = self::seoInput($key, $section, $locale);
            $html[] = SectionSeoAnalyzer::html($t, $items, $locale, $image);
        }

        return implode("\n", $html);
    }
}
