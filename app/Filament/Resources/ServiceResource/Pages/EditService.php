<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Actions\PreviewAction;
use App\Filament\Concerns\HandlesTranslations;
use App\Filament\Resources\ServiceResource;
use App\Support\WebDesignContent;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

final class EditService extends EditRecord
{
    use HandlesTranslations {
        mutateFormDataBeforeFill as private fillTranslations;
    }

    protected static string $resource = ServiceResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data = $this->fillTranslations($data);

        if ($this->getRecord()->usesWebDesignLayout()) {
            foreach ($data['translations'] ?? [] as $locale => $fields) {
                if (array_key_exists($locale, config('locales.supported'))) {
                    $data['translations'][$locale]['detail_content'] = WebDesignContent::resolve(
                        $fields['detail_content'], $locale, WebDesignContent::sharedCta($locale),
                    );
                }
            }
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            Actions\DeleteAction::make(),
            Actions\RestoreAction::make(),
            Actions\ForceDeleteAction::make(),
        ];
    }
}
