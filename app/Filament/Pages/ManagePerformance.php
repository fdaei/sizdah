<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Performance\PageCache;
use App\Support\Performance;
use App\Support\SiteSettings;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

/**
 * WP Rocket-style performance controls: HTML minify, page cache (+ purge),
 * lazy media / video facades, and resource hints.
 */
final class ManagePerformance extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.manage-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.navigation.groups.Performance');
    }

    public static function getNavigationLabel(): string
    {
        return 'Performance settings';
    }

    public function getTitle(): string
    {
        return 'Core Web Vitals';
    }

    public function mount(): void
    {
        $this->form->fill(collect(Performance::DEFAULTS)
            ->map(fn (mixed $default, string $key): mixed => Performance::get($key))
            ->all());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('purge')
                ->label('Clear cache')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalDescription('Clears cached pages, settings, and text. The next visit may take longer.')
                ->action(function (): void {
                    PageCache::flush();
                    SiteSettings::flush();
                    Notification::make()->title('Cache cleared')->success()->send();
                }),
        ];
    }

    public function form(Form $form): Form
    {
        $urlList = fn (string $key, string $label, string $help): Repeater => Repeater::make($key)
            ->label($label)
            ->helperText($help)
            ->simple(TextInput::make('url')->required()->maxLength(500)->extraInputAttributes(['dir' => 'ltr'])
                ->regex('#^(/|https?://)#i')->placeholder('https://example.com'))
            ->defaultItems(0)
            ->reorderable(false);

        return $form->statePath('data')->schema([
            Tabs::make('performance')->columnSpanFull()->tabs([
            Tabs\Tab::make('Caching and compression')->schema([
            Section::make('Caching and compression')->columns(2)->schema([
                Toggle::make('perf_page_cache')->label('Page cache')->live()
                    ->helperText('Serve cached public pages to guests. Saving content or settings clears the cache automatically.'),
                TextInput::make('perf_page_cache_ttl')->label('Cache lifetime (seconds)')->numeric()->minValue(60)->maxValue(604800)
                    ->visible(fn (Get $get): bool => (bool) $get('perf_page_cache')),
                Toggle::make('perf_minify_html')->label('Minify')
                    ->helperText('Remove HTML comments and extra whitespace while preserving pre, textarea, script, and style blocks. Vite minifies CSS and JavaScript.'),
            ]),
            ]),
            Tabs\Tab::make('Media loading')->schema([
            Section::make('Lazy load')->columns(2)->schema([
                Toggle::make('perf_lazy_media')->label('Lazy-load images and iframes in content')
                    ->helperText('Adds lazy loading to content images and iframes, and asynchronous decoding to images.'),
                Toggle::make('perf_video_facade')->label('YouTube facade')
                    ->helperText('Load the thumbnail until the visitor starts playback.'),
            ]),
            ]),
            Tabs\Tab::make('Resource hints')->schema([
            Section::make('Preload / Preconnect / Prefetch')->schema([
                $urlList('perf_preconnect', 'Preconnect', 'External domains to connect to early, such as a CDN or Google Tag Manager.'),
                $urlList('perf_dns_prefetch', 'DNS prefetch', 'External domains to resolve in advance.'),
                Repeater::make('perf_preload')->label('Preload')->defaultItems(0)->columns(3)
                    ->helperText('Add extra assets to preload. The main site fonts are already preloaded.')
                    ->schema([
                        TextInput::make('url')->label('URL')->required()->maxLength(500)->regex('#^(/|https?://)#i')->extraInputAttributes(['dir' => 'ltr']),
                        Select::make('as')->label('Type')->required()->native(false)
                            ->options(['font' => 'font', 'image' => 'image', 'style' => 'style', 'script' => 'script', 'fetch' => 'fetch']),
                        TextInput::make('type')->label('MIME')->placeholder('font/woff2')->maxLength(50)->extraInputAttributes(['dir' => 'ltr']),
                    ]),
                $urlList('perf_prefetch', 'Prefetch', 'Pages or files visitors are likely to need next.'),
            ]),
            ]),
            ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        DB::transaction(function () use ($state): void {
            foreach (array_keys(Performance::DEFAULTS) as $key) {
                $value = $state[$key] ?? Performance::DEFAULTS[$key];
                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['group' => 'performance', 'is_translatable' => false, 'value' => ['value' => $value]],
                );
            }
        });

        Notification::make()->title('Performance settings saved')->success()->send();
    }
}
