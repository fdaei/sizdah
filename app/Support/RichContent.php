<?php

declare(strict_types=1);

namespace App\Support;

use App\Filament\Support\Editor\ContentEditor;
use App\Services\Content\HtmlFragment;

/**
 * Admin-authored rich text -> HTML for the public site.
 *
 * The Tiptap editor stores custom blocks (e.g. Aparat) as <tiptap-block>
 * placeholders; only then is the content run through the package converter,
 * and existing links are normalized for the public site.
 */
final class RichContent
{
    /** Recover plain text from documents saved by older versions of the editor. */
    public static function plain(string|array|null $value): string
    {
        $document = is_array($value) ? $value : json_decode((string) $value, true);
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : (string) $value;
        if (! is_array($document) || ($document['type'] ?? null) !== 'doc' || ! is_array($document['content'] ?? null)) {
            return $value;
        }

        $text = static function (array $node) use (&$text): string {
            if (($node['type'] ?? null) === 'text') {
                return is_string($node['text'] ?? null) ? $node['text'] : '';
            }
            if (($node['type'] ?? null) === 'hardBreak') {
                return "\n";
            }
            $children = array_filter($node['content'] ?? [], 'is_array');
            $separator = in_array($node['type'] ?? '', ['doc', 'bulletList', 'orderedList'], true) ? "\n" : '';

            return implode($separator, array_map($text, $children));
        };

        return $text($document);
    }

    public static function render(?string $html): string
    {
        $html = (string) $html;

        if (str_contains($html, '<tiptap-block')) {
            $html = (string) tiptap_converter()->blocks(ContentEditor::BLOCKS)->asHTML($html);
        }

        if (stripos($html, 'href') === false || ! preg_match('~(?:f|%66)(?:a|%61)~', $html)) {
            return $html;
        }

        $fragment = new HtmlFragment($html);
        $changed = false;
        foreach ($fragment->xpath->query('.//a[@href]', $fragment->root) as $link) {
            $href = $link->getAttribute('href');
            $normalized = PublicUrl::withoutLegacyPrefix($href);
            if ($normalized !== $href) {
                $link->setAttribute('href', $normalized);
                $changed = true;
            }
        }

        return $changed ? $fragment->html() : $html;
    }
}
