<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resource;
use App\Filament\Resources\ServiceRatingResource\Pages;
use App\Models\ServiceRating;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Moderation queue for the rated Q&A on service pages and under articles.
 * Only approved rows are public; support answers with "Reply", shown under
 * the question on the site. Approved service ratings feed the public average
 * and the AggregateRating schema; article questions become Comment schema.
 */
final class ServiceRatingResource extends Resource
{
    protected static ?string $model = ServiceRating::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Messages';

    protected static ?string $navigationLabel = 'Questions & reviews';

    protected static ?string $modelLabel = 'Question';

    protected static ?string $pluralModelLabel = 'Questions & reviews';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = ServiceRating::query()->whereNull('approved_at')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['service.translations', 'post.translations']))
            ->columns([
                Tables\Columns\TextColumn::make('subject')->label('Service / article')
                    ->state(fn (ServiceRating $r): string => (string) ($r->service?->getTranslation('title') ?? $r->post?->getTranslation('title')))
                    ->description(fn (ServiceRating $r): string => $r->post_id !== null ? 'Article' : 'Service')
                    ->wrap(),
                Tables\Columns\TextColumn::make('rating')->label('Rating')->sortable()
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state)),
                Tables\Columns\TextColumn::make('name')->label('Name'),
                Tables\Columns\TextColumn::make('brand_name')->label('Brand name'),
                Tables\Columns\TextColumn::make('message')->label('Question / review')->wrap(),
                Tables\Columns\TextColumn::make('reply')->label('Support reply')->wrap()->limit(160)->placeholder('Not answered'),
                Tables\Columns\IconColumn::make('approved_at')->label('Approved')->boolean()
                    ->state(fn (ServiceRating $r): bool => $r->approved_at !== null),
                Tables\Columns\TextColumn::make('created_at')->label('Date')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('approved_at')->label('Status')->nullable()
                    ->trueLabel('Approved')->falseLabel('Pending approval'),
                Tables\Filters\TernaryFilter::make('replied')->label('Reply')
                    ->trueLabel('Answered')->falseLabel('Not answered')
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('reply')->where('reply', '!=', ''),
                        false: fn ($query) => $query->where(fn ($q) => $q->whereNull('reply')->orWhere('reply', '')),
                    ),
                Tables\Filters\SelectFilter::make('type')->label('Where')
                    ->options(['service' => 'Service pages', 'post' => 'Articles'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'service' => $query->whereNotNull('service_id'),
                        'post' => $query->whereNotNull('post_id'),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('service_id')->label('Service')->relationship('service', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => (string) $record->getTranslation('title')),
            ])
            ->actions([
                Tables\Actions\Action::make('reply')
                    ->label(fn (ServiceRating $r): string => $r->hasReply() ? 'Edit reply' : 'Reply')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')->color('primary')
                    ->modalHeading('Support reply')
                    ->modalDescription(fn (ServiceRating $r): string => (string) $r->message)
                    ->fillForm(fn (ServiceRating $r): array => ['reply' => $r->reply, 'approve' => true])
                    ->form([
                        Textarea::make('reply')->label('Reply (shown publicly under the question)')->rows(5)->maxLength(3000),
                        Toggle::make('approve')->label('Publish the question with this reply')->default(true)
                            ->visible(fn (ServiceRating $r): bool => $r->approved_at === null),
                    ])
                    ->action(function (ServiceRating $r, array $data): void {
                        $reply = trim((string) ($data['reply'] ?? ''));
                        $r->update([
                            'reply' => $reply === '' ? null : $reply,
                            'replied_at' => $reply === '' ? null : ($r->reply === $reply ? $r->replied_at : now()),
                            'approved_at' => $r->approved_at ?? (($data['approve'] ?? false) ? now() : null),
                        ]);
                    }),
                Tables\Actions\Action::make('approve')->label('Approve')->icon('heroicon-o-check')->color('success')
                    ->visible(fn (ServiceRating $r): bool => $r->approved_at === null)
                    ->action(fn (ServiceRating $r) => $r->update(['approved_at' => now()])),
                Tables\Actions\Action::make('unapprove')->label('Revoke approval')->icon('heroicon-o-x-mark')->color('gray')
                    ->visible(fn (ServiceRating $r): bool => $r->approved_at !== null)
                    ->action(fn (ServiceRating $r) => $r->update(['approved_at' => null])),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('approve_all')->label('Approve selected reviews')->icon('heroicon-o-check')
                    ->action(fn (Collection $records) => $records->each->update(['approved_at' => now()]))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListServiceRatings::route('/')];
    }
}
