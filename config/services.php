<?php

declare(strict_types=1);

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
     | Figma personal access token — used only by scripts/export-figma-assets.sh
     | for local/manual asset re-exports (docs/ASSET-MANIFEST.md). Never called
     | at runtime by the application itself.
     */
    'figma' => [
        'token' => env('FIGMA_TOKEN'),
    ],

    /*
     | Google Tag Manager + Google Analytics 4 (gtag.js), rendered by
     | resources/views/partials/analytics-*.blade.php on every page. Off outside
     | production so local/test traffic never reaches the live property; an
     | empty ID drops that snippet. GTM takes precedence when both IDs are
     | configured: its container owns GA4, avoiding duplicate downloads/views.
     */
    'google' => [
        'analytics_enabled' => (bool) env('GOOGLE_ANALYTICS_ENABLED', env('APP_ENV', 'production') === 'production'),
        'tag_manager_id' => env('GOOGLE_TAG_MANAGER_ID', 'GTM-TPQ229H9'),
        'analytics_id' => env('GOOGLE_ANALYTICS_ID', 'G-2P5DDJGQH3'),
        // The value only (not the full <meta> element) supplied by Search
        // Console's HTML-tag ownership-verification method.
        'search_console_verification' => env('GOOGLE_SEARCH_CONSOLE_VERIFICATION'),
    ],

    'web_design' => [
        'audio_url' => env('WEB_DESIGN_AUDIO_URL'),
    ],

];
