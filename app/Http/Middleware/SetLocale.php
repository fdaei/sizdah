<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\UiStrings;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/** Applies the public site's locale before resolving translated slugs. */
final class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = config('locales.default');

        App::setLocale($locale);

        $config = config("locales.supported.{$locale}");

        // Carbon drives all human-readable dates (post published_at, etc).
        Carbon::setLocale($locale);
        UiStrings::applyToTranslator($locale);

        // Consumed by the Blade root view for <html lang dir> and font class.
        $request->attributes->set('locale_direction', $config['direction']);
        $request->attributes->set('locale_font', $config['font']);
        $request->attributes->set('locale_html_lang', $config['html_lang']);

        $response = $next($request);

        // Helps CDNs and browsers cache per-language variants correctly.
        $response->headers->set('Content-Language', $config['html_lang']);

        return $response;
    }
}
