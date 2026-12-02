<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'));
});

it('saves service sections, audio and SEO in the editor and serves the saved content', function (): void {
    $undo = Repeater::fake();
    $service = Service::create([
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
    ]);
    $service->setTranslations(['fa' => ['title' => 'طراحی سایت', 'slug' => 'web-design-test']]);

    $this->get('/fa/services/web-design-test')->assertOk()->assertSee('مقایسه پکیج ها');

    Livewire::test(EditService::class, ['record' => $service->id])
        ->assertSee('بخش‌های صفحه')
        ->assertFormSet(['translations.fa.detail_content.packages.title' => 'مقایسه پکیج ها'])
        ->set('data.translations.fa.detail_content.packages.title', 'تعرفه طراحی فروشگاه')
        ->set('data.translations.fa.detail_content.packages.focus_keyword', 'طراحی فروشگاه')
        ->set('data.translations.fa.detail_content.audio.url', 'https://example.test/intro.mp3')
        ->set('data.translations.fa.detail_content.offerings.enabled', false)
        ->set('data.translations.fa.detail_content.faq.items', [
            ['question' => 'زمان ساخت فروشگاه؟', 'answer' => 'زمان ساخت پس از تعیین دامنه پروژه مشخص می‌شود.'],
        ])
        ->set('data.translations.fa.detail_content.final_cta.enabled', true)
        ->set('data.translations.fa.detail_content.final_cta.title', 'درباره فروشگاه شما صحبت کنیم')
        ->set('data.translations.fa.detail_content.final_cta.button_label', 'درخواست ساخت فروشگاه')
        ->set('data.translations.fa.detail_content.final_cta.button_url', '/fa/contact')
        ->set('data.seo.fa.title', 'تعرفه و طراحی فروشگاه')
        ->call('save')
        ->assertHasNoFormErrors();

    $content = $service->fresh()->getTranslation('detail_content', 'fa');
    expect($content['packages']['focus_keyword'])->toBe('طراحی فروشگاه')
        ->and($content['packages']['columns'])->toHaveCount(3)
        ->and($content['faq']['items'])->toHaveCount(1)
        ->and($content['offerings']['enabled'])->toBeFalse();

    $this->get('/fa/services/web-design-test')->assertOk()
        ->assertSee('تعرفه و طراحی فروشگاه')
        ->assertSee('تعرفه طراحی فروشگاه')
        ->assertSee('زمان ساخت فروشگاه؟')
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('https://example.test/intro.mp3')
        ->assertSee('درباره فروشگاه شما صحبت کنیم')
        ->assertDontSee('خدمات برندینگ و هویت بصری');
    $undo();
});

it('initializes editable sections when selecting the layout on a new service', function (): void {
    $undo = Repeater::fake();

    Livewire::test(CreateService::class)
        ->set('data.detail_layout', Service::WEB_DESIGN_LAYOUT)
        ->assertFormSet(['translations.fa.detail_content.packages.title' => 'مقایسه پکیج ها'])
        ->fillForm(['translations' => ['fa' => ['title' => 'خدمت تازه', 'slug' => 'new-layout']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->where('detail_layout', Service::WEB_DESIGN_LAYOUT)->firstOrFail();
    expect($service->getTranslation('detail_content', 'fa')['packages']['columns'])->toHaveCount(3);
    $undo();
});

it('opens the managed web design page directly on its sections tab from the panel menu', function (): void {
    $service = Service::create(['detail_layout' => Service::WEB_DESIGN_LAYOUT]);
    $service->setTranslations(['fa' => ['title' => 'طراحی و توسعه وب‌سایت', 'slug' => 'updated-web-design']]);
    $url = "/admin/services/{$service->id}/edit?tab=service-editor-page-sections-tab";

    $this->get('/admin')->assertOk()->assertSeeText('طراحی و توسعه وب‌سایت')->assertSee($url, false);
    $this->get($url)->assertOk()->assertSee('tab = tabs[3 - 1]', false);
});

it('hides the page editor shortcut from users who can list services but cannot edit them', function (): void {
    $service = Service::create(['detail_layout' => Service::WEB_DESIGN_LAYOUT]);
    $service->setTranslations(['fa' => ['title' => 'صفحه طراحی وب', 'slug' => 'web-design-test']]);
    $editor = User::factory()->create()->assignRole('editor');
    Role::findByName('editor')->revokePermissionTo('update_service');

    $this->actingAs($editor)->get('/admin')->assertOk()->assertDontSeeText('صفحه طراحی وب');
    $this->get("/admin/services/{$service->id}/edit?tab=service-editor-page-sections-tab")->assertForbidden();
});
