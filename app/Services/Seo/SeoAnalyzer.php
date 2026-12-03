<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Yoast-style SEO + readability analysis, Persian-aware.
 *
 * Single source of truth: the admin SEO tab renders these results live (via
 * Filament reactive state) and the save hook stores the two scores on
 * seo_meta for the resource-table column/filter.
 *
 * Persian handling: Arabic ي/ك are normalised to Persian ی/ک, diacritics and
 * tatweel stripped, ZWNJ (نیم‌فاصله) treated as a word joiner when matching
 * keyphrases ("بازاریابی‌دیجیتال" matches "بازاریابی دیجیتال"), and Persian
 * punctuation (؟ ؛ ،) counts for sentence/word splitting.
 *
 * Each check yields good|ok|bad; score = weighted mean (9/6/3 like Yoast),
 * scaled to 0–100.
 */
final class SeoAnalyzer
{
    public const GOOD = 'good';

    public const OK = 'ok';

    public const BAD = 'bad';

    /** Persian + common Arabic-script transition words (Yoast's list concept). */
    private const TRANSITION_WORDS = [
        'اما', 'ولی', 'بنابراین', 'درنتیجه', 'در نتیجه', 'همچنین', 'علاوه بر این', 'به علاوه',
        'سپس', 'پس', 'زیرا', 'چون', 'چرا که', 'در حالی که', 'درحالیکه', 'با این حال', 'باوجوداین',
        'با وجود این', 'به عنوان مثال', 'برای مثال', 'مثلا', 'مثلاً', 'به طور خلاصه', 'در نهایت',
        'درنهایت', 'سرانجام', 'نخست', 'اول', 'دوم', 'سوم', 'همچنان', 'از طرفی', 'از طرف دیگر',
        'از سوی دیگر', 'در مقابل', 'به همین دلیل', 'به این ترتیب', 'بعد از آن', 'قبل از آن',
        'یعنی', 'به عبارت دیگر', 'در واقع', 'درواقع', 'البته', 'به‌علاوه', 'به‌عنوان مثال',
        'به‌طور خلاصه', 'به‌همین‌دلیل', 'از این رو', 'ازاین‌رو', 'لذا', 'در ضمن', 'ضمناً',
        'however', 'therefore', 'because', 'also', 'moreover', 'finally', 'for example',
    ];

    /**
     * @param  array{
     *   keyword?: ?string, secondary?: array<int,string>|null, title?: ?string,
     *   description?: ?string, slug?: ?string, content?: ?string,
     *   cornerstone?: bool, siteHost?: ?string, usedElsewhere?: bool
     * }  $in
     * @return array{seo: array{score:int, checks: list<array{id:string,status:string,text:string}>},
     *               readability: array{score:int, checks: list<array{id:string,status:string,text:string}>}}
     */
    public static function analyze(array $in): array
    {
        $html = (string) ($in['content'] ?? '');
        $text = self::plain($html);
        $words = self::words($text);

        return [
            'seo' => self::score(self::seoChecks($in, $html, $text, $words)),
            'readability' => self::score(self::readabilityChecks($html, $text, $words)),
        ];
    }

