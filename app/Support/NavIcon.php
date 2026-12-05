<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Line icons for header dropdown links (menu_items.icon).
 *
 * Paths are 24×24 outline glyphs (Lucide, ISC licence) drawn with
 * currentColor, so they follow the link's text colour on hover/active.
 */
final class NavIcon
{
    /** Icon key => admin label. */
    public const OPTIONS = [
        'layers' => 'Layers (branding)',
        'video' => 'Play (content / video)',
        'megaphone' => 'Megaphone (marketing)',
        'monitor' => 'Monitor (web & app design)',
        'chart' => 'Rising chart (SEO / growth)',
        'share' => 'Share (social media)',
        'smartphone' => 'Smartphone (app)',
        'search' => 'Search',
        'code' => 'Code',
    ];

    private const PATHS = [
        'layers' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>',
        'video' => '<rect x="2.5" y="4.5" width="19" height="15" rx="3"/><path d="m10 9 5 3-5 3Z"/>',
        'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
        'monitor' => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
        'chart' => '<path d="M12 16v5"/><path d="M16 14v7"/><path d="M20 10v11"/><path d="m22 3-8.646 8.646a.5.5 0 0 1-.708 0L9.354 8.354a.5.5 0 0 0-.707 0L2 15"/><path d="M4 18v3"/><path d="M8 14v7"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98"/><path d="m15.41 6.51-6.82 3.98"/>',
        'smartphone' => '<rect width="14" height="20" x="5" y="2" rx="2"/><path d="M12 18h.01"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'code' => '<path d="m16 18 6-6-6-6"/><path d="m8 6-6 6 6 6"/>',
    ];

    /** Inline SVG for a known key; '' for null/unknown so callers can skip it. */
    public static function svg(?string $key, string $class = 'size-5'): string
    {
        if ($key === null || ! isset(self::PATHS[$key])) {
            return '';
        }

        return '<svg class="'.e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            .self::PATHS[$key]
            .'</svg>';
    }
}
