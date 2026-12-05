<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AdminLocaleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadMagnetDownloadController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SitemapController;
use App\Services\Seo\IndexNow;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
|
| Public content is served in Persian from the root, without a locale prefix.
|
| Figma node IDs below are the LIVE ones, re-read 2026-08-21. The IDs that
| used to sit here (1419:*, 1362:*, 908:1576, …) belong to a two-page version
| of the file that no longer exists — docs/TRACEABILITY.md and
| docs/FIGMA-AUDIT.md still cite that generation and are stale. The current
| map is .figma-sync/MANIFEST.md.
|
*/

$localePattern = implode('|', array_keys(config('locales.supported')));

Route::get('admin/language/{locale}', AdminLocaleController::class)
    ->middleware('auth')
    ->whereIn('locale', config('locales.admin'))
    ->name('admin.locale');

// SEO endpoints — not locale-prefixed.
Route::get('robots.txt', [SitemapController::class, 'robots'])->name('robots');
// IndexNow key verification file (SEO settings -> IndexNow).
Route::get('{indexNowKey}.txt', function (string $indexNowKey) {
    abort_unless(IndexNow::key() === $indexNowKey, 404);

    return response($indexNowKey, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->where('indexNowKey', '[a-f0-9]{32}')->name('indexnow.key');
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('sitemap.xsl', [SitemapController::class, 'stylesheet'])->name('sitemap.xsl');
Route::get('sitemap-{type}-{page}.xml', [SitemapController::class, 'type'])
    ->where(['type' => 'pages|services|projects|posts|categories|tags|industries', 'page' => '[1-9][0-9]*'])
    ->name('sitemap.type');
Route::get('sitemap-{locale}.xml', [SitemapController::class, 'legacyLocale'])
    ->where('locale', $localePattern)
    ->name('sitemap.locale');

Route::middleware(['locale', 'preview'])
    ->group(function (): void {

        // 1 — Home                       Figma 268:2962 (canonical dark)
        Route::get('/', HomeController::class)->name('home');

        // 2 — Projects listing           Figma 222:1989
        Route::get('work', [ProjectController::class, 'index'])->name('work.index');
        Route::get('work/industry/{industry}', [ProjectController::class, 'industry'])->name('work.industry');

        // 3 — Single project             Figma 336:5374 ("case study")
        Route::get('work/{project}', [ProjectController::class, 'show'])->name('work.show');

        // 4 — Services                   Figma 1306:4174 (index), 1369:4526 (web design)
        Route::get('services', ServiceController::class)->name('services');
        Route::get('services/{service}', [ServiceController::class, 'show'])->name('services.show');
        Route::post('services/{service}/rate', [ServiceController::class, 'rate'])
            ->middleware('throttle:5,1')
            ->name('services.rate');

        // 5 — About                      Figma 336:5623
        Route::get('about', AboutController::class)->name('about');

        // 6 — Blog listing               Figma 268:4158
        Route::get('insights', [PostController::class, 'index'])->name('insights.index');

        // 6b — Category archive (own SEO meta, canonical, sitemap entry)
        Route::get('insights/category/{category}', [PostController::class, 'category'])->name('insights.category');
        Route::get('insights/tag/{tag}', [PostController::class, 'tag'])->name('insights.tag');

        // 7 — Single blog                Figma 285:4590
        Route::get('insights/{post}', [PostController::class, 'show'])->name('insights.show');
        Route::post('insights/{post}/questions', [PostController::class, 'rate'])
            ->middleware('throttle:5,1')
            ->name('insights.rate');

        // 8 — Contact                    Figma 279:6325
        Route::get('contact', [ContactController::class, 'create'])->name('contact');
        Route::post('contact', [ContactController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('contact.store');

        // Lead magnet / newsletter       Figma 391:4795 (on Home 268:2962).
        // The frame's wording differs from the seeded copy — see GAPS G16.
        Route::post('newsletter', NewsletterController::class)
            ->middleware('throttle:6,1')
            ->name('newsletter.store');

        // The file itself, downloaded right after the form above succeeds.
        // Only reachable through the signed URL NewsletterController flashes.
        Route::get('lead-magnet/{leadMagnetRequest}/download', LeadMagnetDownloadController::class)
            ->middleware('signed')
            ->name('lead-magnet.download');

        // 9/10 — Legal                   Figma 279:5924, 281:6773
        Route::get('privacy-policy', [LegalController::class, 'privacy'])->name('legal.privacy');
        Route::get('terms', [LegalController::class, 'terms'])->name('legal.terms');
    });

// Existing signatures include the original request path. Keep validating
// outstanding downloads at that path until their signatures expire.
Route::get('fa/lead-magnet/{leadMagnetRequest}/download', LeadMagnetDownloadController::class)
    ->middleware(['locale', 'signed']);

Route::any('fa/{path?}', function (Request $request) {
    $path = PublicUrl::withoutLegacyPrefix(rtrim($request->getPathInfo(), '/'));
    $query = (string) $request->server->get('QUERY_STRING');

    return redirect()->to($path.($query !== '' ? '?'.$query : ''), $request->isMethodSafe() ? 301 : 308);
})->where('path', '.*');