    /**
     * @return list<array{id:string,status:string,text:string}>
     */
    private static function seoChecks(array $in, string $html, string $text, array $words): array
    {
        $kw = self::normalize((string) ($in['keyword'] ?? ''));
        $title = (string) ($in['title'] ?? '');
        $desc = (string) ($in['description'] ?? '');
        $slug = urldecode((string) ($in['slug'] ?? ''));
        $cornerstone = (bool) ($in['cornerstone'] ?? false);
        $wordCount = count($words);
        $c = [];

        // ── Keyphrase checks ────────────────────────────────────────────
        if ($kw === '') {
            $c[] = self::bad('keyphrase', 'Add a focus keyphrase to run the keyphrase checks.');
        } else {
            $kwWords = count(self::words($kw));
            $c[] = $kwWords <= 4
                ? self::good('keyphrase_length', "Focus keyphrase: {$kwWords} words.")
                : self::ok('keyphrase_length', "Focus keyphrase: {$kwWords} words. Aim for four or fewer.");

            $titleN = self::normalize($title);
            $c[] = match (true) {
                $titleN !== '' && str_starts_with($titleN, $kw) => self::good('keyphrase_title', 'The SEO title starts with the focus keyphrase.'),
                self::contains($titleN, $kw) => self::ok('keyphrase_title', 'Move the focus keyphrase closer to the start of the SEO title.'),
                default => self::bad('keyphrase_title', 'Add the focus keyphrase to the SEO title.'),
            };

            $c[] = self::contains(self::normalize(self::firstParagraph($html)), $kw)
                ? self::good('keyphrase_intro', 'The focus keyphrase appears in the first paragraph.')
                : self::bad('keyphrase_intro', 'Add the focus keyphrase to the first paragraph.');

            $c[] = self::contains(self::normalize($desc), $kw)
                ? self::good('keyphrase_meta', 'The meta description includes the focus keyphrase.')
                : self::bad('keyphrase_meta', 'Add the focus keyphrase to the meta description.');

            $slugN = self::normalize(str_replace(['-', '_'], ' ', $slug));
            $c[] = self::contains($slugN, $kw)
                ? self::good('keyphrase_slug', 'The slug includes the focus keyphrase.')
                : self::ok('keyphrase_slug', 'Consider including the focus keyphrase in the slug.');

            $headings = self::headings($html);
            if ($headings === []) {
                $c[] = self::ok('keyphrase_subheadings', 'Add H2 or H3 subheadings to organize the content.');
            } else {
                $hits = count(array_filter($headings, fn (string $h): bool => self::contains(self::normalize($h), $kw)));
                $ratio = $hits / count($headings);
                $c[] = match (true) {
                    $ratio >= 0.3 && $ratio <= 0.75 => self::good('keyphrase_subheadings', "The focus keyphrase appears in {$hits} subheadings."),
                    $hits > 0 => self::ok('keyphrase_subheadings', "The focus keyphrase appears in {$hits} of ".count($headings).' subheadings. Aim for 30% to 75%.'),
                    default => self::bad('keyphrase_subheadings', 'Include the focus keyphrase in a relevant subheading.'),
                };
            }

            if ($wordCount > 0) {
                $occ = self::occurrences(self::normalize($text), $kw);
                $density = $occ * $kwWords / $wordCount * 100;
                $d = number_format($density, 1);
                $c[] = match (true) {
                    $density >= 0.5 && $density <= 3 => self::good('keyphrase_density', "Keyphrase density: {$d}% ({$occ} occurrences)."),
                    $density > 3 => self::bad('keyphrase_density', "Keyphrase density: {$d}%. Reduce repetition to 3% or less."),
                    default => self::bad('keyphrase_density', "Keyphrase density: {$d}% ({$occ} occurrences). Aim for at least 0.5%."),
                };
            }

            if (($in['usedElsewhere'] ?? false) === true) {
                $c[] = self::bad('previously_used', 'Another item already uses this focus keyphrase.');
            } else {
                $c[] = self::good('previously_used', 'This focus keyphrase is unique.');
            }

            $images = self::images($html);
            if ($images !== []) {
                $alts = array_filter($images, fn (string $alt): bool => self::contains(self::normalize($alt), $kw));
                $c[] = $alts !== []
                    ? self::good('image_keyphrase', 'The focus keyphrase appears in image alt text.')
                    : self::ok('image_keyphrase', 'Include the focus keyphrase in alt text where it describes the image.');
            }
        }

        // ── Content checks (independent of keyphrase) ───────────────────

        // Yoast "Single title": the page title is already the H1.
        $h1 = preg_match_all('/<h1\b/iu', $html);
        $c[] = $h1 === 0
            ? self::good('single_title', 'The page title is the only H1.')
            : self::bad('single_title', "The body contains {$h1} extra H1 headings. Use H2 to H6 for body headings so the page title is the only H1.");

        $min = $cornerstone ? 900 : 300;
        $c[] = match (true) {
            $wordCount >= $min => self::good('text_length', "Text length: {$wordCount} words."),
            $wordCount >= (int) ($min * 0.8) => self::ok('text_length', "Text length: {$wordCount} words. Aim for at least {$min}."),
            default => self::bad('text_length', "Text length: {$wordCount} words. Aim for at least {$min} words".($cornerstone ? ' for cornerstone content.' : '.')),
        };

        [$internal, $outbound] = self::links($html, $in['siteHost'] ?? null);
        $c[] = $internal > 0
            ? self::good('internal_links', "Internal links: {$internal}.")
            : self::bad('internal_links', 'Add a link to related content on this site.');
        $c[] = $outbound > 0
            ? self::good('outbound_links', "Outbound links: {$outbound}.")
            : self::ok('outbound_links', 'The content has no outbound links.');

        $images = self::images($html);
        if ($images === []) {
            $c[] = self::ok('images', 'The content has no images.');
        } else {
            $missing = count(array_filter($images, fn (string $a): bool => trim($a) === ''));
            $c[] = $missing === 0
                ? self::good('images', 'All images have alt text.')
                : self::bad('images', "Images missing alt text: {$missing}.");
        }

        $tLen = mb_strlen(trim($title));
        $c[] = match (true) {
            $tLen === 0 => self::bad('title_width', 'Add an SEO title.'),
            $tLen < 30 => self::ok('title_width', "SEO title: {$tLen} characters. Aim for at least 30."),
            $tLen <= 60 => self::good('title_width', "SEO title: {$tLen} characters."),
            default => self::bad('title_width', "SEO title: {$tLen} characters. Shorten it to 60 or fewer to reduce truncation in search."),
        };

        $dLen = mb_strlen(trim($desc));
        $c[] = match (true) {
            $dLen === 0 => self::bad('meta_length', 'Add a meta description. Search engines may otherwise use an excerpt from the page.'),
            $dLen < 120 => self::ok('meta_length', "Meta description: {$dLen} characters. Aim for 120–156."),
            $dLen <= 156 => self::good('meta_length', "Meta description: {$dLen} characters."),
            default => self::ok('meta_length', "Meta description: {$dLen} characters. Shorten it to 156 or fewer to reduce truncation."),
        };

        foreach (array_filter((array) ($in['secondary'] ?? [])) as $related) {
            $r = self::normalize((string) $related);
            if ($r === '') {
                continue;
            }
            $c[] = self::contains(self::normalize($text), $r)
                ? self::good('related_'.md5($r), "Related keyphrase “{$related}” appears in the content.")
                : self::ok('related_'.md5($r), "Related keyphrase “{$related}” is missing from the content.");
        }

        return $c;
    }

