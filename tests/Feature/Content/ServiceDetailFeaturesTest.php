<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Filament\Resources\ServiceRatingResource\Pages\ListServiceRatings;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\ServiceRating;
use App\Models\User;
use App\Support\WebDesignContent;
use Database\Seeders\RolePermissionSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    config(['inertia.ssr.enabled' => false]);
});

/** A listed, published service with an optional saved detail_content. */
function detailService(array $attributes = [], ?array $content = null, string $slug = 'detail-test'): Service
{
    $service = Service::create([
        'status' => PublicationStatus::Published, 'published_at' => now()->subDay(), 'sort_order' => 1, ...$attributes,
    ]);
    $service->setTranslations(['fa' => array_filter([
        'title' => 'خدمت آزمایشی', 'slug' => $slug, 'description' => 'توضیح خدمت', 'detail_content' => $content,
    ], fn ($value) => $value !== null)]);

    return $service;
}

function articleWithQuestions(): Post
{
    return Post::factory()->published()
        ->withTranslations(['fa' => ['title' => 'مقاله آزمایشی', 'slug' => 'qa-article', 'content' => '<p>متن مقاله</p>']])
        ->create();
}

it('keeps a service with a draft detail page listed but disables its button and hides the page', function (): void {
    $service = detailService(['detail_status' => PublicationStatus::Draft]);

    $this->get('/services')->assertOk()
        ->assertSeeText('خدمت آزمایشی')
        ->assertDontSee('href="/services/detail-test"', false)
        ->assertSee('disabled', false)
        ->assertSee(__('web_design.details_soon'), false);

    $this->get('/services/detail-test')->assertNotFound();
    $this->post('/services/detail-test/rate', ['rating' => 5, 'name' => 'نام', 'message' => 'پیام'])->assertNotFound();
    $this->get('/sitemap-services-1.xml')->assertDontSee('detail-test');

    $service->update(['detail_status' => PublicationStatus::Published]);

    $this->get('/services')->assertSee('href="/services/detail-test"', false);
    $this->get('/services/detail-test')->assertOk();
});

it('links “view work” to the projects listing filtered to the service', function (): void {
    $service = detailService(content: ['hero' => ['projects_url' => '/work']]);
    $filtered = 'href="'.e(route('work.index', ['service' => 'detail-test'], absolute: false)).'"';

    // No published project yet: a filter would only show an empty list.
    Project::factory()->create()->services()->attach($service);
    $this->get('/services/detail-test')->assertOk()->assertSee('href="/work"', false)->assertDontSee($filtered, false);

    Project::factory()->published()->create()->services()->attach($service);
    $this->get('/services/detail-test')->assertSee($filtered, false);

    // A custom URL set in the admin is left alone.
    $service->setTranslations(['fa' => ['detail_content' => ['hero' => ['projects_url' => '/work/industry/x']]]]);
    $this->get('/services/detail-test')->assertSee('href="/work/industry/x"', false)->assertDontSee($filtered, false);
});

it('converts saved paragraphs to rich text and expands the “see more” text in place', function (): void {
    detailService(content: ['overview' => [
        'enabled' => true,
        'entries' => [['title' => 'بخش اول', 'paragraphs' => ['پاراگراف قدیمی <ذخیره‌شده>']]],
        'feature_body' => '<p>متن کنار تصویر با <a href="https://example.test/x">لینک</a></p>',
        'more_body' => '<p>متن بیشتر</p><img src="/storage/content/a.webp" alt="تصویر">',
        'link_label' => 'مشاهده بیشتر', 'link_url' => '#web-design-packages',
    ]]);

    $this->get('/services/detail-test')->assertOk()
        ->assertSee('<p>پاراگراف قدیمی &lt;ذخیره‌شده&gt;</p>', false)
        ->assertSee('<a href="https://example.test/x">لینک</a>', false)
        ->assertSee('<details class="web-design-more-text">', false)
        ->assertSee('<img src="/storage/content/a.webp" alt="تصویر">', false)
        // With "see more" text, the button expands instead of linking away.
        ->assertDontSee('class="web-design-more" href=', false);

    $resolved = WebDesignContent::resolve(['overview' => ['entries' => [['title' => 't', 'paragraphs' => ['a', 'b']]]]], 'fa');
    expect($resolved['overview']['entries'][0])->toBe(['title' => 't', 'body' => '<p>a</p><p>b</p>']);
});

it('sizes packages by count and renders typed comparison cells, including legacy values', function (): void {
    $columns = array_map(fn (int $i): array => ['name' => "Pack {$i}", 'price' => "{$i}0", 'description' => '', 'featured' => false], range(1, 5));
    detailService(content: ['packages' => ['enabled' => true, 'columns' => $columns, 'comparison' => [
        ['name' => 'گروه', 'rows' => [
            ['label' => 'ردیف نو', 'cells' => [
                ['type' => 'check', 'value' => null], ['type' => 'dash', 'value' => null],
                ['type' => 'cross', 'value' => null], ['type' => 'text', 'value' => 'ماهانه'],
            ]],
            ['label' => 'ردیف قدیمی', 'column_1' => '✓', 'column_2' => '—', 'column_3' => '۳'],
        ]],
    ]]]);

    $html = $this->get('/services/detail-test')->assertOk()
        ->assertSee('is-compact', false)->assertSee('is-dense', false)
        ->assertSee('--package-count: 5', false)
        ->assertSee('<col span="5">', false)
        ->assertSee('colspan="6"', false)
        ->assertSee('#web-design-cross', false)
        ->assertSee('web-design-table-dash', false)
        ->assertSeeText('ماهانه')
        ->getContent();

    // 2 rows × 5 package cells (+ the header row's empty corner cell); missing cells fall back to the white line.
    expect(substr_count($html, '<td>'))->toBe(10 + 1)
        ->and(substr_count($html, 'web-design-table-dash'))->toBe(2 + 3);
});

