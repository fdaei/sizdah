<?php

declare(strict_types=1);

namespace App\Filament\Resources\ForbiddenLogResource\Pages;

use App\Filament\Resources\ForbiddenLogResource;
use App\Models\ForbiddenLog;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

final class ListForbiddenLogs extends ListRecords
{
    protected static string $resource = ForbiddenLogResource::class;

    public function getSubheading(): ?string
    {
        return 'This log records public URLs that returned 403 since monitoring began. Select URLs and enter a destination to create active redirects.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('clear')->label('Clear log')->color('danger')
                ->icon('heroicon-o-trash')->requiresConfirmation()
                ->action(fn () => ForbiddenLog::query()->delete()),
        ];
    }
}
