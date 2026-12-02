<?php

declare(strict_types=1);

use App\Enums\SectionType;
use App\Enums\PublicationStatus;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\ProjectResource\Pages\EditProject;
use App\Filament\Resources\ProjectResource\RelationManagers\SectionsRelationManager;
use App\Models\Page;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\PageSeeder;
use Database\Seeders\RolePermissionSeeder;
use Filament\Tables\Actions\EditAction;
use Inertia\Testing\AssertableInertia;
use Livewire\Livewire;

/**
 * The admin section editor is the only way an editor reaches the copy on the
 * section-driven pages, so these guard the round trip: a value saved through
 * the Filament form must arrive in the props the Vue page renders.
 */
beforeEach(function (): void {
    $this->seed([RolePermissionSeeder::class, PageSeeder::class]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');
    $this->actingAs($admin);

    $this->home = Page::query()->where('key', 'home')->firstOrFail();
});

function homeSection(Page $home, SectionType $type)
{
    return $home->sections()->where('type', $type)->firstOrFail();
}

it('shows the plain content field for the home hero, which renders it as its paragraph', function (): void {
    Livewire::test(SectionsRelationManager::class, [
        'ownerRecord' => $this->home,
        'pageClass' => EditPage::class,
    ])
        ->mountTableAction(EditAction::class, homeSection($this->home, SectionType::Hero))
        ->assertFormFieldIsVisible('translations.fa.content', 'mountedTableActionForm');
});

it('delivers hero copy and text colours saved in the admin to the home page', function (): void {
    Livewire::test(SectionsRelationManager::class, [
        'ownerRecord' => $this->home,
        'pageClass' => EditPage::class,
    ])
        ->mountTableAction(EditAction::class, homeSection($this->home, SectionType::Hero))
        ->setTableActionData([
            'translations' => ['fa' => ['content' => 'پاراگراف ویرایش‌شده در پنل']],
            'title_color' => '#ff0000',
        ])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    $this->get('/fa')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Home')
            ->where('sections.hero.content', 'پاراگراف ویرایش‌شده در پنل')
            ->where('sections.hero.colors.title', '#ff0000'));
});

it('delivers hero button presentation, icon placement, order and note saved in the admin to the home page', function (): void {
    $this->get('/fa')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.hero.primaryCta.variant', null)
            ->where('sections.hero.primaryCta.icon', null)
            ->where('sections.hero.primaryCta.iconPosition', null)
            ->where('sections.hero.ctaOrder', null)
            ->where('sections.hero.note', 'بیایید درباره مسیر برندتان با هم صحبت کنیم'));

    Livewire::test(SectionsRelationManager::class, [
        'ownerRecord' => $this->home,
        'pageClass' => EditPage::class,
    ])
        ->mountTableAction(EditAction::class, homeSection($this->home, SectionType::Hero))
        ->assertFormFieldIsVisible('translations.fa.note', 'mountedTableActionForm')
        ->setTableActionData([
            'translations' => ['fa' => ['note' => 'یادداشت تازه']],
            'primary_cta_variant' => 'solid',
            'primary_cta_icon' => 'none',
            'primary_cta_icon_position' => 'before',
            'secondary_cta_icon' => 'arrow',
            'secondary_cta_icon_position' => 'after',
            'cta_order' => 'secondary-first',
        ])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    $this->get('/fa')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('sections.hero.primaryCta.variant', 'solid')
            ->where('sections.hero.primaryCta.icon', 'none')
            ->where('sections.hero.primaryCta.iconPosition', 'before')
            ->where('sections.hero.secondaryCta.variant', null)
            ->where('sections.hero.secondaryCta.icon', 'arrow')
            ->where('sections.hero.secondaryCta.iconPosition', 'after')
            ->where('sections.hero.ctaOrder', 'secondary-first')
            ->where('sections.hero.note', 'یادداشت تازه'));
});

it('offers only the artwork keys the frontend can draw for card icons', function (): void {
    expect(array_keys(SectionType::Kpi->iconOptions()))->toBe(['engagement', 'audience', 'retention'])
        ->and(SectionType::WhyUs->iconOptions())->toBe([]);
});

it('saves section keyphrases and renders edited headings on the home and project pages', function (): void {
    $why = homeSection($this->home, SectionType::WhyUs);
    $project = Project::factory()->create([
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
    ]);
    $project->setTranslations(['fa' => ['title' => 'پروژه آزمایشی', 'slug' => 'section-edit-test', 'excerpt' => 'معرفی پروژه']]);
    $goals = $project->sections()->create(['type' => SectionType::Goals, 'is_visible' => true]);
    $goals->items()->create(['is_visible' => true])->setTranslations(['fa' => ['title' => 'هدف نمونه']]);

    foreach ([
        [$this->home, EditPage::class, $why, '/fa'],
        [$project, EditProject::class, $goals, '/fa/work/section-edit-test'],
    ] as [$owner, $editPage, $section, $path]) {
        Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $owner, 'pageClass' => $editPage])
            ->mountTableAction(EditAction::class, $section)
            ->setTableActionData(['translations' => ['fa' => [
                'title' => 'عنوان بخش از پنل',
                'focus_keyword' => 'عبارت بررسی بخش',
            ]]])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        expect($section->fresh()->getTranslation('focus_keyword', 'fa'))->toBe('عبارت بررسی بخش');
        $this->get($path)->assertOk()->assertSee('عنوان بخش از پنل');
    }
});
