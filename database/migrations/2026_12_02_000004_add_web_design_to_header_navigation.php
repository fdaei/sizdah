<?php

declare(strict_types=1);

use App\Enums\MenuLocation;
use App\Models\MenuItem;
use Database\Seeders\WebDesignNavigationSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(WebDesignNavigationSeeder::class)->run();
    }

    public function down(): void
    {
        MenuItem::query()->where('route_name', 'services.show')
            ->where('route_params->seeded_for', WebDesignNavigationSeeder::MARKER)
            ->whereHas('menu', fn ($query) => $query->where('location', MenuLocation::Header))
            ->eachById(fn (MenuItem $item) => $item->delete());
    }
};
