<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MenuLocation;
use App\Models\Menu;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class WebDesignNavigationSeeder extends Seeder
{
    public const MARKER = 'web-design-navbar';

    public function run(): void
    {
        DB::transaction(function (): void {
            $menu = Menu::query()->where('location', MenuLocation::Header)->lockForUpdate()->first();
            $page = Service::query()->where('detail_layout', Service::WEB_DESIGN_LAYOUT)->withTranslations()->oldest('id')->first();

            if ($menu === null || $page === null) {
                return;
            }

            $locale = config('locales.default');
            $slug = $page->getTranslation('slug', $locale, false);
            if (blank($slug) || $menu->rootItems()->where(function ($query) use ($page, $slug, $locale): void {
                $query->where('url', $page->url($locale, absolute: false))
                    ->orWhere(fn ($route) => $route->where('route_name', 'services.show')
                        ->where(fn ($params) => $params->where('route_params->service_id', $page->id)
                            ->orWhere('route_params->service', $slug)));
            })->exists()) {
                return;
            }

            $services = $menu->rootItems()->where('route_name', 'services')->first();
            $position = $services ? $services->sort_order + 1 : (int) $menu->rootItems()->max('sort_order') + 1;
            $menu->rootItems()->where('sort_order', '>=', $position)->increment('sort_order');

            $item = $menu->items()->create([
                'route_name' => 'services.show',
                'route_params' => ['service_id' => $page->id, 'seeded_for' => self::MARKER],
                'target' => '_self',
                'is_cta' => false,
                'sort_order' => $position,
                'is_active' => true,
            ]);

            $item->setTranslations($page->translations->mapWithKeys(fn ($translation): array => [
                $translation->locale => ['label' => $translation->title],
            ])->all());
        });
    }
}
