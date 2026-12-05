<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\PublicationStatus;
use App\Filament\RelationManagers\RevisionsRelationManager;
use App\Filament\Resource;
use App\Filament\Resources\PageResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers\SectionsRelationManager;
use App\Filament\Support\Editor\ContentEditor;
use App\Filament\Support\PublicationFields;
use App\Filament\Support\Seo\SeoContext;
use App\Filament\Support\Seo\SeoSection;
use App\Filament\Support\Seo\SeoTable;
use App\Filament\Support\TranslatableForm;
use App\Models\Page;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Pages\PageRegistration;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Editable pages, resolved by `key`.
 *
 * The key is immutable after creation — routes and controllers resolve by it,
 * so letting an editor change it would silently 404 a live page.
 */
final class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Main pages';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Tabs::make('editor')->columnSpanFull()->tabs([
            Tabs\Tab::make('Details')->schema([
            Section::make()
                ->columns(2)
                ->schema([
                    TextInput::make('key')
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit')
                        ->helperText('Immutable identifier used by routing, e.g. "home".')
                        ->extraInputAttributes(['dir' => 'ltr']),
                ]),

            PublicationFields::section(),

            ]),
            Tabs\Tab::make('Content')->schema([
            TranslatableForm::tabs(fn (string $locale): array => [
                TextInput::make("translations.{$locale}.title")
                    ->label('Title')
                    ->required($locale === config('locales.fallback'))
                    ->maxLength(200),

                TextInput::make("translations.{$locale}.subtitle")
                    ->label('Eyebrow / subtitle')
                    ->maxLength(300),

                Textarea::make("translations.{$locale}.description")
                    ->label('Intro description')
                    ->rows(3),

                ContentEditor::make("translations.{$locale}.content", config("locales.supported.{$locale}.direction", 'rtl'))
                    ->label('Body content')
                    ->helperText('Used by legal pages. Leave empty for section-driven pages.'),
            ]),

            ]),
            Tabs\Tab::make('SEO')->schema([
            SeoSection::make(self::seoContext()),
            ]),
            ]),
        ]);
    }

    public static function seoContext(): SeoContext
    {
        return new SeoContext(titleField: 'title', contentFields: ['description', 'content'], descriptionFallback: 'description');
    }

    public static function table(Table $table): Table
    {
        return SeoTable::apply($table
            ->columns([
                Tables\Columns\TextColumn::make('key')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->getStateUsing(fn (Page $record): string => (string) $record->getTranslation('title'))
                    ->weight('medium'),

                Tables\Columns\TextColumn::make('sections_count')
                    ->label('Sections')
                    ->counts('sections')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('status')
                    ->badge(),

                Tables\Columns\TextColumn::make('translations_count')
                    ->label('Locales')
                    ->counts('translations')
                    ->badge()
                    ->color(fn (int $state): string => $state >= 3 ? 'success' : 'warning')
                    ->formatStateUsing(fn (int $state): string => "{$state}/3"),

                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime('M j, Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(PublicationStatus::options()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]));
    }

    /**
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [
            SectionsRelationManager::class,
            RevisionsRelationManager::class,
        ];
    }

    /**
     * @return array<string, PageRegistration>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPages::route('/'),
            'create' => Pages\CreatePage::route('/create'),
            'edit' => Pages\EditPage::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('seoMeta')->with('translations');
    }
}
