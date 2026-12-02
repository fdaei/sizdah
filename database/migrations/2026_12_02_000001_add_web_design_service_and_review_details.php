<?php

declare(strict_types=1);

use App\Models\Service;
use Database\Seeders\WebDesignServiceSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->string('detail_layout')->nullable());

        Schema::table('service_ratings', function (Blueprint $table): void {
            $table->string('name', 120)->nullable();
            $table->string('brand_name', 120)->nullable();
            $table->text('message')->nullable();
        });

        if (Service::withTrashed()->exists()) {
            app(WebDesignServiceSeeder::class)->run();
        }
    }

    public function down(): void
    {
        Schema::table('service_ratings', fn (Blueprint $table) => $table->dropColumn(['name', 'brand_name', 'message']));
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('detail_layout'));
    }
};
