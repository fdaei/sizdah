<?php

declare(strict_types=1);

use App\Models\Page;

it('serves the Persian homepage directly at the root', function (): void {
    Page::factory()->create(['key' => 'home'])->setTranslations([
        'fa' => ['title' => 'صفحهٔ اصلی'],
    ]);

    $this->get('/')->assertOk()
        ->assertHeader('Content-Language', 'fa-IR')
        ->assertSee('dir="rtl"', false)
        ->assertSee('rel="canonical" href="'.url('/').'"', false);
});

it('serves unprefixed pages in Persian regardless of language preference', function (): void {
    Page::factory()->create(['key' => 'about'])->setTranslations([
        'fa' => ['title' => 'درباره ما'],
    ]);

    $this->withSession(['locale' => 'en'])
        ->get('/about', ['Accept-Language' => 'ar,en'])
        ->assertOk()
        ->assertHeader('Content-Language', 'fa-IR')
        ->assertSee('درباره ما');
});

it('redirects old Persian URLs permanently and preserves encoded paths and query parameters', function (string $old, string $new): void {
    $this->get($old)->assertStatus(301)->assertRedirect($new);
})->with([
    ['/fa', '/'],
    ['/fa/', '/'],
    ['/fa/work?industry=food', '/work?industry=food'],
    ['/fa/work/%D8%A2%D8%B2%D9%85%D9%88%D9%86?ref=a&ref=b', '/work/%D8%A2%D8%B2%D9%85%D9%88%D9%86?ref=a&ref=b'],
    ['/%66a/contact', '/contact'],
]);

it('preserves the method when redirecting an old form action', function (): void {
    $this->post('/fa/contact', [])->assertStatus(308)->assertRedirect('/contact');
});

it('returns a direct 404 for unsupported languages and unknown pages', function (string $path): void {
    $this->get($path)->assertNotFound();
})->with(['/en', '/ar', '/xx', '/nonexistent']);
