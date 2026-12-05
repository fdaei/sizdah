<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Support\Editor\ContentEditor;
use App\Services\Seo\SectionSeoAnalyzer;
use App\Support\WebDesignContent;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use FilamentTiptapEditor\TiptapEditor;

final class WebDesignForm
{
    public static function initialFormState(string $locale): array
    {
        $content = WebDesignContent::resolve(null, $locale, WebDesignContent::sharedCta($locale));

        // This is injected as raw form state after fill, so it skips component
        // hydration: rich text must already be Tiptap JSON, and simple repeaters
        // need each scalar wrapped the way they wrap saved values.
        $json = fn (?string $html): ?array => filled($html) ? tiptap_converter()->asJSON($html, decoded: true) : null;
        foreach ($content['overview']['entries'] as &$entry) {
            $entry['body'] = $json($entry['body']);
        }
        unset($entry);
        $content['overview']['feature_body'] = $json($content['overview']['feature_body']);
        $content['overview']['more_body'] = $json($content['overview']['more_body']);

        foreach ($content['offerings']['items'] as &$card) {
            $card['items'] = array_map(fn (string $text): array => ['item' => $text], $card['items']);
        }
        unset($card);

        return $content;
    }

    public static function fields(string $locale): array
    {
        $prefix = "translations.{$locale}.detail_content";

        return [
            self::section($prefix, $locale, 'hero', 'Introduction and primary buttons', [
                self::text('eyebrow', 'Text above the heading'),
                self::link('consultation', 'Consultation'),
                self::link('projects', 'View projects'),
            ]),
            self::section($prefix, $locale, 'audio', 'Audio introduction', [
                self::text('title', 'Section title'),
                FileUpload::make('file_path')->label('Audio file')->disk('public')->directory('services/audio')
                    ->acceptedFileTypes(['audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/ogg', 'application/ogg', 'audio/wav', 'audio/x-wav', 'audio/webm', 'audio/aac'])
                    ->helperText('Upload an MP3, M4A, Ogg, WAV, WebM, or AAC file and save to enable playback.'),
                TextInput::make('url')->label('Direct audio URL')->url()->maxLength(500)
                    ->helperText('An uploaded file takes precedence.'),
            ]),
            self::section($prefix, $locale, 'overview', 'Overview text and image', [
                self::list('entries', 'Text sections', 'title', [
                    self::text('title', 'Title')->required(),
                    self::rich('body', 'Text')
                        ->helperText('Rich text: headings, links, lists, images and videos (upload, YouTube, Aparat).'),
                ]),
                self::text('feature_title', 'Image section title'),
                self::rich('feature_body', 'Image section text'),
                Grid::make(2)->schema([self::image('image_path', 'Supporting image'), self::text('image_alt', 'Image alt text')]),
                self::rich('more_body', '“See more” text')
                    ->helperText('Hidden until the visitor clicks “See more”, then it opens below the text. Leave empty to use the button URL below instead.'),
                self::link('link', '“See more” button'),
            ]),
            self::section($prefix, $locale, 'packages', 'Packages and comparison table', [
                ...self::heading(),
                Grid::make(2)->schema([self::text('starting_price', 'Price description'), self::text('price_unit', 'Price unit')]),
                self::link('contact', 'Package consultation button'),
                self::list('columns', 'Packages (table columns)', 'name', [
                    self::text('name', 'Package name')->required(),
                    self::text('price', 'Price', 60)->required(),
                    Textarea::make('description')->label('Package description')->rows(2),
                    Toggle::make('featured')->label('Highlight this package button'),
                ])->minItems(1)->maxItems(WebDesignContent::MAX_PACKAGES)->reorderable(false)->addActionLabel('Add package')
                    ->helperText('1 to '.WebDesignContent::MAX_PACKAGES.' packages. With 4 or more, the cards and table get narrower automatically. Table cells follow this order.'),
                self::list('comparison', 'Comparison groups', 'name', [
                    self::text('name', 'Group title'),
                    self::list('rows', 'Rows', 'label', [
                        self::text('label', 'Feature name')->required(),
                        Repeater::make('cells')->label('Cells (one per package, in package order)')
                            ->schema([
                                Select::make('type')->label('Shows')->required()->default('check')->native(false)->live()
                                    ->options([
                                        'check' => '✓ Tick (included)',
                                        'dash' => '— White line (not included)',
                                        'cross' => '✕ Cross (not available)',
                                        'text' => 'Text',
                                    ]),
                                self::text('value', 'Text', 60)
                                    ->required(fn (Get $get): bool => $get('type') === 'text')
                                    ->helperText(fn (Get $get): string => $get('type') === 'text'
                                        ? 'Shown in the cell, e.g. “3” or “Monthly”.'
                                        : 'Optional: read by screen readers instead of the default wording.'),
                            ])
                            ->grid(['default' => 1, 'md' => 3])->defaultItems(3)->maxItems(WebDesignContent::MAX_PACKAGES)
                            ->reorderableWithButtons()->addActionLabel('Add cell'),
                    ]),
                ]),
            ]),
            self::section($prefix, $locale, 'projects', 'Projects', [
                ...self::heading(),
                self::list('items', 'Project cards', 'alt', [
                    Select::make('project_id')->label('Published case study')
                        ->options(fn (): array => WebDesignContent::publishedProjects($locale)->get()
                            ->mapWithKeys(fn ($project): array => [$project->id => $project->getTranslation('title', $locale)])
                            ->all())
                        ->searchable()->native(false),
                    Select::make('asset')->label('Default artwork')->options(WebDesignContent::PROJECT_ART)->native(false),
                    self::image('image_path', 'Project image'),
                    self::text('alt', 'Image name and alt text'),
                    self::url('url', 'Existing case study URL'),
                ]),
                self::text('link_label', 'Text for more projects', 100),
            ]),
            self::section($prefix, $locale, 'offerings', 'Services and visual identity', [
                ...self::heading(),
                self::list('items', 'Service cards', 'title', [
                    self::text('title', 'Card title')->required(),
                    Textarea::make('description')->label('Card description')->rows(2),
                    Repeater::make('items')->label('Card features')->simple(self::text('item', 'Feature')->required())->defaultItems(0),
                ]),
            ]),
            self::section($prefix, $locale, 'faq', 'FAQ', [
                ...self::heading(),
                self::list('items', 'Questions and answers', 'question', [
                    self::text('question', 'Question')->required(),
                    Textarea::make('answer')->label('Answer')->required()->rows(3),
                ]),
            ]),
            self::section($prefix, $locale, 'reviews', 'Customer reviews and submission form', [
                ...self::heading(),
                self::text('form_title', 'Form title'),
                Textarea::make('form_description')->label('Form description')->rows(2),
                Grid::make(2)->schema([
                    self::text('rating_label', 'Rating label'),
                    self::text('name_label', 'Name label'),
                    self::text('brand_label', 'Brand name label'),
                    self::text('message_label', 'Message label'),
                    self::text('submit_label', 'Submit review button text'),
                    self::text('more_label', 'More reviews button text'),
                    self::text('moderation', 'Moderation message'),
                    self::text('empty_label', 'No reviews message'),
                ]),
            ])->description('Approve reviews for publication under Service ratings.'),
            self::section($prefix, $locale, 'final_cta', 'Final call to action', [
                ...self::heading(),
                self::text('subtitle', 'Text below the buttons'),
                self::link('button', 'Primary button'),
                self::link('secondary', 'Secondary button'),
                Grid::make(2)->schema([self::image('image_path', 'Call-to-action image'), self::text('image_alt', 'Image alt text')]),
            ]),
        ];
    }

