<?php

declare(strict_types=1);

use App\Enums\SectionType;
use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->setVisibility(true);
    }

    public function down(): void
    {
        $this->setVisibility(false);
    }

    private function setVisibility(bool $visible): void
    {
        $projectIds = DB::table('project_translations')
            ->whereIn('slug', ['cheshmeh-beauty', 'چشمه-بیوتی'])
            ->select('project_id');

        DB::table('page_sections')
            ->where('sectionable_type', Project::class)
            ->whereIn('sectionable_id', $projectIds)
            ->where('type', SectionType::Deliverables->value)
            ->update(['is_visible' => $visible]);
    }
};
