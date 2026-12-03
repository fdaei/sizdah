<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use App\Models\ContentRevision;
use App\Services\Seo\SeoAnalyzer;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * "Revisions" tab (WordPress parity): every saved change to title / excerpt
 * / body keeps the previous version; view it and restore with one click.
 * Shared by Post and Page.
 */
final class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    protected static ?string $title = 'Revisions';

    protected static ?string $icon = 'heroicon-o-clock';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        $count = $ownerRecord->revisions()->count();

        return $count > 0 ? (string) $count : null;
    }

    public function isReadOnly(): bool
    {
        return false; // restore is an action, but no create/edit form
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Date')->dateTime('Y-m-d H:i')->description(fn (ContentRevision $r): string => $r->created_at->diffForHumans()),
                Tables\Columns\TextColumn::make('user.name')->label('Author')->placeholder('—'),
                Tables\Columns\TextColumn::make('locale')->label('Language')->badge(),
                Tables\Columns\TextColumn::make('data.title')->label('Revision title')->limit(60),
                Tables\Columns\TextColumn::make('words')->label('Word count')
                    ->state(fn (ContentRevision $r): int => count(SeoAnalyzer::words(SeoAnalyzer::plain((string) ($r->data['content'] ?? ''))))),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalWidth('5xl')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (ContentRevision $record) => view('filament.revisions.preview', ['revision' => $record])),
                Tables\Actions\Action::make('restore')
                    ->label('Restore')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Restore this revision?')
                    ->modalDescription('The current text will be saved as a separate revision.')
                    ->action(function (ContentRevision $record): void {
                        $record->restore();
                        Notification::make()->success()->title('Revision restored. Refresh the page to see it.')->send();
                    }),
            ])
            ->bulkActions([]);
    }
}
