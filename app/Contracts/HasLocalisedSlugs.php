<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Implemented by models whose slug differs per locale (Post, Project, Page).
 *
 * Lets URL generators choose the entity's translated slug.
 */
interface HasLocalisedSlugs
{
    /**
     * The slug for the given locale, falling back to the default locale's slug
     * when no translation exists.
     */
    public function slugForLocale(string $locale): string;
}
