<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordServiceRating;
use App\Models\Page;
use App\Models\Service;
use App\Models\ServiceRating;
use App\Models\Testimonial;
use App\Services\ContentTransformer;
use App\Services\MediaTransformer;
use App\Services\SeoBuilder;
use App\Support\WebDesignContent;
use App\View\PublicPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Services overview (Figma 1306:4174) and the service detail page (1369:4526).
 *
 * Every service's detail page uses the multi-section layout; its sections are
 * edited per service in the admin. The standalone web design service
 * (detail_layout = web-design) is kept off the overview, as in the Figma index.
 */
final class ServiceController extends Controller
{
    public function show(Request $request, string $service): PublicPage
    {
        $record = Service::query()->forDisplay()->whereHas('translations', fn ($query) => $query->where('locale', app()->getLocale())->where('slug', $service)
        )->firstOrFail();
        $props = [
            'service' => [
                ...ContentTransformer::service($record),
                'rating' => ServiceRating::summary($record),
            ],
        ];

        $locale = app()->getLocale();
        $sharedCta = WebDesignContent::sharedCta($locale);
        $content = WebDesignContent::resolve($record->getTranslation('detail_content'), $locale, $sharedCta);
        $audio = $content['audio'];
        $showReviews = $content['reviews']['enabled'];
        $reviews = $showReviews
            ? $record->ratings()->approved()->whereNotNull('message')->latest()->orderByDesc('id')->get()
            : collect();

        return PublicPage::render('Services/WebDesign', [
            ...$props,
            'content' => $content,
            'audioUrl' => filled($audio['file_path']) ? MediaTransformer::url($audio['file_path']) : $audio['url'],
            'portfolio' => $content['projects']['enabled'] ? WebDesignContent::portfolio($content['projects'], $locale) : [],
            'reviews' => $reviews,
            'testimonials' => $showReviews && $reviews->isEmpty()
                ? Testimonial::query()->forDisplay()->limit(2)->get()->map(ContentTransformer::testimonial(...))->all()
                : [],
            'finalCta' => WebDesignContent::finalCta($content['final_cta'], $sharedCta),
            'seo' => SeoBuilder::forService($record, $request->url(), $content),
        ]);
    }

    public function rate(Request $request, string $service, RecordServiceRating $record): RedirectResponse
    {
        $data = $request->validate(['rating' => ['required', 'integer', 'between:1,5']]);
        $model = Service::query()->forDisplay()->whereHas('translations', fn ($query) => $query->where('locale', app()->getLocale())->where('slug', $service)
        )->firstOrFail();

        abort_unless(data_get($model->getTranslation('detail_content'), 'reviews.enabled', true), 404);
        $review = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'brand_name' => ['nullable', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $stored = $record(
            $model,
            (int) $data['rating'],
            $request->ip(),
            $request->userAgent(),
            $review,
        );

        return back()->with('success', __($stored ? 'forms.rating_thanks' : 'forms.rating_duplicate'));
    }

    public function __invoke(Request $request): PublicPage
    {
        $page = Page::query()
            ->key('services')
            ->published()
            ->withContent()
            ->first();

        return PublicPage::render('Services', [
            'heading' => [
                'eyebrow' => (string) $page?->getTranslation('subtitle'),
                'title' => (string) $page?->getTranslation('title'),
                'description' => (string) $page?->getTranslation('description'),
            ],

            'services' => Service::query()
                ->forDisplay()
                ->where(fn ($query) => $query->whereNull('detail_layout')->orWhere('detail_layout', '!=', Service::WEB_DESIGN_LAYOUT))
                ->get()
                ->map(function (Service $service): array {
                    $data = ContentTransformer::service($service);
                    $art = match ($service->image_path) {
                        'services/branding.webp' => ['branding-kit', 'راهنمای هویت بصری و اقلام چاپی سیزده'],
                        'services/content-production.webp', 'services/marketing-design.webp', 'services/social-media-support.webp' => ['identity-direction', 'پوستر با عبارت «Where identity becomes direction»'],
                        default => null,
                    };
                    if ($art !== null) {
                        $data['image'] = [
                            'src' => "/site/images/sizdah/services/{$art[0]}.webp",
                            'alt' => $art[1], 'width' => 604, 'height' => 604,
                        ];
                    }

                    return $data;
                })
                ->all(),

            'sections' => $page === null
                ? []
                : ContentTransformer::sectionMap($page->sections),

            'seo' => SeoBuilder::forPage($page, $request->url()),
        ]);
    }
}
