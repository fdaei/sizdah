<?php

declare(strict_types=1);

namespace App\Support;

/** Rewrites old Persian site URLs while preserving their query and fragment. */
final class PublicUrl
{
    public static function withoutLegacyPrefix(string $url): string
    {
        if (! preg_match('~^(?:((?:(?i:https?):)?//[^/?#]+)/|/?)(?:f|%66)(?:a|%61)(?:/|%2[fF]|(?=[?#]|$))~', $url, $match)) {
            return $url;
        }

        $origin = $match[1] ?? '';

        if ($origin !== '') {
            $host = parse_url($origin, PHP_URL_HOST);
            $siteHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (! is_string($host) || ! is_string($siteHost)
                || strcasecmp($host, $siteHost) !== 0 && strcasecmp($host, 'www.'.$siteHost) !== 0) {
                return $url;
            }
        }

        return $origin.'/'.ltrim(substr($url, strlen($match[0])), '/');
    }
}