    private static function section(string $prefix, string $locale, string $key, string $label, array $fields): Section
    {
        $path = "{$prefix}.{$key}";

        return Section::make($label)->collapsible()->collapsed()->schema([
            ...($key === 'hero' ? [] : [
                Toggle::make("{$path}.enabled")->label('Show on website')->default($key !== 'final_cta')->live(),
            ]),
            Grid::make(1)->statePath($path)->schema([
                ...$fields,
                self::text('focus_keyword', 'Section keyphrase', 160)
                    ->helperText('Used to assess the title, text, and image for this section.')
                    ->live(onBlur: true),
            ]),
            Placeholder::make("{$locale}_{$key}_seo_feedback")
                ->label('Section SEO analysis')
                ->content(function (Get $get) use ($path, $locale, $key): string {
                    $section = $get($path) ?? [];
                    $translation = $get("translations.{$locale}") ?? [];
                    [$heading, $items, $image] = WebDesignContent::seoInput($key, $section, $locale, $translation);
                    $result = SectionSeoAnalyzer::analyze($heading, $items, $locale, $image, $get("seo.{$locale}.focus_keyword"));

                    return $result['score'].' / 100 · '.implode(' ', array_column(array_slice($result['checks'], 0, 3), 'text'));
                }),
        ]);
    }

    private static function heading(): array
    {
        return [
            self::text('eyebrow', 'Text above the heading'),
            self::text('title', 'Section title'),
            Textarea::make('description')->label('Section description')->rows(2),
        ];
    }

    private static function text(string $name, string $label, int $length = 300): TextInput
    {
        return TextInput::make($name)->label($label)->maxLength($length);
    }

    private static function url(string $name, string $label): TextInput
    {
        return self::text($name, $label, 500)
            ->rule('regex:~^(?:https?://[^\s]+|/(?!/)[^\s]*|#[^\s]*)$~iu')
            ->helperText('Enter an absolute URL, an internal path starting with /, or an anchor starting with #.');
    }

    private static function link(string $key, string $label): Grid
    {
        return Grid::make(2)->schema([
            self::text($key.'_label', 'Text for '.$label, 100),
            self::url($key.'_url', 'URL for '.$label),
        ]);
    }

    private static function list(string $name, string $label, string $title, array $schema): Repeater
    {
        return Repeater::make($name)->label($label)->schema($schema)->defaultItems(0)
            ->itemLabel(fn (array $state): ?string => $state[$title] ?? null)->reorderableWithButtons();
    }

    private static function rich(string $name, string $label): TiptapEditor
    {
        return ContentEditor::make($name)->label($label)->profile('section')->directory('services/detail')
            ->extraInputAttributes(['dir' => 'rtl', 'style' => 'min-height: 12rem']);
    }

    private static function image(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)->label($label)->image()->imageEditor()
            ->disk('public')->directory('services/detail');
    }
}
