<?php

declare(strict_types=1);

namespace App\Enums;

/** Yoast "Article type". `None` suppresses the Article node. */
enum SchemaArticleType: string
{
    case Article = 'Article';
    case BlogPosting = 'BlogPosting';
    case SocialMediaPosting = 'SocialMediaPosting';
    case NewsArticle = 'NewsArticle';
    case AdvertiserContentArticle = 'AdvertiserContentArticle';
    case SatiricalArticle = 'SatiricalArticle';
    case ScholarlyArticle = 'ScholarlyArticle';
    case TechArticle = 'TechArticle';
    case Report = 'Report';
    case None = 'None';

    /** @return array<string, string> */
    public static function options(): array
    {
        $fa = [
            'Article' => 'Article', 'BlogPosting' => 'Blog post', 'SocialMediaPosting' => 'Social media post',
            'NewsArticle' => 'News article', 'AdvertiserContentArticle' => 'Advertiser content',
            'SatiricalArticle' => 'Satirical article', 'ScholarlyArticle' => 'Scholarly article', 'TechArticle' => 'Technical article',
            'Report' => 'Report', 'None' => 'None',
        ];

        return collect(self::cases())->mapWithKeys(fn (self $c): array => [$c->value => "{$fa[$c->value]} ({$c->value})"])->all();
    }
}
