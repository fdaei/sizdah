<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ratings become a rated Q&A: the same row can belong to a service or to an
 * article (post), and support can publish a reply under it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_ratings', function (Blueprint $table): void {
            $table->foreignId('service_id')->nullable()->change();
            $table->foreignId('post_id')->nullable()->after('service_id')->constrained()->cascadeOnDelete();
            $table->text('reply')->nullable()->after('message');
            $table->timestamp('replied_at')->nullable()->after('reply');
            $table->unique(['post_id', 'voter_hash']);
        });
    }

    public function down(): void
    {
        Schema::table('service_ratings', function (Blueprint $table): void {
            $table->dropUnique(['post_id', 'voter_hash']);
            $table->dropConstrainedForeignId('post_id');
            $table->dropColumn(['reply', 'replied_at']);
        });
    }
};
