<?php

declare(strict_types=1);

namespace App\Enums;

/** Yoast "Page type" (+ Rank Math extras). Values are schema.org @types. */
enum SchemaPageType: string
{
    case WebPage = 'WebPage';
    case ItemPage = 'ItemPage';
    case AboutPage = 'AboutPage';
    case FAQPage = 'FAQPage';
    case QAPage = 'QAPage';
    case ProfilePage = 'ProfilePage';
    case ContactPage = 'ContactPage';
    case MedicalWebPage = 'MedicalWebPage';
    case CollectionPage = 'CollectionPage';
    case CheckoutPage = 'CheckoutPage';
    case RealEstateListing = 'RealEstateListing';
    case SearchResultsPage = 'SearchResultsPage';
    case Service = 'Service';
    case CreativeWork = 'CreativeWork';

    /** @return array<string, string> */
    public static function options(): array
    {
        $fa = [
            'WebPage' => 'Web page', 'ItemPage' => 'Item page', 'AboutPage' => 'About page',
            'FAQPage' => 'FAQ page', 'QAPage' => 'Q&A page', 'ProfilePage' => 'Profile page',
            'ContactPage' => 'Contact page', 'MedicalWebPage' => 'Medical web page', 'CollectionPage' => 'Collection or archive page',
            'CheckoutPage' => 'Checkout page', 'RealEstateListing' => 'Real estate listing', 'SearchResultsPage' => 'Search results',
            'Service' => 'Service', 'CreativeWork' => 'Creative work',
        ];

        return collect(self::cases())->mapWithKeys(fn (self $c): array => [$c->value => "{$fa[$c->value]} ({$c->value})"])->all();
    }
}
