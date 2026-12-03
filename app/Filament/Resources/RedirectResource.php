<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resource;
use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use App\Services\Redirects\RedirectResolver;
use Closure;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Redirections (Rank Math parity): exact/regex sources, 301/302/307/308,
 * 410/451 "gone", hit counter, CSV import/export, chain/loop protection.
 * Applied by App\Http\Middleware\ApplyRedirects.
 */
final class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationGroup = 'SEO';

    protected static ?string $navigationLabel = 'Redirections';

    protected static ?string $modelLabel = 'redirection';

    protected static ?string $pluralModelLabel = 'Redirections';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        $gone = fn (Get $get): bool => in_array((int) $get('status_code'), Redirect::GONE, true);
        $host = rtrim((string) config('app.url'), '/').'/';

        return $form->schema([
            Section::make()
                ->columns(2)
                ->schema([
                    Select::make('match_type')
                        ->label('Match type')
                        ->options(['exact' => 'Exact', 'regex' => 'Regex'])
                        ->default('exact')
                        ->live()
                        ->native(false)
                        ->required(),

                    Select::make('status_code')
                        ->label('Redirection type')
                        ->options(Redirect::STATUSES)
                        ->default(301)
                        ->live()
                        ->native(false)
                        ->required(),

                    TextInput::make('source_path')
                        ->label('Source URL')
                        ->required()
                        ->maxLength(500)
                        ->columnSpanFull()
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->prefix(fn (Get $get): ?string => $get('match_type') === 'regex' ? null : $host)
                        ->dehydrateStateUsing(fn (?string $state, Get $get): string => $get('match_type') === 'regex'
                            ? trim((string) $state)
                            : Redirect::normalize((string) $state))
                        ->rule(fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                            $normalized = $get('match_type') === 'regex' ? trim((string) $value) : Redirect::normalize((string) $value);
                            if (Redirect::query()->where('source_path', $normalized)->when($record?->exists, fn ($q) => $q->whereKeyNot($record->getKey()))->exists()) {
                                $fail('A redirect already exists for this source URL.');
                            }
                            if ($get('match_type') === 'regex' && RedirectResolver::delimit((string) $value) === null) {
                                $fail('Enter a valid regular expression.');
                            }
                            if ($get('match_type') !== 'regex' && str_starts_with(Redirect::normalize((string) $value), 'admin')) {
                                $fail('Admin panel URLs cannot be redirected.');
                            }
                        })
                        ->helperText(fn (Get $get): string => $get('match_type') === 'regex'
                            ? 'Example: ^blog/(\d+)$ matches paths without a leading slash. Use $1 in the destination to reference the first capture group.'
                            : 'Enter the old URL or its path, such as /old-page. Persian characters and percent-encoded URLs are accepted.'),

                    TextInput::make('destination_path')
                        ->label('Destination URL')
                        ->maxLength(500)
                        ->columnSpanFull()
                        ->extraInputAttributes(['dir' => 'ltr'])
                        ->required(fn (Get $get): bool => ! $gone($get))
                        ->hidden($gone)
                        ->rule(fn (Get $get, ?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                            if ($get('match_type') === 'regex' || blank($value)) {
                                return;
                            }
                            $source = Redirect::normalize((string) $get('source_path'));
                            if (Redirect::normalize((string) $value) === $source && ! preg_match('#^https?://#i', (string) $value)) {
                                $fail('The destination must differ from the source.');

                                return;
                            }
                            if (app(RedirectResolver::class)->finalDestination($source, (string) $value) === null) {
                                $fail('This redirect would create a loop because its destination redirects back to the source.');
                            }
                        })
                        ->helperText('Enter an internal path such as /new-page or a full external URL. Redirect chains are shortened automatically to the final destination.'),

                    TextInput::make('notes')
                        ->label('Notes')
                        ->maxLength(500)
                        ->columnSpanFull(),

                    Toggle::make('is_active')->label('Active')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('source_path')
                    ->label('From')
                    ->searchable()
                    ->limit(60)
                    ->tooltip(fn (Redirect $r): string => $r->source_path)
                    ->extraAttributes(['dir' => 'ltr'])
                    ->copyable(),
                Tables\Columns\TextColumn::make('destination_path')
                    ->label('To')
                    ->searchable()
                    ->limit(60)
                    ->placeholder('—')
                    ->extraAttributes(['dir' => 'ltr']),
                Tables\Columns\TextColumn::make('status_code')->label('Code')->badge()
                    ->color(fn (int $state): string => in_array($state, Redirect::GONE, true) ? 'danger' : ($state === 301 || $state === 308 ? 'success' : 'warning')),
                Tables\Columns\TextColumn::make('match_type')->label('Match')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'regex' ? 'Regex' : 'Exact'),
                Tables\Columns\TextColumn::make('origin')->label('Origin')->badge()->toggleable()
                    ->formatStateUsing(fn (string $state): string => ['manual' => 'Manual', 'auto' => 'Automatic (slug change)', 'import' => 'Imported', '404' => 'From 404', '403' => 'From 403'][$state] ?? $state),
                Tables\Columns\TextColumn::make('hits')->label('Hits')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('last_hit_at')->label('Last hit')->since()->sortable()->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active')
                    ->disabled(fn (Redirect $record): bool => ! (auth()->user()?->can('update', $record) ?? false)),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
                Tables\Filters\SelectFilter::make('status_code')->label('Code')->options(Redirect::STATUSES),
                Tables\Filters\SelectFilter::make('origin')->label('Origin')
                    ->options(['manual' => 'Manual', 'auto' => 'Automatic', 'import' => 'Imported', '404' => 'From 404', '403' => 'From 403']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('deactivate')->label('Deactivate')->icon('heroicon-o-pause')
                    ->action(fn ($records) => $records->each->update(['is_active' => false])),
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }
}
