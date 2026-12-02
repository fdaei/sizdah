<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/**
 * Converts a stored image path into the MediaImage shape the frontend expects
 * (resources/js/types/index.ts).
 *
 * Dimensions come from the Figma frames — see docs/ASSET-MANIFEST.md. They are
 * emitted as width/height attributes so the browser reserves space before the
 * image loads, which is what keeps the scroll animations from causing layout
 * shift (Phase 6 requirement: no CLS).
 */
final class MediaTransformer
{
    /**
     * Legacy variant widths, retained for cleanup and media-library indexing.
     *
     * @var list<int>
     */
    public const BREAKPOINTS = [400, 560, 736, 1200, 1600, 2400];

    private const HOME_PROJECT_WIDTHS = [320, 400, 530, 800, 1060];

    private const CHESHMEH_CASE_ART = [
        'projects/cheshmeh-banner.webp' => ['banner', 1248, 624],
        'projects/cheshmeh-before.webp' => ['before', 624, 318],
        'projects/cheshmeh-after.webp' => ['after', 624, 318],
        'projects/cheshmeh-showcase-1.webp' => ['showcase-1', 400, 500],
        'projects/cheshmeh-showcase-2.webp' => ['showcase-2', 400, 500],
        'projects/cheshmeh-showcase-3.webp' => ['showcase-3', 400, 500],
    ];

    /**
     * Intrinsic dimensions per usage context, taken from the design.
     *
     * @var array<string, array{int, int}>
     */
    private const DIMENSIONS = [
        'project.cover' => [448, 448],      // 1362:7211 square card
        'project.home' => [530, 663],       // home carousel
        'project.banner' => [1203, 624],     // 1323:7605 case-study banner
        'project.showcase' => [400, 500],    // content showcase item
        'project.beforeafter' => [560, 360],
        'service' => [604, 786],             // 1323:7224 portrait
        'post.cover' => [736, 414],          // 1353:7935 listing card
        'post.hero' => [1248, 624],          // 1352:7391 article hero
        'team' => [294, 294],                // 992:2644 member card
        'testimonial' => [48, 48],           // 1419:9251 avatar
        'client' => [120, 40],               // 1419:9205 logo
        'page.hero' => [1440, 904],          // 1419:9193
        'page.about' => [420, 420],          // 951:3598
        'section' => [1248, 624],            // generic section image
    ];

    /**
     * @return array{src: string, alt: string, width: int, height: int, srcset?: string, sizes?: string}|null
     */
    public static function make(
        ?string $path,
        ?string $alt = null,
        string $context = 'section',
    ): ?array {
        if ($path === null || $path === '') {
            return null;
        }

        // No alt on the field → the alt written for this file in the Media library.
        if ($alt === null || trim($alt) === '') {
            $alt = Media::altFor($path);
        }

        if (isset(self::CHESHMEH_CASE_ART[$path])) {
            [$file, $width, $height] = self::CHESHMEH_CASE_ART[$path];

            return ['src' => "/site/images/sizdah/work/cheshmeh/{$file}.webp", 'alt' => $alt ?? '', 'width' => $width, 'height' => $height];
        }

        [$width, $height] = self::DIMENSIONS[$context] ?? self::DIMENSIONS['section'];

        $image = [
            'src' => self::url($path),
            'alt' => $alt ?? '',
            'width' => $width,
            'height' => $height,
        ];

        if ($context === 'project.home' && ($srcset = self::homeProjectSrcset($path)) !== null) {
            $image['srcset'] = $srcset;
            $image['sizes'] = 'auto, (min-width: 1024px) 530px, (min-width: 768px) calc(100vw - 80px), calc(100vw - 40px)';
        }

        return $image;
    }

    private static function homeProjectSrcset(string $path): ?string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return null;
        }

        $disk = Storage::disk('public');
        if (! $disk->fileExists($path) || ! ($checksum = $disk->checksum($path, ['checksum_algo' => 'sha256']))) {
            return null;
        }

        // Prepared crops belong to this exact upload, including after an upload is replaced.
        $candidates = [];
        foreach (self::HOME_PROJECT_WIDTHS as $width) {
            $asset = "site/images/project-showcase/{$checksum}-{$width}.avif";
            if (is_file(public_path($asset))) {
                $candidates[] = "/{$asset} {$width}w";
            }
        }

        return $candidates === [] ? null : implode(', ', $candidates);
    }

    /**
     * Absolute URL for a stored path. Already-absolute values (a CDN URL typed
     * into admin) are returned untouched.
     */
    public static function url(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
