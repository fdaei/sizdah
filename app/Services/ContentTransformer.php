<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SectionType;
use App\Models\Client;
use App\Models\Faq;
use App\Models\PageSection;
use App\Models\Post;
use App\Models\Project;
use App\Models\SectionItem;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Services\Content\ArticlePipeline;
use App\Support\ContentTools;
use App\Support\JalaliDate;
use App\Support\Numerals;
use App\Support\RichContent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Maps Eloquent models onto the DTO shapes declared in
 * resources/js/types/index.ts.
 *
 * Kept as one class so the PHP side and the TypeScript side can be diffed
 * against each other in a single place — if a field is added to a type, the
 * compiler error points here.
 *
 * Every method assumes translations are already eager-loaded by the caller's
 * scope (forListing / withFullDetail / forDisplay). Nothing here triggers a
 * query.
 */
final class ContentTransformer
{
    /* ----------------------------------------------------------- projects */

    /**
     * @return array<string, mixed>
     */
    public static function projectSummary(Project $project, string $imageContext = 'project.cover'): array
    {
        return [
            'slug' => $project->slugForLocale(app()->getLocale()),
            'title' => (string) $project->getTranslation('title'),
            'excerpt' => (string) $project->getTranslation('excerpt'),
            'industry' => (string) ($project->industry?->getTranslation('name') ?? ''),
            'industryUrl' => $project->industry !== null && filled($project->industry->getTranslation('slug', app()->getLocale(), false))
                ? $project->industry->url(absolute: false) : null,
            'url' => $project->url(absolute: false),

            // Revealed on card hover — Figma "project detail" variant
            // 553:921 ("hover") adds this badge row over 553:936 ("default").
            'services' => $project->relationLoaded('services')
                ? $project->services
                    ->map(fn (Service $s): string => (string) $s->getTranslation('title'))
                    ->all()
                : [],

            'image' => MediaTransformer::make(
                $project->cover_path,
                $project->getTranslation('cover_alt'),
                $imageContext,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function projectDetail(Project $project): array
    {
        $next = $project->nextProject();
        $challenge = $project->section(SectionType::Challenge);
        $results = $project->section(SectionType::Results);

        return array_merge(self::projectSummary($project), [
            // Rendered as a label on the case-study meta row, so it follows the
            // locale's digit system like any other generated number.
            'year' => $project->year === null ? null : Numerals::localise((string) $project->year),
            'instagram' => $project->instagram_handle,
            'services' => $project->services
                ->map(fn (Service $s): string => (string) $s->getTranslation('title'))
                ->all(),

            'sectionHeadings' => $project->sections->mapWithKeys(fn (PageSection $section): array => [
                $section->type->value => [
                    'title' => $section->getTranslation('title'),
                    'eyebrow' => $section->getTranslation('eyebrow'),
                    'subtitle' => $section->getTranslation('subtitle'),
                    'description' => $section->getTranslation('description'),
                ],
            ])->all(),
            'challenge' => (string) ($challenge?->getTranslation('description') ?: $project->getTranslation('challenge')),
            'challengeImage' => MediaTransformer::make($challenge?->image_path, $challenge?->getTranslation('image_alt')),
            'challengePoints' => (array) ($project->getTranslation('challenge_points') ?? []),

            'goals' => self::cardsFor($project, SectionType::Goals),
            'strategy' => self::cardsFor($project, SectionType::Strategy),
            'deliverables' => self::cardsFor($project, SectionType::Deliverables),

            /*
             | 430:5201 hangs a filter row off the showcase heading, so each
             | image carries the label it filters under. `tag` is nullable —
             | a project with no tagged image renders the plain gallery and the
             | chip row is not drawn at all (see Work/Show.vue).
             */
            'showcase' => $project->images
                ->map(function ($image): ?array {
                    $media = MediaTransformer::make(
                        $image->path,
                        $image->getTranslation('alt'),
                        'project.showcase',
                    );

                    return $media === null ? null : [...$media, 'tag' => $image->tag];
                })
                ->filter()
                ->values()
                ->all(),

            'results' => self::resultsFor($project),
            'resultsSummary' => (string) ($results?->getTranslation('description') ?: $project->getTranslation('results_summary')),

            'beforeAfter' => [
                'before' => MediaTransformer::make(
                    $project->before_image_path,
                    $project->getTranslation('before_alt'),
                    'project.beforeafter',
                ),
                'after' => MediaTransformer::make(
                    $project->after_image_path,
                    $project->getTranslation('after_alt'),
                    'project.beforeafter',
                ),
            ],

            'banner' => MediaTransformer::make(
                $project->banner_path,
                $project->getTranslation('banner_alt') ?: $project->getTranslation('cover_alt'),
                'project.banner',
            ),

            'next' => $next === null ? null : [
                'slug' => $next->slugForLocale(app()->getLocale()),
                'title' => (string) $next->getTranslation('title'),
                'url' => $next->url(absolute: false),
            ],
        ]);
    }

    /* ----------------------------------------------------------- services */

    /**
     * @return array<string, mixed>
     */
    public static function service(Service $service): array
    {
        $alt = (string) $service->getTranslation('image_alt');
        $image = MediaTransformer::make($service->image_path, $alt, 'service');
        if ($image === null && $service->usesWebDesignLayout()) {
            $image = ['src' => Service::WEB_DESIGN_HERO, 'alt' => $alt, 'width' => 679, 'height' => 509];
        }

        return [
            'slug' => (string) $service->getTranslation('slug'),
            'title' => (string) $service->getTranslation('title'),
            'description' => (string) $service->getTranslation('description'),
            'features' => (array) ($service->getTranslation('features') ?? []),
            /*
             | Non-translatable, unlike `slug` — so it is the only stable key a
             | component can match artwork on across en/fa/ar. Home's services
             | band (268:3032) picks each orbit illustration this way.
             */
            'icon' => $service->icon,
            'image' => $image,
        ];
    }

    /* -------------------------------------------------------------- posts */

    /**
     * @return array<string, mixed>
     */
    public static function postSummary(Post $post): array
    {
        return [
            'slug' => $post->slugForLocale(app()->getLocale()),
            'title' => (string) $post->getTranslation('title'),
            'excerpt' => (string) $post->getTranslation('excerpt'),
            'url' => $post->url(absolute: false),

            /*
             | `fa` renders the Jalali calendar (Figma's post-meta strings are
             | "۲۰ اردیبهشت ۱۴۰۳", not a Gregorian Y/m/d) via JalaliDate. Other
             | locales keep the Gregorian display string in their own format
             | (config/locales.php: en "M d, Y" → "May 09, 2024", ar "Y/m/d"),
             | run through Numerals because translatedFormat() localises month
             | names but still emits ASCII digits. The ISO value is
             | deliberately NOT converted either way — it feeds <time
             | datetime> and must stay machine readable (Gregorian).
             */
            'publishedAt' => $post->published_at === null ? '' : (
                app()->getLocale() === 'fa'
                    ? JalaliDate::format($post->published_at)
                    : Numerals::localise($post->published_at->translatedFormat(
                        (string) config('locales.supported.'.app()->getLocale().'.date_format', 'M d, Y'),
                    ))
            ),
            'publishedAtIso' => $post->published_at?->toIso8601String() ?? '',

            // Numeric, so the frontend can pluralise; the locale-formatted
            // string sits beside it for direct rendering.
            'readingTime' => $post->reading_minutes,
            'readingTimeLabel' => Numerals::localiseNumber($post->reading_minutes),
            'category' => $post->category === null ? null : [
                'slug' => (string) $post->category->getTranslation('slug'),
                'name' => (string) $post->category->getTranslation('name'),
            ],
            'image' => MediaTransformer::make(
                $post->cover_path,
                $post->getTranslation('cover_alt'),
                'post.cover',
            ),
            'rating' => self::postRating($post),
        ];
    }

    /**
     * Approved-rating summary, only when the query loaded it
     * (Post::withRatingSummary) and at least one rating exists.
     *
     * @return array{average: float, count: int, label: string}|null
     */
    private static function postRating(Post $post): ?array
    {
        $count = (int) ($post->getAttributes()['rating_count'] ?? 0);

        if ($count === 0) {
            return null;
        }

        $average = round((float) $post->getAttributes()['rating_average'], 1);
        $averageText = Numerals::localise(rtrim(rtrim(number_format($average, 1, '.', ''), '0'), '.'));

        if (in_array(app()->getLocale(), ['fa', 'ar'], true)) {
            $averageText = str_replace('.', '٫', $averageText);
        }

        return [
            'average' => $average,
            'count' => $count,
            'label' => __('blog.rating', [
                'average' => $averageText,
                'count' => Numerals::localiseNumber($count),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function postDetail(Post $post): array
    {
        $locale = app()->getLocale();
        $slug = (string) $post->getTranslation('slug');
        $article = ArticlePipeline::render(
            RichContent::render($post->getTranslation('content')),
            $locale,
            $slug === '' ? null : route('insights.show', ['post' => $slug]),
            $post->toc_enabled,
        );

        return array_merge(self::postSummary($post), [
            // Sent back by the lead-magnet form so the right file is emailed.
            'id' => $post->getKey(),
            'subtitle' => (string) $post->getTranslation('subtitle'),
            // Render-time TOC ids, auto internal links, lazy media (DB untouched).
            'content' => $article['html'],
            'toc' => $article['toc'],
            'tocCollapsed' => (bool) ContentTools::get('toc_collapsed'),
            'image' => MediaTransformer::make(
                $post->cover_path,
                $post->getTranslation('cover_alt'),
                'post.hero',
            ),
            'author' => $post->author === null ? null : [
                'name' => $post->author->name,
                'email' => $post->author->email,
            ],
            'tags' => $post->tags
                ->map(fn ($tag): array => [
                    'slug' => (string) $tag->getTranslation('slug'),
                    'name' => (string) $tag->getTranslation('name'),
                ])
                ->all(),
            'related' => $post->relatedPosts()
                ->map(fn (Post $p): array => self::postSummary($p))
                ->all(),
        ]);
    }

    /* --------------------------------------------------------- components */

    /**
     * @return array<string, mixed>
     */
    public static function teamMember(TeamMember $member): array
    {
        return [
            'name' => (string) $member->getTranslation('name'),
            'role' => (string) $member->getTranslation('role'),
            'image' => MediaTransformer::make(
                $member->photo_path,
                $member->getTranslation('photo_alt'),
                'team',
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function testimonial(Testimonial $testimonial): array
    {
        return [
            'quote' => (string) $testimonial->getTranslation('quote'),
            'name' => (string) $testimonial->getTranslation('author_name'),
            'role' => (string) $testimonial->getTranslation('author_role'),
            'avatar' => MediaTransformer::make(
                $testimonial->avatar_path,
                $testimonial->getTranslation('avatar_alt'),
                'testimonial',
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function faq(Faq $faq): array
    {
        return [
            'question' => (string) $faq->getTranslation('question'),
            'answer' => (string) $faq->getTranslation('answer'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function client(Client $client): array
    {
        $path = $client->logo_path;
        // Missing uploads should use the bundled mark / client name rather
        // than downloading an entire HTML error page for an <img>.
        $hasLogo = filled($path) && (preg_match('#^https?://#i', $path)
            || Storage::disk('public')->exists($path));

        return [
            'name' => (string) $client->getTranslation('name'),
            'logo' => $hasLogo ? MediaTransformer::url($path) : null,
            'url' => $client->website_url,
        ];
    }

    /* ----------------------------------------------------------- sections */

    /**
     * Full section payload including its items.
     *
     * @return array<string, mixed>
     */
    public static function section(PageSection $section, ?string $locale = null): array
    {
        return [
            'type' => $section->type->value,
            'eyebrow' => (string) $section->getTranslation('eyebrow', $locale),
            'title' => (string) $section->getTranslation('title', $locale),
            'subtitle' => (string) $section->getTranslation('subtitle', $locale),
            'description' => (string) $section->getTranslation('description', $locale),
            'content' => in_array($section->type, [SectionType::RichText, SectionType::Story], true)
                ? RichContent::render($section->getTranslation('content', $locale))
                : RichContent::plain($section->getTranslation('content', $locale)),
            'colors' => [
                'eyebrow' => $section->eyebrow_color,
                'title' => $section->title_color,
                'subtitle' => $section->subtitle_color,
                'description' => $section->description_color,
                'content' => $section->content_color,
            ],
            'primaryCta' => self::cta(
                $section->getTranslation('primary_cta_label', $locale),
                $section->getTranslation('primary_cta_url', $locale),
                $section->primary_cta_variant,
                $section->primary_cta_icon,
                $section->primary_cta_icon_position,
            ),
            'secondaryCta' => self::cta(
                $section->getTranslation('secondary_cta_label', $locale),
                $section->getTranslation('secondary_cta_url', $locale),
                $section->secondary_cta_variant,
                $section->secondary_cta_icon,
                $section->secondary_cta_icon_position,
            ),
            'ctaOrder' => $section->cta_order,
            'note' => (string) $section->getTranslation('note', $locale),
            'image' => MediaTransformer::make(
                $section->image_path,
                $section->getTranslation('image_alt', $locale),
                self::imageContextFor($section->type),
            ),
            'items' => $section->items
                ->map(fn (SectionItem $item): array => self::sectionItem($item))
                ->all(),
        ];
    }

    /**
     * Keyed map of every visible section on a page, so a Vue page can read
     * `sections.hero` instead of searching an array.
     *
     * @param  Collection<int, PageSection>  $sections
     * @return array<string, array<string, mixed>>
     */
    public static function sectionMap(Collection $sections): array
    {
        return $sections
            ->mapWithKeys(fn (PageSection $s): array => [
                $s->type->value => self::section($s),
            ])
            ->all();
    }

    /**
     * Generic page-builder blocks of a page, in editor order. Unlike
     * sectionMap() a type may appear any number of times.
     *
     * @return list<array<string, mixed>>
     */
    public static function blocks(Collection $sections): array
    {
        return $sections
            ->filter(fn (PageSection $s): bool => $s->type->isBlock())
            ->sortBy('sort_order')
            ->map(fn (PageSection $s): array => ['id' => $s->getKey()] + self::section($s))
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function sectionItem(SectionItem $item): array
    {
        return [
            'id' => $item->getKey(),
            'value' => (string) $item->getTranslation('value'),
            'label' => (string) $item->getTranslation('label'),
            'suffix' => (string) $item->getTranslation('suffix'),
            'title' => (string) $item->getTranslation('title'),
            'description' => (string) $item->getTranslation('description'),
            'badge' => (string) $item->getTranslation('badge'),
            'features' => (array) ($item->getTranslation('features') ?? []),
            'footer' => (string) $item->getTranslation('footer'),
            'icon' => $item->icon,
            'image' => MediaTransformer::make(
                $item->image_path,
                $item->getTranslation('image_alt'),
                'section',
            ),
        ];
    }

    /* ------------------------------------------------------------ helpers */

    /**
     * CardItem[] — title + description only. Used for goals, strategy,
     * deliverables and the why-us / how-we-think grids.
     *
     * @return array<int, array{title: string, description: string}>
     */
    private static function cardsFor(Project $project, SectionType $type): array
    {
        $section = $project->section($type);

        if ($section === null) {
            return [];
        }

        return $section->items
            ->map(fn (SectionItem $item): array => [
                'title' => (string) $item->getTranslation('title'),
                'description' => (string) $item->getTranslation('description'),
            ])
            ->all();
    }

    /**
     * ResultStat[] — label + value + icon. Figma 336:5374 results row
     * (430:5144); each of the five cream tiles carries its own 32px brand
     * glyph (615:6045…615:6160).
     *
     * `icon` is an artwork key, not a lucide name — the same role
     * `Service::icon` plays for the Home orbit. Work/Show.vue resolves it
     * against resources/images/sizdah/work/result-{key}.svg and simply omits
     * the glyph for an unknown or null key, so untagged content still renders.
     *
     * @return array<int, array{label: string, value: string, icon: string|null}>
     */
    private static function resultsFor(Project $project): array
    {
        $section = $project->section(SectionType::Results);

        if ($section === null) {
            return [];
        }

        return $section->items
            ->map(fn (SectionItem $item): array => [
                'label' => (string) $item->getTranslation('title'),
                'value' => (string) $item->getTranslation('value'),
                'icon' => $item->icon,
            ])
            ->all();
    }

    /**
     * @return array{label: string, url: string}|null
     */
    /**
     * `variant` and `icon` stay null unless an editor overrode them, so the
     * Vue component falls back to the design default for that button slot.
     */
    private static function cta(
        ?string $label,
        ?string $url,
        ?string $variant = null,
        ?string $icon = null,
        ?string $iconPosition = null,
    ): ?array {
        if ($label === null || $label === '') {
            return null;
        }

        return [
            'label' => $label,
            'url' => $url ?? '#',
            'variant' => $variant,
            'icon' => $icon,
            'iconPosition' => $iconPosition,
        ];
    }

    private static function imageContextFor(SectionType $type): string
    {
        return match ($type) {
            SectionType::Hero => 'page.hero',
            SectionType::AboutHero => 'page.about',
            default => 'section',
        };
    }
}