    /**
     * @return list<array{id:string,status:string,text:string}>
     */
    private static function readabilityChecks(string $html, string $text, array $words): array
    {
        $c = [];
        $sentences = self::sentences($text);
        $wordCount = count($words);

        if ($wordCount < 50) {
            return [self::bad('not_enough_content', 'Write at least 50 words to run the readability analysis.')];
        }

        // Sentence length: ≤25% of sentences over 20 words.
        $long = count(array_filter($sentences, fn (string $s): bool => count(self::words($s)) > 20));
        $pct = $sentences === [] ? 0 : round($long / count($sentences) * 100);
        $c[] = match (true) {
            $pct <= 25 => self::good('sentence_length', "Sentences longer than 20 words: {$pct}%."),
            $pct <= 30 => self::ok('sentence_length', "Sentences longer than 20 words: {$pct}%. Aim for 25% or fewer."),
            default => self::bad('sentence_length', "Sentences longer than 20 words: {$pct}%. Shorten some sentences."),
        };

        // Paragraph length: none over 150 words.
        $paragraphs = self::paragraphs($html);
        $longP = count(array_filter($paragraphs, fn (string $p): bool => count(self::words($p)) > 150));
        $c[] = $longP === 0
            ? self::good('paragraph_length', 'All paragraphs are 150 words or fewer.')
            : self::bad('paragraph_length', "Paragraphs longer than 150 words: {$longP}. Split them into shorter paragraphs.");

        // Subheading distribution: no run of >300 words without a subheading.
        if ($wordCount > 300) {
            $chunks = preg_split('/<h[2-6][^>]*>.*?<\/h[2-6]>/isu', $html) ?: [$html];
            $over = count(array_filter($chunks, fn (string $ch): bool => count(self::words(self::plain($ch))) > 300));
            $c[] = $over === 0
                ? self::good('subheading_distribution', 'Subheadings divide the text into sections of 300 words or fewer.')
                : self::bad('subheading_distribution', "Sections longer than 300 words: {$over}. Break them up with subheadings.");
        } else {
            $c[] = self::good('subheading_distribution', 'The text is short enough to read without additional subheadings.');
        }

        // Transition words: ≥30% of sentences.
        if (count($sentences) > 0) {
            $tw = array_map(self::normalize(...), self::TRANSITION_WORDS);
            $withTw = count(array_filter($sentences, function (string $s) use ($tw): bool {
                $n = ' '.self::normalize($s).' ';
                foreach ($tw as $w) {
                    if (str_contains($n, ' '.$w.' ')) {
                        return true;
                    }
                }

                return false;
            }));
            $tp = round($withTw / count($sentences) * 100);
            $c[] = match (true) {
                $tp >= 30 => self::good('transition_words', "Sentences with transition words: {$tp}%."),
                $tp >= 20 => self::ok('transition_words', "Sentences with transition words: {$tp}%. Aim for at least 30%."),
                default => self::bad('transition_words', "Sentences with transition words: {$tp}%. Use more transitions to connect ideas."),
            };
        }

        // Consecutive sentences starting with the same word (≥3 in a row).
        $run = 1;
        $maxRun = 1;
        $prev = null;
        foreach ($sentences as $s) {
            $first = self::words($s)[0] ?? null;
            $run = ($first !== null && $first === $prev) ? $run + 1 : 1;
            $maxRun = max($maxRun, $run);
            $prev = $first;
        }
        $c[] = $maxRun < 3
            ? self::good('consecutive_sentences', 'Sentence openings are varied.')
            : self::bad('consecutive_sentences', "{$maxRun} consecutive sentences start with the same word. Vary their openings.");

        return $c;
    }

    // ── Text utilities ─────────────────────────────────────────────────