it('shows rated questions with support replies on services, with a scrollable “see more”', function (): void {
    $service = detailService();
    foreach (range(1, 4) as $i) {
        ServiceRating::create([
            'service_id' => $service->id, 'rating' => 4, 'voter_hash' => "v{$i}", 'approved_at' => now(),
            'name' => "پرسشگر {$i}", 'message' => "پرسش {$i}", 'reply' => $i === 4 ? 'پاسخ پشتیبانی آزمایشی' : null,
        ]);
    }

    $this->get('/services/detail-test')->assertOk()
        ->assertSee('web-design-review-scroller', false)
        ->assertSeeText('پاسخ پشتیبانی آزمایشی')
        ->assertSeeText(__('web_design.support_reply'));
});

it('puts the rated Q&A under every article, stores questions pending, and publishes replies as Comment schema', function (): void {
    $post = articleWithQuestions();

    $this->get('/insights/qa-article')->assertOk()
        ->assertSee('id="article-questions"', false)
        ->assertSee('action="/insights/qa-article/questions"', false);

    $this->post('/insights/qa-article/questions', ['rating' => 9, 'name' => 'نام', 'message' => 'پیام'])
        ->assertSessionHasErrors('rating');
    $this->post('/insights/qa-article/questions', ['rating' => 5, 'name' => 'سارا', 'message' => 'این روش برای فروشگاه هم جواب می‌دهد؟'])
        ->assertRedirect('/insights/qa-article#article-questions')
        ->assertSessionHas('success', __('forms.rating_thanks'));

    $question = ServiceRating::query()->sole();
    expect($question->post_id)->toBe($post->id)
        ->and($question->service_id)->toBeNull()
        ->and($question->approved_at)->toBeNull();

    $this->get('/insights/qa-article')->assertDontSeeText('این روش برای فروشگاه هم جواب می‌دهد؟');

    $question->update(['approved_at' => now(), 'reply' => 'بله، با کمی تغییر.', 'replied_at' => now()]);

    $html = $this->get('/insights/qa-article')->assertOk()
        ->assertSeeText('این روش برای فروشگاه هم جواب می‌دهد؟')
        ->assertSeeText('بله، با کمی تغییر.')
        ->getContent();

    preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $article = collect(json_decode($m[1], true)['@graph'])->first(fn (array $node): bool => isset($node['comment']));
    expect($article['commentCount'])->toBe(1)
        ->and($article['comment'][0]['text'])->toBe('این روش برای فروشگاه هم جواب می‌دهد؟')
        ->and($article['comment'][0]['comment'][0]['text'])->toBe('بله، با کمی تغییر.');
});

it('feeds rich overview text into the section SEO input', function (): void {
    [$heading, $items] = WebDesignContent::seoInput('overview', [
        'entries' => [['title' => 'عنوان', 'body' => '<p>متن <strong>اصلی</strong></p>']],
        'feature_title' => 'ویژگی', 'feature_body' => '<p>متن ویژگی</p>', 'more_body' => '<p>متن بیشتر</p>',
        'link_label' => 'مشاهده بیشتر',
    ], 'fa');

    expect($heading['description'])->toBe('متن اصلی')
        ->and(array_column(array_column(array_column($items, 'translations'), 'fa'), 'description'))
        ->toBe(['متن ویژگی', 'متن بیشتر']);
});

it('lets support reply from the admin, publishing the question with the reply', function (): void {
    $this->seed(RolePermissionSeeder::class);
    $this->actingAs(User::factory()->create()->assignRole('admin'));
    $post = articleWithQuestions();
    $question = ServiceRating::create([
        'post_id' => $post->id, 'rating' => 5, 'voter_hash' => 'admin-reply', 'name' => 'علی', 'message' => 'پرسش؟',
    ]);

    Livewire::test(ListServiceRatings::class)
        ->assertCanSeeTableRecords([$question])
        ->callTableAction('reply', $question, data: ['reply' => 'پاسخ ما', 'approve' => true])
        ->assertHasNoTableActionErrors();

    $question->refresh();
    expect($question->reply)->toBe('پاسخ ما')
        ->and($question->replied_at)->not->toBeNull()
        ->and($question->approved_at)->not->toBeNull();
});

it('shows each article’s approved rating average on the insights listing', function (): void {
    $post = articleWithQuestions();

    $this->get('/insights')->assertOk()->assertDontSee('از ۵ (');

    foreach ([5 => now(), 4 => now(), 1 => null] as $rating => $approvedAt) {
        ServiceRating::create([
            'post_id' => $post->id, 'rating' => $rating, 'voter_hash' => "listing-{$rating}", 'approved_at' => $approvedAt,
        ]);
    }

    // Only the two approved ratings count: (5 + 4) / 2.
    $this->get('/insights')->assertOk()->assertSee('۴٫۵ از ۵ (۲ امتیاز)');
    $this->get('/insights/qa-article')->assertOk();
});
