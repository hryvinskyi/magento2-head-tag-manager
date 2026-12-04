<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Model\Page;

use Hryvinskyi\HeadTagManager\Api\Page\HeadPlaceholderInterface;

/**
 * Writes the head elements where a page's placeholder stands, and never ahead of the page's encoding declaration
 *
 * The placeholder is the comment the module's head template prints. A browser looks for the meta tag that declares
 * a page's character encoding only in the first 1024 bytes, so that tag has to stay at the top of the head. Where a
 * theme's head prints the placeholder ahead of it, elements written at the placeholder would push the declaration
 * down by their whole length. There the declaration is moved up to where the placeholder stands and the elements
 * follow it, each on its own line. Everything else keeps its order: what the theme printed between the placeholder
 * and the declaration still follows the elements. A placeholder that follows the declaration, and one in a head that
 * declares no encoding, takes the elements where it stands, and so does any placeholder when there are no elements.
 *
 * A declaration is a meta tag that names a `charset`, as an attribute of its own or inside the `content` of the
 * content-type form. Only the first one counts, and only in the head the placeholder stands in: once a declaration
 * or the closing `</head>` has gone by, nothing moves. The text of a script, a style or a comment is not markup, so
 * a tag spelled there, a closing `</head>` included, is passed over, and a `>` inside a quoted attribute value does
 * not end a tag. Markup that never closes its head is filled where the placeholder stands.
 *
 * The elements are written once. Every further placeholder is removed from the page, so neither the page nor its
 * cached copy ever shows one.
 */
class HeadPlaceholder implements HeadPlaceholderInterface
{
    private const MARKUP = '<!-- {{HRYVINSKYI:PLACEHOLDER:HEAD_ADDITIONAL}} -->';
    private const HEAD_END = '</head>';

    /**
     * A script, a style or a comment together with its text; or a whole meta tag, as the first group; or the tag
     * that closes the head, as the second
     */
    private const LANDMARK_PATTERN = '~<script\b.*?</script\s*>|<style\b.*?</style\s*>|<!--.*?-->'
        . '|(<meta\b(?>"[^"]*"|\'[^\']*\'|[^>"\']+)*+>)|(</head\s*>)~is';

    /**
     * The name of the encoding followed by its value, anywhere in a meta tag
     */
    private const ENCODING_PATTERN = '~\bcharset\s*=~i';

    /**
     * @inheritDoc
     */
    public function isIn(string $html): bool
    {
        return str_contains($html, self::MARKUP);
    }

    /**
     * @inheritDoc
     */
    public function fill(string $html, string $elements): string
    {
        $start = strpos($html, self::MARKUP);
        if ($start === false) {
            return $html;
        }

        $before = substr($html, 0, $start);
        $after = str_replace(self::MARKUP, '', substr($html, $start + strlen(self::MARKUP)));
        $lines = rtrim($elements);
        $declaration = $lines === '' ? null : $this->declarationBehindThePlaceholder($before, $after);
        if ($declaration === null) {
            return $before . $elements . $after;
        }

        return $before . substr($after, $declaration['start'], $declaration['end'] - $declaration['start']) . "\n"
            . $lines . "\n"
            . ltrim(substr($after, 0, $declaration['start']) . substr($after, $declaration['end']));
    }

    /**
     * Find the encoding declaration when the placeholder stands ahead of it in the same head
     *
     * @param string $before the page as far as the placeholder
     * @param string $after the page behind the placeholder
     * @return array{start: int, end: int}|null where the declaration stands in the page behind the placeholder
     */
    private function declarationBehindThePlaceholder(string $before, string $after): ?array
    {
        if ($this->firstLandmark($before) !== null) {
            return null;
        }

        $landmark = $this->firstLandmark($after);
        if ($landmark === null || !$landmark['declares_encoding']) {
            return null;
        }

        if (stripos($after, self::HEAD_END, $landmark['end']) === false) {
            return null;
        }

        return ['start' => $landmark['start'], 'end' => $landmark['end']];
    }

    /**
     * Find the encoding declaration or the tag that closes the head, whichever the markup holds first
     *
     * @param string $markup a part of the page
     * @return array{start: int, end: int, declares_encoding: bool}|null null when the markup holds neither
     */
    private function firstLandmark(string $markup): ?array
    {
        $offset = 0;
        while (preg_match(self::LANDMARK_PATTERN, $markup, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            [$text, $start] = $match[0];
            $offset = $start + strlen($text);
            if (isset($match[2])) {
                return ['start' => $start, 'end' => $offset, 'declares_encoding' => false];
            }
            if (isset($match[1]) && preg_match(self::ENCODING_PATTERN, $match[1][0]) === 1) {
                return ['start' => $start, 'end' => $offset, 'declares_encoding' => true];
            }
        }

        return null;
    }
}
