<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Filament\Resources\ServiceResource\Pages\CreateService;
use App\Filament\Resources\ServiceResource\Pages\EditService;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Filament\Forms\Components\Repeater;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    $this->get('/services/web-design-test')->assertOk()->assertSee('پکیج های برندینگ');

    Livewire::test(EditService::class, ['record' => $service->id])
        ->assertSee('Page sections')
        ->assertFormSet(['translations.fa.detail_content.packages.title' => 'پکیج های برندینگ'])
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
        ->set('data.translations.fa.detail_content.final_cta.button_url', '/contact')
        ->set('data.seo.fa.title', 'تعرفه و طراحی فروشگاه')
        ->call('save')
        ->assertHasNoFormErrors();

    $content = $service->fresh()->getTranslation('detail_content', 'fa');
    expect($content['packages']['focus_keyword'])->toBe('طراحی فروشگاه')
        ->and($content['packages']['columns'])->toHaveCount(3)
        ->and($content['faq']['items'])->toHaveCount(1)
        ->and($content['offerings']['enabled'])->toBeFalse();

    $this->get('/services/web-design-test')->assertOk()
        ->assertSee('تعرفه و طراحی فروشگاه')
        ->assertSee('تعرفه طراحی فروشگاه')
        ->assertSee('زمان ساخت فروشگاه؟')
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('https://example.test/intro.mp3')
        ->assertSee('درباره فروشگاه شما صحبت کنیم')
        ->assertDontSee('خدمات برندینگ و هویت بصری');
    $undo();
});

it('initializes editable sections on a new service', function (): void {
    $undo = Repeater::fake();

    Livewire::test(CreateService::class)
        ->assertSee('Page sections')
        ->assertFormSet(['translations.fa.detail_content.packages.title' => 'پکیج های برندینگ'])
        ->fillForm(['translations' => ['fa' => ['title' => 'خدمت تازه', 'slug' => 'new-layout']]])
        ->call('create')
        ->assertHasNoFormErrors();

    $service = Service::query()->whereHas('translations', fn ($query) => $query->where('slug', 'new-layout'))->firstOrFail();
    expect($service->detail_layout)->toBeNull()
        ->and($service->getTranslation('detail_content', 'fa')['packages']['columns'])->toHaveCount(3);
    $undo();
});

it('renders every listed service with the multi-section detail page (Figma 1369:4526)', function (): void {
    $listed = Service::create(['status' => PublicationStatus::Published, 'published_at' => now()->subDay(), 'sort_order' => 1]);
    $listed->setTranslations(['fa' => ['title' => 'برندینگ تست', 'slug' => 'branding-test', 'description' => 'ساخت هویت برند']]);
    $standalone = Service::create([
        'status' => PublicationStatus::Published, 'published_at' => now()->subDay(), 'sort_order' => 2,
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
    ]);
    $standalone->setTranslations(['fa' => ['title' => 'طراحی سایت تست', 'slug' => 'web-design-test']]);

    $this->get('/services')->assertOk()
        ->assertSee('href="/services/branding-test"', false)
        ->assertDontSee('href="/services/web-design-test"', false);

    $this->get('/services/branding-test')->assertOk()
        ->assertSee('web-design-hero', false)
        ->assertSeeText('برندینگ تست')
        ->assertSeeText('پکیج های برندینگ');

    Livewire::test(EditService::class, ['record' => $listed->id])
        ->assertSee('Page sections')
        ->assertFormSet(['translations.fa.detail_content.packages.title' => 'پکیج های برندینگ']);
});

it('serves a real audio upload from the public disk', function (): void {
    Storage::fake('public');
    $service = Service::create([
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
    ]);
    $service->setTranslations(['fa' => ['title' => 'طراحی سایت', 'slug' => 'web-design-test']]);
    $samples = str_repeat("\0", 16000);
    $wav = 'RIFF'.pack('V', 36 + strlen($samples)).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16)
        .'data'.pack('V', strlen($samples)).$samples;

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['translations.fa.detail_content.audio.file_path' => UploadedFile::fake()->createWithContent('intro.wav', $wav)])
        ->set('data.translations.fa.detail_content.audio.url', 'https://example.test/intro.mp3')
        ->call('save')
        ->assertHasNoFormErrors();

    $path = $service->fresh()->getTranslation('detail_content', 'fa')['audio']['file_path'];
    expect(Storage::disk('public')->get($path))->toBe($wav);
    $this->get('/services/web-design-test')->assertOk()
        ->assertSee('<audio src="'.Storage::disk('public')->url($path).'"', false)
        ->assertDontSee('https://example.test/intro.mp3');
});

it('links portfolio cards and expanded projects to their published case studies', function (): void {
    $featured = Project::factory()->create(['status' => PublicationStatus::Published, 'published_at' => now()->subDay()]);
    $featured->setTranslations(['fa' => ['title' => 'نمونه منتخب', 'slug' => 'featured-study']]);
    $additional = Project::factory()->create(['status' => PublicationStatus::Published, 'published_at' => now()->subDay()]);
    $additional->setTranslations(['fa' => ['title' => 'نمونه دیگر', 'slug' => 'additional-study']]);
    $draft = Project::factory()->create(['status' => PublicationStatus::Draft]);
    $draft->setTranslations(['fa' => ['title' => 'نمونه پیش‌نویس', 'slug' => 'draft-study']]);
    $service = Service::create([
        'status' => PublicationStatus::Published,
        'published_at' => now()->subDay(),
        'detail_layout' => Service::WEB_DESIGN_LAYOUT,
    ]);
    $service->setTranslations(['fa' => [
        'title' => 'طراحی سایت', 'slug' => 'web-design-test',
        'detail_content' => ['projects' => ['link_url' => '/work', 'items' => [
            ['asset' => 'zoodex', 'alt' => 'تصویر منتخب', 'project_id' => $featured->id],
            ['asset' => 'brand-mark', 'alt' => 'تصویر دیگر', 'url' => '/fa/work/additional-study'],
            ['asset' => 'arian-khodro', 'alt' => 'تصویر پیش‌نویس', 'project_id' => $draft->id],
        ]]],
    ]]);

    $this->get('/services/web-design-test')->assertOk()
        ->assertSee('href="/work/featured-study" aria-label="نمونه منتخب"', false)
        ->assertSee('href="/work/additional-study"', false)
        ->assertDontSee('href="/work/draft-study"', false);
    $this->get('/work/featured-study')->assertOk()->assertSeeText('نمونه منتخب');

    $featured->setTranslations(['fa' => ['slug' => 'renamed-study']]);
    $service->setTranslations(['fa' => ['detail_content' => ['projects' => ['link_url' => '/work', 'items' => [
        ['asset' => 'zoodex', 'alt' => 'تصویر منتخب', 'project_id' => $featured->id],
    ]]]]]);

    $this->get('/services/web-design-test')->assertOk()
        ->assertSee('href="/work/renamed-study"', false)
        ->assertSeeInOrder(['<details class="web-design-more-projects">', 'href="/work/additional-study"'], false);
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
