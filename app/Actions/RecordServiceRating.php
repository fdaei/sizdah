<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Post;
use App\Models\Service;
use App\Models\ServiceRating;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

/**
 * Stores one pending rated question per visitor per service or article. A
 * repeat submission from the same visitor is ignored (returns false) rather
 * than overwriting, so a single person cannot drift the average. Rows stay
 * pending until an admin approves them; support can then publish a reply.
 */
final class RecordServiceRating
{
    /** Validation for the visible fields of the rated Q&A form. */
    public const REVIEW_RULES = [
        'name' => ['required', 'string', 'max:120'],
        'brand_name' => ['nullable', 'string', 'max:120'],
        'message' => ['required', 'string', 'max:2000'],
    ];

    /** @param array{name?: string, brand_name?: string|null, message?: string} $review */
    public function __invoke(Service|Post $subject, int $rating, ?string $ip, ?string $userAgent, array $review = []): bool
    {
        try {
            ServiceRating::query()->create([
                ...Arr::only($review, ['name', 'brand_name', 'message']),
                ...($subject instanceof Post ? ['post_id' => $subject->getKey()] : ['service_id' => $subject->getKey()]),
                'rating' => max(1, min(5, $rating)),
                'voter_hash' => ServiceRating::voterHash($ip, $userAgent),
            ]);

            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
