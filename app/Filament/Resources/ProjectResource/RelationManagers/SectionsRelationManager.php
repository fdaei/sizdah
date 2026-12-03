<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use App\Enums\SectionType;
use App\Support\RichContent;
use App\Filament\Support\Editor\ContentEditor;
use App\Filament\Support\TranslatableForm;
use App\Models\PageSection;
use App\Services\Seo\SectionSeoAnalyzer;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Manages the polymorphic PageSection children of a Page or Project.
 *
 * Registered on both PageResource and ProjectResource — the morphMany
 * relationship is named `sections` on both models, so one class serves both
 * rather than duplicating ~250 lines per parent type.
 *
 * Sections whose type `hasItems()` expose a sortable repeater of SectionItems
 * (KPI counters, process steps, goals, strategy pillars, deliverables,
 * result stats). Each item is itself translatable.
 */
final class SectionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sections';

    protected static ?string $title = 'Content sections';

    protected static ?string $recordTitleAttribute = 'type';

    /**
     * Types whose `content` is HTML rendered with v-html. Every other type that
     * uses `content` prints it as plain text (the home hero paragraph, the
     * about-hero gold line, the projects-showcase link label).
     */
    private const RICH_CONTENT_TYPES = [
        SectionType::RichText,
        SectionType::Story,
    ];

    /** Mirrors CtaButton's `variant` prop (resources/js/Components/CtaButton.vue). */
    private const CTA_VARIANTS = [
        'solid' => 'Yellow (filled)',
        'light' => 'White (filled)',
        'brand-outline' => 'Yellow outline',
        'outline' => 'Grey outline (dark backgrounds)',
    ];

    private const CTA_ICONS = [
        'arrow' => 'Show arrow',
        'none' => 'No arrow',
    ];

    private const CTA_ICON_POSITIONS = [
        'before' => 'Before the text',
        'after' => 'After the text',
    ];

    private const CTA_ORDERS = [
        'primary-first' => 'First button, then second button',
        'secondary-first' => 'Second button, then first button',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Section::make()
                ->columns(3)
                ->schema([
                    Select::make('type')
                        ->options(SectionType::options())
                        ->required()
                        ->live()
                        ->native(false)
                        ->columnSpan(1)
                        ->helperText('Selects which layout renders this block.'),

                    TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->columnSpan(1),

                    Toggle::make('is_visible')
                        ->label('Visible')
                        ->default(true)
                        ->columnSpan(1)
                        ->helperText('Hide without deleting the content.'),

                    Placeholder::make('field_guide')
                        ->label(fn (): string => __('admin.section_guide.heading'))
                        ->content(fn (Get $get): string => __('admin.section_guide.'.self::sectionType($get('type'))?->value))
                        ->visible(fn (Get $get): bool => self::sectionType($get('type')) !== null)
                        ->columnSpanFull(),
                ]),

            TranslatableForm::tabs(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.eyebrow")
                    ->label('Eyebrow')
                    ->maxLength(150)
                    ->helperText('Small gold label above the title.'),

                TextInput::make("translations.{$locale}.title")
                    ->label('Title')
                    ->maxLength(300),

                TextInput::make("translations.{$locale}.subtitle")
                    ->label('Subtitle')
                    ->maxLength(300),

                Textarea::make("translations.{$locale}.description")
                    ->label('Description')
                    ->rows(3),

                ContentEditor::make("translations.{$locale}.content", config("locales.supported.{$locale}.direction", 'rtl'))
                    ->label('Rich content')
                    ->visible(fn (Get $get): bool => self::hasRichContent($get('type'))),

                Textarea::make("translations.{$locale}.content")
                    ->formatStateUsing(fn (string|array|null $state): string => RichContent::plain($state))
                    ->label('Content')
                    ->rows(3)
                    ->visible(fn (Get $get): bool => self::sectionType($get('type')) !== null
                        && ! self::hasRichContent($get('type'))),

                TextInput::make("translations.{$locale}.primary_cta_label")
                    ->label('Primary button label')
                    ->maxLength(100),

                TextInput::make("translations.{$locale}.primary_cta_url")
                    ->label('Primary button URL')
                    ->maxLength(500),

                TextInput::make("translations.{$locale}.secondary_cta_label")
                    ->label('Secondary button label')
                    ->maxLength(100),

                TextInput::make("translations.{$locale}.secondary_cta_url")
                    ->label('Secondary button URL')
                    ->maxLength(500),

                TextInput::make("translations.{$locale}.note")
                    ->label('Note under the buttons')
                    ->maxLength(300)
                    ->helperText('The handwritten line beside the doodle arrow. Leave empty to hide both.')
                    ->visible(fn (Get $get): bool => self::sectionType($get('type')) === SectionType::Hero),

                TextInput::make("translations.{$locale}.image_alt")
                    ->label('Image alt text')
                    ->maxLength(300),

                TextInput::make("translations.{$locale}.focus_keyword")
                    ->label('Section keyphrase')
                    ->maxLength(160)
                    ->live(onBlur: true),

                Placeholder::make("section_seo_{$locale}")
                    ->label('Section SEO analysis')
                    ->content(function (Get $get) use ($locale): string {
                        $analysis = SectionSeoAnalyzer::analyze(
                            $get("translations.{$locale}") ?? [],
                            $get('items') ?? [],
                            $locale,
                            SectionSeoAnalyzer::imagePathFromForm($get('image_path')),
                            $this->getOwnerRecord()->seoFor($locale)?->focus_keyword,
                        );

                        return $analysis['score'].' / 100 · '.implode(' ', array_column(array_slice($analysis['checks'], 0, 3), 'text'));
                    }),
            ]),

            Section::make('Text colours')
                ->description('Optional. Empty values keep the website’s default design colour.')
                ->columns([
                    'default' => 1,
                    'sm' => 2,
                    'xl' => 5,
                ])
                ->collapsed()
                ->schema([
                    ColorPicker::make('eyebrow_color')
                        ->label('Eyebrow'),
                    ColorPicker::make('title_color')
                        ->label('Title'),
                    ColorPicker::make('subtitle_color')
                        ->label('Subtitle'),
                    ColorPicker::make('description_color')
                        ->label('Description'),
                    ColorPicker::make('content_color')
                        ->label('Content'),
                ]),

            Section::make('Buttons')
                ->description('Set each button’s text and link in the language tabs above. Here you can choose its appearance, icon placement, and the order of a two-button hero.')
                ->columns(2)
                ->collapsed()
                ->schema([
                    Select::make('primary_cta_variant')
                        ->label('Primary button style')
                        ->options(self::CTA_VARIANTS)
                        ->placeholder('Design default')
                        ->native(false),
                    Select::make('primary_cta_icon')
                        ->label('Primary button arrow')
                        ->options(self::CTA_ICONS)
                        ->placeholder('Design default')
                        ->native(false),
                    Select::make('primary_cta_icon_position')
                        ->label('Primary arrow position')
                        ->options(self::CTA_ICON_POSITIONS)
                        ->placeholder('After the text (design default)')
                        ->native(false),
                    Select::make('secondary_cta_variant')
                        ->label('Secondary button style')
                        ->options(self::CTA_VARIANTS)
                        ->placeholder('Design default')
                        ->native(false),
                    Select::make('secondary_cta_icon')
                        ->label('Secondary button arrow')
                        ->options(self::CTA_ICONS)
                        ->placeholder('Design default')
                        ->native(false),
                    Select::make('secondary_cta_icon_position')
                        ->label('Secondary arrow position')
                        ->options(self::CTA_ICON_POSITIONS)
                        ->placeholder('After the text (design default)')
                        ->native(false),
                    Select::make('cta_order')
                        ->label('Two-button display order')
                        ->options(self::CTA_ORDERS)
                        ->placeholder('First button, then second button (design default)')
                        ->visible(fn (Get $get): bool => self::sectionType($get('type')) === SectionType::Hero)
                        ->native(false)
                        ->columnSpanFull(),
                ]),

            FileUpload::make('image_path')
                ->label(fn (Get $get): string => self::sectionType($get('type')) === SectionType::FinalCta
                    ? 'CTA illustration'
                    : 'Section image')
                ->helperText(fn (Get $get): ?string => self::sectionType($get('type')) === SectionType::FinalCta
                    ? 'Optional. Replaces the default illustration on this page only.'
                    : null)
                ->image()
                ->imageEditor()
                ->directory('sections')
                ->disk('public')
                ->columnSpanFull(),

            /*
             | Repeatable cards. Stored as SectionItem rows, but edited inline
             | so an editor manages a whole section on one screen.
             |
             | Note: the repeater writes a nested `items` array which
             | handleSave() below explodes into rows — Filament cannot persist
             | a HasMany-with-translations directly.
             */
            Repeater::make('items')
                ->label('Cards')
                ->visible(fn (Get $get): bool => self::sectionType($get('type'))?->hasItems() ?? false)
                ->orderColumn('sort_order')
                ->reorderableWithButtons()
                ->collapsible()
                ->itemLabel(fn (array $state): ?string => $state['translations'][config('locales.fallback')]['title'] ?? null)
                ->defaultItems(0)
                ->columnSpanFull()
                ->schema([
                    TranslatableForm::tabs(fn (string $locale): array => [
                        TextInput::make("translations.{$locale}.value")
                            ->label('Value')
                            ->maxLength(50)
                            ->helperText('Short display value: "+70k", "+189%", "01".'),

                        TextInput::make("translations.{$locale}.label")
                            ->label('Value label')
                            ->maxLength(100)
                            ->helperText('Packages: e.g. "Starts From".'),

                        TextInput::make("translations.{$locale}.suffix")
                            ->label('Value suffix')
                            ->maxLength(100)
                            ->helperText('Packages: e.g. "OMR / 1 Month".'),

                        TextInput::make("translations.{$locale}.title")
                            ->label('Title')
                            ->maxLength(200),

                        Textarea::make("translations.{$locale}.description")
                            ->label('Description')
                            ->rows(2),

                        TextInput::make("translations.{$locale}.badge")
                            ->label('Badge')
                            ->maxLength(100)
                            ->helperText('Optional package badge, e.g. "Most Popular".'),

                        Textarea::make("translations.{$locale}.features")
                            ->label('Features')
                            ->rows(5)
                            ->formatStateUsing(fn ($state): string => is_array($state)
                                ? implode("\n", $state)
                                : (string) $state)
                            ->dehydrateStateUsing(fn (?string $state): array => collect(
                                preg_split('/\r\n|\r|\n/', (string) $state),
                            )->map(fn (string $feature): string => trim($feature))
                                ->filter()
                                ->values()
                                ->all())
                            ->helperText('One package feature per line.'),

                        TextInput::make("translations.{$locale}.footer")
                            ->label('Footer note')
                            ->maxLength(200)
                            ->helperText('Packages: e.g. "Best for growing brands".'),
                    ]),

                    // Gallery / features cards: image + per-locale alt text.
                    FileUpload::make('image_path')
                        ->label('Image')
                        ->image()
                        ->imageEditor()
                        ->directory('sections')
                        ->disk('public')
                        ->visible(fn (Get $get): bool => self::sectionType($get('../../type'))?->hasItemImages() ?? false),

                    TranslatableForm::tabs(fn (string $locale): array => [
                        TextInput::make("translations.{$locale}.image_alt")
                            ->label('Image alt text')
                            ->maxLength(300)
                            ->helperText('Describe the image for screen readers and SEO.'),
                    ])->visible(fn (Get $get): bool => self::sectionType($get('../../type'))?->hasItemImages() ?? false),

                    // `../../type` climbs from the repeater item to the section.
                    Select::make('icon')
                        ->label('Icon')
                        ->native(false)
                        ->options(fn (Get $get): array => self::sectionType($get('../../type'))?->iconOptions() ?? [])
                        ->visible(fn (Get $get): bool => (self::sectionType($get('../../type'))?->iconOptions() ?? []) !== []),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (SectionType $state): string => $state->getLabel()),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->getStateUsing(fn (PageSection $record): string => (string) $record->getTranslation('title'))
                    ->limit(50),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Cards')
                    ->counts('items')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_visible')
                    ->label('Visible')
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->using(fn (array $data): Model => $this->persist($data)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(fn (array $data, PageSection $record): array => $this->hydrateFormData($data, $record))
                    ->using(fn (PageSection $record, array $data): Model => $this->persist($data, $record)),

                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    private static function sectionType(mixed $value): ?SectionType
    {
        if ($value instanceof SectionType) {
            return $value;
        }

        return is_string($value) ? SectionType::tryFrom($value) : null;
    }

    private static function hasRichContent(mixed $value): bool
    {
        return in_array(self::sectionType($value), self::RICH_CONTENT_TYPES, true);
    }

    /**
     * Create or update a section together with its translations and items,
     * inside one transaction.
     *
     * @param  array<string, mixed>  $data
     */
    private function persist(array $data, ?PageSection $record = null): Model
    {
        return DB::transaction(function () use ($data, $record): Model {
            $items = $data['items'] ?? [];
            unset($data['items']);

            [$attributes, $translations] = TranslatableForm::split($data);

            if ($record === null) {
                $record = $this->getRelationship()->create($attributes);
            } else {
                $record->update($attributes);
            }

            TranslatableForm::persist($record, $translations);

            $this->syncItems($record, $items);

            return $record;
        });
    }

    /**
     * Replace the section's items with the submitted set.
     *
     * Deleting and recreating keeps the repeater's ordering authoritative and
     * avoids orphan rows; section items carry no external references, so there
     * is nothing to preserve across the swap.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(PageSection $section, array $items): void
    {
        $section->items()->delete();

        foreach (array_values($items) as $index => $item) {
            [$attributes, $translations] = TranslatableForm::split($item);

            $created = $section->items()->create([
                'sort_order' => $index,
                'is_visible' => true,
                'icon' => $attributes['icon'] ?? null,
                'image_path' => $attributes['image_path'] ?? null,
            ]);

            TranslatableForm::persist($created, $translations);
        }
    }

    /**
     * Load existing translations and items back into the form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function hydrateFormData(array $data, PageSection $record): array
    {
        $record->loadMissing(['translations', 'items.translations']);

        $data = TranslatableForm::hydrate($record, $data);

        $data['items'] = $record->items
            ->map(function ($item): array {
                $itemData = TranslatableForm::hydrate($item, []);
                $itemData['icon'] = $item->icon;
                $itemData['image_path'] = $item->image_path;

                return $itemData;
            })
            ->all();

        return $data;
    }
}
