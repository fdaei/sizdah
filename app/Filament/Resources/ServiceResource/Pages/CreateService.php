<?php

declare(strict_types=1);

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Concerns\HandlesTranslations;
use App\Filament\Resources\ServiceResource;
use App\Filament\Support\WebDesignForm;
use Filament\Resources\Pages\CreateRecord;

final class CreateService extends CreateRecord
{
    use HandlesTranslations;

    protected static string $resource = ServiceResource::class;

    /**
     * Every service page uses the multi-section layout, so a new service starts
     * with its default sections in the editor instead of an empty page.
     */
    protected function afterFill(): void
    {
        foreach (array_keys(config('locales.supported')) as $locale) {
            if (blank(data_get($this->data, "translations.{$locale}.detail_content.packages.columns"))) {
                data_set($this->data, "translations.{$locale}.detail_content", WebDesignForm::initialFormState($locale));
            }
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
