<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resource;
use App\Filament\Resources\InternalLinkResource\Pages;
use App\Models\InternalLink;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

/**
 * "Keyword → URL" auto internal-linking rules (Rank Math / Link Whisper style).
 * Applied when articles render; stored article content is never modified.
 */
final class InternalLinkResource extends Resource
{
    protected static ?string $model = InternalLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Automatic internal linking';

    protected static ?string $modelLabel = 'link rule';

    protected static ?string $pluralModelLabel = 'Automatic internal linking';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        $locales = collect(config('locales.supported'))->map(fn (array $c): string => $c['name'])->all();

        return $form->schema([
            Section::make()->columns(2)->schema([
                TextInput::make('keyword')->label('Keyword')->required()->maxLength(190)
                    ->helperText('Matching ignores case, zero-width non-joiners, and diacritics, and treats Arabic and Persian variants of Yeh and Kaf as equivalent.')
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('locale', $get('locale'))),
                TextInput::make('url')->label('Destination URL')->required()->maxLength(500)
                    ->regex('#^(/|https?://)#i')->extraInputAttributes(['dir' => 'ltr'])
                    ->placeholder('/services/seo or https://…'),
                Select::make('locale')->label('Language')->options($locales)->default(config('locales.default'))->required()->native(false),
                TextInput::make('max_per_page')->label('Maximum links per page')->numeric()->minValue(1)->maxValue(10)->default(1)->required(),
                Toggle::make('is_active')->label('Active')->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('keyword')
            ->columns([
                Tables\Columns\TextColumn::make('keyword')->label('Keyword')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('url')->label('Destination')->limit(50)->extraAttributes(['dir' => 'ltr']),
                Tables\Columns\TextColumn::make('locale')->label('Language')->badge(),
                Tables\Columns\TextColumn::make('max_per_page')->label('Maximum'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->filters([Tables\Filters\TernaryFilter::make('is_active')->label('Status')])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\DeleteBulkAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInternalLinks::route('/'),
            'create' => Pages\CreateInternalLink::route('/create'),
            'edit' => Pages\EditInternalLink::route('/{record}/edit'),
        ];
    }
}