    public static function normalize(string $s): string
    {
        $s = strtr($s, ['ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه', 'أ' => 'ا', 'إ' => 'ا', 'ٱ' => 'ا', "\u{0640}" => '']);
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $s) ?? $s; // diacritics
        $s = str_replace(["\u{200C}", "\u{200D}", "\u{00A0}"], ' ', $s);    // ZWNJ/ZWJ/nbsp
        $s = mb_strtolower($s);
        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s) ?? $s;

        return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
    }

    /** @return list<string> */
    public static function words(string $text): array
    {
        $n = self::normalize($text);

        return $n === '' ? [] : explode(' ', $n);
    }

    public static function plain(string $html): string
    {
        $html = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/isu', ' ', $html) ?? $html;
        $html = preg_replace('/<\/(p|h[1-6]|li|div|blockquote|br)\s*>|<br\s*\/?>/iu', "$0\n", $html) ?? $html;

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** @return list<string> */
    private static function sentences(string $text): array
    {
        $parts = preg_split('/(?<=[.!?؟!…])\s+|\n+/u', $text) ?: [];

        return array_values(array_filter(array_map('trim', $parts), fn (string $s): bool => self::words($s) !== []));
    }

    /** @return list<string> */
    private static function paragraphs(string $html): array
    {
        if (preg_match_all('/<p[^>]*>(.*?)<\/p>/isu', $html, $m) > 0) {
            return array_map(self::plain(...), $m[1]);
        }

        return array_values(array_filter(preg_split('/\n\s*\n/u', self::plain($html)) ?: []));
    }

    private static function firstParagraph(string $html): string
    {
        return self::paragraphs($html)[0] ?? mb_substr(self::plain($html), 0, 600);
    }

    /** @return list<string> */
    private static function headings(string $html): array
    {
        preg_match_all('/<h[2-6][^>]*>(.*?)<\/h[2-6]>/isu', $html, $m);

        return array_map(self::plain(...), $m[1]);
    }

    /** @return list<string> alt texts ('' when missing) */
    private static function images(string $html): array
    {
        preg_match_all('/<img\b[^>]*>/iu', $html, $m);

        return array_map(
            fn (string $tag): string => preg_match('/\balt\s*=\s*(["\'])(.*?)\1/iu', $tag, $a) ? $a[2] : '',
            $m[0],
        );
    }

    /** @return array{0:int,1:int} [internal, outbound] */
    private static function links(string $html, ?string $siteHost): array
    {
        preg_match_all('/<a\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1/iu', $html, $m);
        $siteHost ??= parse_url((string) config('app.url'), PHP_URL_HOST);
        $internal = $outbound = 0;

        foreach ($m[2] as $href) {
            if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript):/i', $href)) {
                continue;
            }
            $host = parse_url($href, PHP_URL_HOST);
            ($host === null || $host === false || $host === $siteHost) ? $internal++ : $outbound++;
        }

        return [$internal, $outbound];
    }

    public static function contains(string $haystack, string $needle): bool
    {
        return $needle !== '' && str_contains(' '.$haystack.' ', ' '.$needle.' ')
            // Persian suffixes (ها، های، ی، ای) attach to the word; accept prefix matches.
            || ($needle !== '' && preg_match('/(^|\s)'.preg_quote($needle, '/').'/u', $haystack) === 1);
    }

    private static function occurrences(string $haystack, string $needle): int
    {
        return $needle === '' ? 0 : preg_match_all('/(^|\s)'.preg_quote($needle, '/').'/u', $haystack);
    }

    /**
     * @param  list<array{id:string,status:string,text:string}>  $checks
     * @return array{score:int, checks: list<array{id:string,status:string,text:string}>}
     */
    public static function score(array $checks): array
    {
        $points = [self::GOOD => 9, self::OK => 6, self::BAD => 3];
        $sum = array_sum(array_map(fn (array $c): int => $points[$c['status']], $checks));
        $score = $checks === [] ? 0 : (int) round(($sum - 3 * count($checks)) / (6 * count($checks)) * 100);

        // Bad first, like Yoast's "Problems / Improvements / Good results" grouping.
        usort($checks, fn (array $a, array $b): int => array_search($a['status'], [self::BAD, self::OK, self::GOOD], true)
            <=> array_search($b['status'], [self::BAD, self::OK, self::GOOD], true));

        return ['score' => $score, 'checks' => $checks];
    }

    private static function good(string $id, string $text): array
    {
        return ['id' => $id, 'status' => self::GOOD, 'text' => $text];
    }

    private static function ok(string $id, string $text): array
    {
        return ['id' => $id, 'status' => self::OK, 'text' => $text];
    }

    private static function bad(string $id, string $text): array
    {
        return ['id' => $id, 'status' => self::BAD, 'text' => $text];
    }
}
