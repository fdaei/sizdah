<?php

declare(strict_types=1);

use App\Models\Menu;
use App\Models\MenuItem;
use App\Support\NavIcon;
use App\Support\NavigationBuilder;
use Database\Seeders\SiteSettingsSeeder;

function addServicesChild(string $label, string $url, ?string $icon, int $order): MenuItem
{
    $menu = Menu::query()->where('location', 'header')->firstOrFail();
    $parent = $menu->rootItems()->where('route_name', 'services')->firstOrFail();

    $child = $menu->items()->create([
        'parent_id' => $parent->id,
        'url' => $url,
        'icon' => $icon,
        'target' => '_self',
        'sort_order' => $order,
        'is_active' => true,
    ]);
    $child->setTranslations(['fa' => ['label' => $label]]);

    return $child;
}

it('exposes each dropdown link icon in the header navigation payload', function (): void {
    $this->seed(SiteSettingsSeeder::class);
    addServicesChild('برندینگ', '/services/branding', 'layers', 1);
    addServicesChild('بدون آیکن', '/services/plain', null, 2);

    $services = collect(NavigationBuilder::header('fa'))->firstWhere('url', '/services');

    expect($services['icon'])->toBeNull()
        ->and(array_column($services['children'], 'icon'))->toBe(['layers', null]);
});

it('renders the services dropdown with icons and a chevron under the parent label', function (): void {
    $this->seed(SiteSettingsSeeder::class);
    addServicesChild('برندینگ', '/services/branding', 'layers', 1);
    addServicesChild('تولید محتوا', '/services/content', 'video', 2);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('برندینگ')
        ->toContain('تولید محتوا')
        ->toContain(NavIcon::svg('layers', 'size-5'))
        ->toContain(NavIcon::svg('video', 'size-5'))
        ->toContain('group-hover/nav:text-brand');
});

it('renders nothing for unknown icon keys', function (): void {
    expect(NavIcon::svg(null))->toBe('')
        ->and(NavIcon::svg('not-an-icon'))->toBe('')
        ->and(NavIcon::svg('monitor'))->toStartWith('<svg class="size-5"');
});
