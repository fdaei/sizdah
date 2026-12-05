<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\PublicationStatus;
use App\Filament\Resource;
use App\Filament\Resources\ServiceResource\Pages;
use App\Filament\Support\PublicationFields;
use App\Filament\Support\Seo\SeoContext;
use App\Filament\Support\Seo\SeoSection;
use App\Filament\Support\Seo\SeoTable;
use App\Filament\Support\TranslatableForm;
use App\Filament\Support\WebDesignForm;
use App\Models\Service;
use App\Support\WebDesignContent;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Pages\PageRegistration;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Services. Figma 1323:7189 (page), 1419:9279 (home cloud).
 *
 * Independently manageable — sortable, publishable, translatable — but there
 * Services have public detail URLs; their slugs also identify in-page anchors.
 */
final class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    private const EDITOR_TABS_ID = 'service-editor';

    private const SECTIONS_TAB_ID = 'page-sections';

    public static function getNavigationItems(): array
    {
        $items = parent::getNavigationItems();
        $page = Service::query()
            ->where('detail_layout', Service::WEB_DESIGN_LAYOUT)
            ->withTranslations()
            ->oldest('id')
            ->first();

        if ($page === null || ! static::canEdit($page)) {
            return $items;
        }

        $route = static::getRouteBaseName();
        $isPageEditor = fn (): bool => request()->routeIs($route.'.edit')
            && (string) request()->route('record') === (string) $page->getRouteKey();

        $items[0]->isActiveWhen(fn (): bool => request()->routeIs($route.'.*') && ! $isPageEditor());
        $items[] = NavigationItem::make((string) $page->getTranslation('title'))
            ->group(static::getNavigationGroup())
            ->icon('heroicon-o-globe-alt')
            ->sort(3)
            ->isActiveWhen($isPageEditor)
            ->url(static::getUrl('edit', [
                'record' => $page,
                'tab' => self::EDITOR_TABS_ID.'-'.self::SECTIONS_TAB_ID.'-tab',
            ]));

        return $items;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Tabs::make('editor')->id(self::EDITOR_TABS_ID)->persistTabInQueryString()->columnSpanFull()->tabs([
            Tabs\Tab::make('Content')->schema([
            TranslatableForm::tabs(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.title")
                    ->label('Title')
                    ->required($locale === config('locales.fallback'))
                    ->maxLength(200)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set) use ($locale): void {
                        $set(
                            "translations.{$locale}.slug",
                            TranslatableForm::slugify($state, $locale),
                        );
                    }),

                Textarea::make("translations.{$locale}.description")
                    ->label('Description')
                    ->helperText('A short explanation shown on the Services page.')
                    ->rows(3),

                TagsInput::make("translations.{$locale}.features")
                    ->label('What is included?')
                    ->placeholder('Add an item')
                    ->helperText('Add short items such as “Content planning” or “Monthly reporting”.'),

                Section::make('Advanced (optional)')
                    ->description('Usually you do not need to change these fields.')
                    ->collapsed()
                    ->schema([
                        TextInput::make("translations.{$locale}.image_alt")
                            ->label('Image description for accessibility')
                            ->helperText('Describe the image briefly for visitors using screen readers.')
                            ->maxLength(300),
                    ]),
            ]),

            ]),
            Tabs\Tab::make('Details & media')->schema([
            Grid::make(3)->schema([
                Section::make('Display')
                    ->columnSpan(2)
                    ->schema([
                        Toggle::make('show_on_home')
                            ->label('Show this service on the home page')
                            ->helperText('Turn this off to keep it only on the Services page.')
                            ->default(true),

                        // Every service page uses the multi-section layout; this only
                        // marks the standalone web design page, which stays off the
                        // Services list and gets its own admin menu shortcut.
                        Select::make('detail_layout')
                            ->label('Services page listing')
                            ->placeholder('Listed on the Services page')
                            ->options([Service::WEB_DESIGN_LAYOUT => 'Standalone page (not listed on the Services page)'])
                            ->native(false),

                        Section::make('Advanced display settings')
                            ->description('Only change these when adjusting the site layout.')
                            ->collapsed()
                            ->columns(2)
                            ->schema([
                                TextInput::make('sort_order')
                                    ->label('Display order')
                                    ->numeric()
                                    ->default(0)
                                    ->helperText('Lower numbers appear first.'),

                                // The artwork keys ServiceOrbit.vue places on the home services band.
                                Select::make('icon')
                                    ->label('Home illustration')
                                    ->native(false)
                                    ->options(fn (): array => collect(['video', 'palette', 'share-2', 'megaphone'])
                                        ->mapWithKeys(fn (string $key): array => [$key => __("admin.section_icons.{$key}")])
                                        ->all()),
                            ]),
                    ]),

                Grid::make(1)->columnSpan(1)->schema([
                    PublicationFields::section(),

                    Section::make('Media')->schema([
                        FileUpload::make('image_path')
                            ->label('Service image')
                            ->image()
                            ->imageEditor()
                            ->directory('services')
                            ->disk('public'),
                    ]),
                ]),
            ]),

            ]),
            Tabs\Tab::make('Page sections')
                ->id(self::SECTIONS_TAB_ID)
                // Flags a draft detail page even while another tab is open.
                ->badge(fn (Get $get): ?string => self::isDetailDraft($get('detail_status')) ? PublicationStatus::Draft->getLabel() : null)
                ->badgeColor('warning')
                ->schema([
                    Section::make('Service page status')
                        ->icon('heroicon-o-eye')
                        ->iconColor(fn (Get $get): string => self::isDetailDraft($get('detail_status')) ? 'warning' : 'success')
                        ->description('Controls whether visitors can open this service’s detail page — the sections below.')
                        ->schema([
                            ToggleButtons::make('detail_status')
                                ->hiddenLabel()
                                ->options([
                                    PublicationStatus::Published->value => PublicationStatus::Published->getLabel(),
                                    PublicationStatus::Draft->value => PublicationStatus::Draft->getLabel(),
                                ])
                                ->colors([PublicationStatus::Published->value => 'success', PublicationStatus::Draft->value => 'warning'])
                                ->icons([PublicationStatus::Published->value => 'heroicon-o-globe-alt', PublicationStatus::Draft->value => 'heroicon-o-pencil-square'])
                                ->default(PublicationStatus::Published->value)
                                ->inline()
                                ->required()
                                ->live()
                                ->helperText('Draft keeps the service listed on the Services page, but its “Service details” button is disabled and the page is hidden from visitors and the sitemap. The preview link still works.'),
                        ]),
                    TranslatableForm::tabs(WebDesignForm::fields(...), 'Page section translations'),
                ]),
            Tabs\Tab::make('SEO')->schema([
            SeoSection::make(self::seoContext()),
            ]),
            ]),
        ]);
    }

    /** The form state holds either the enum (on load) or its raw value (after a change). */
    private static function isDetailDraft(mixed $state): bool
    {
        return ($state instanceof PublicationStatus ? $state->value : $state) === PublicationStatus::Draft->value;
    }

    public static function seoContext(): SeoContext
    {
        return new SeoContext(titleField: 'title', slugField: 'slug', contentFields: ['description', 'features'], pathPrefix: 'services', descriptionFallback: 'description', slugTable: 'service_translations', slugForeignKey: 'service_id', defaultPageType: 'Service', slugMaxLength: 200,
            extraContent: fn (array $translation, string $locale): string => WebDesignContent::seoHtml($translation['detail_content'] ?? [], $locale));
    }

    public static function table(Table $table): Table
    {
        return SeoTable::apply($table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->size(48),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->getStateUsing(fn (Service $record): string => (string) $record->getTranslation('title'))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'translations',
                        fn (Builder $q) => $q->where('title', 'like', "%{$search}%"),
                    ))
                    ->weight('medium'),

                Tables\Columns\TextColumn::make('status')->badge(),

                Tables\Columns\TextColumn::make('detail_status')->label('Detail page')->badge(),

                Tables\Columns\IconColumn::make('show_on_home')
                    ->label('Shown on home')
                    ->boolean(),

                Tables\Columns\TextColumn::make('projects_count')
                    ->label('Projects')
                    ->counts('projects')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('translations_count')
                    ->label('Locales')
                    ->counts('translations')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 3 ? 'success' : 'warning')
                    ->formatStateUsing(fn (int $state): string => "{$state}/3"),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(PublicationStatus::options()),
                Tables\Filters\TernaryFilter::make('show_on_home'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]));
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('seoMeta')
            ->with('translations')
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
