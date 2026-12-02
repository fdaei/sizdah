<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PublicationStatus;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class WebDesignServiceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $existing = Service::withTrashed()
                ->where(fn ($query) => $query->where('detail_layout', Service::WEB_DESIGN_LAYOUT)
                    ->orWhereHas('translations', fn ($translations) => $translations
                        ->where('locale', 'fa')->where('slug', Service::WEB_DESIGN_SLUG)))
                ->first();

            if ($existing) {
                if (! $existing->usesWebDesignLayout()) {
                    $existing->update(['detail_layout' => Service::WEB_DESIGN_LAYOUT]);
                }

                return;
            }

            $service = Service::create([
                'status' => PublicationStatus::Published,
                'published_at' => now(),
                'sort_order' => (int) Service::max('sort_order') + 1,
                'show_on_home' => false,
                'detail_layout' => Service::WEB_DESIGN_LAYOUT,
            ]);

            $service->setTranslations(['fa' => [
                'slug' => Service::WEB_DESIGN_SLUG,
                'title' => 'طراحی و توسعه وب‌سایت',
                'description' => 'از شناخت مخاطب تا طراحی، وب‌سایتی می‌سازیم که هویت برندتان را منتقل کند و مسیر رسیدن کاربر به هدفش را ساده‌تر کند. ساختار سایت را بر اساس نیاز امروز طراحی می‌کنیم.',
                'image_alt' => 'ماکاپ طراحی وب‌سایت روی نمایشگر دسکتاپ و موبایل',
            ]]);
        });
    }
}
