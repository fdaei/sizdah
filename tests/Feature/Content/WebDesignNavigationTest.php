<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Models\Menu;
use App\Models\Service;
use App\Support\NavigationBuilder;
use Database\Seeders\SiteSettingsSeeder;
use Database\Seeders\WebDesignNavigationSeeder;

it('places one web design link after services in the public header and follows the service lifecycle', function (): void {
    $service = Service::create([
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    $service->setTranslations(['fa' => ['title' => 'طراحی و توسعه وب‌سایت', 'slug' => 'web-design']]);
    $this->seed([SiteSettingsSeeder::class, WebDesignNavigationSeeder::class]);

    $urls = fn (): array => array_column(NavigationBuilder::header('fa'), 'url');
    expect($urls())->toBe([
        '/fa', '/fa/work', '/fa/services', '/fa/services/web-design', '/fa/insights', '/fa/about', '/fa/contact',
    ]);
    expect(Menu::query()->where('location', 'header')->firstOrFail()->rootItems()
        ->where('route_name', 'services.show')->count())->toBe(1);

    $service->setTranslations(['fa' => ['slug' => 'web-design-renamed']]);
    expect($urls())->toContain('/fa/services/web-design-renamed')->not->toContain('/fa/services/web-design');
    $service->unpublish();
    expect($urls())->not->toContain('/fa/services/web-design-renamed');
    $service->publish();
    expect($urls())->toContain('/fa/services/web-design-renamed');
});

it('keeps the web design page out of new and upgraded public navigation menus', function (): void {
    $service = Service::create([
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    $service->setTranslations(['fa' => ['title' => 'طراحی و توسعه وب‌سایت', 'slug' => 'web-design']]);
    $this->seed(SiteSettingsSeeder::class);
    $path = '/fa/services/web-design';
    $urls = fn (): array => array_column(NavigationBuilder::header('fa'), 'url');
    expect($urls())->not->toContain($path);

    $this->seed(WebDesignNavigationSeeder::class);
    expect($urls())->toContain($path);

    $migration = require database_path('migrations/2026_12_02_000005_hide_web_design_header_link.php');
    $migration->up();

    expect($urls())->not->toContain($path);
    $this->get($path)->assertOk();
});
