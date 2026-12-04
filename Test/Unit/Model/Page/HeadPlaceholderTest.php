<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Test\Unit\Model\Page;

use Hryvinskyi\HeadTagManager\Model\Page\HeadPlaceholder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where a page's head elements are written: at the placeholder, and never ahead of the encoding declaration
 *
 * A row's page is cut down to what decides the rule: the tags around the placeholder and the end of the head.
 */
class HeadPlaceholderTest extends TestCase
{
    private const PLACEHOLDER = '<!-- {{HRYVINSKYI:PLACEHOLDER:HEAD_ADDITIONAL}} -->';
    private const PRECONNECT = '<link rel="preconnect" href="https://cdn.example">';
    private const SCRIPT = '<script src="/consent.js"></script>';
    private const ELEMENTS = self::PRECONNECT . "\n" . self::SCRIPT . "\n";

    /**
     * @return array<string, array{string, string, string}> a page, the rendered elements, the page that results
     */
    public static function pages(): array
    {
        $p = self::PLACEHOLDER;
        $lines = "\n" . self::PRECONNECT . "\n" . self::SCRIPT . "\n";
        $document = '<script>var d = \'<html><head><meta charset="x"></head><body></body></html>\';</script>';

        return [
            'behind the declaration, the placeholder takes the elements where it stands' => [
                '<html><head><meta charset="utf-8"/>' . "\n" . '<title>T</title>' . $p . '</head><body></body></html>',
                self::ELEMENTS,
                '<html><head><meta charset="utf-8"/>' . "\n" . '<title>T</title>' . self::ELEMENTS
                    . '</head><body></body></html>',
            ],
            'behind the declaration, a later tag that only names an encoding is not taken for it' => [
                '<head><meta charset="utf-8">' . $p . '<meta name="description" content="charset=utf-8 pages">'
                    . '<title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8">' . self::ELEMENTS
                    . '<meta name="description" content="charset=utf-8 pages"><title>T</title></head>',
            ],
            'behind the declaration, a script that spells a whole document moves nothing' => [
                '<head><meta charset="utf-8"><title>T</title>' . $p . $document . '</head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8"><title>T</title>' . self::ELEMENTS . $document . '</head>',
            ],
            'a head that declares no encoding takes them where the placeholder stands' => [
                '<html><head>' . $p . '<title>T</title></head><body></body></html>',
                self::ELEMENTS,
                '<html><head>' . self::ELEMENTS . '<title>T</title></head><body></body></html>',
            ],
            'ahead of the declaration, the declaration moves up to the placeholder and the elements follow it' => [
                '<html><head>' . "\n" . '<script>var BASE_URL = "/";</script>' . "\n" . $p . "\n"
                    . '<meta charset="utf-8"/>' . "\n" . '<meta name="robots" content="INDEX"/>' . "\n"
                    . '</head><body></body></html>',
                self::ELEMENTS,
                '<html><head>' . "\n" . '<script>var BASE_URL = "/";</script>' . "\n"
                    . '<meta charset="utf-8"/>' . $lines . '<meta name="robots" content="INDEX"/>' . "\n"
                    . '</head><body></body></html>',
            ],
            'what stands between the placeholder and the declaration still follows the elements' => [
                '<head>' . $p . '<link rel="icon" href="/i.png"><meta charset="utf-8"/><title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8"/>' . $lines . '<link rel="icon" href="/i.png"><title>T</title></head>',
            ],
            'the declaration written as a content type is one too' => [
                '<head>' . $p . '<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><title>T</title>'
                    . '</head>',
                self::ELEMENTS,
                '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $lines
                    . '<title>T</title></head>',
            ],
            'tags in upper case are read as those in lower case' => [
                '<HEAD>' . $p . '<META CHARSET="UTF-8"><TITLE>T</TITLE></HEAD>',
                self::ELEMENTS,
                '<HEAD><META CHARSET="UTF-8">' . $lines . '<TITLE>T</TITLE></HEAD>',
            ],
            'a `>` inside a quoted value does not end the declaration' => [
                '<head>' . $p . '<meta charset="utf-8" data-a="x > y" data-b=\'p > q\'><title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8" data-a="x > y" data-b=\'p > q\'>' . $lines . '<title>T</title></head>',
            ],
            'a declaration spelled inside a script is passed over for the real one' => [
                '<head>' . $p . '<script>var s = \'<meta charset="x">\';</script><meta charset="utf-8"><title>T</title>'
                    . '</head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8">' . $lines . '<script>var s = \'<meta charset="x">\';</script>'
                    . '<title>T</title></head>',
            ],
            'a declaration spelled inside a style is passed over for the real one' => [
                '<head>' . $p . '<style>/* <meta charset="x"> */</style><meta charset="utf-8"><title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8">' . $lines . '<style>/* <meta charset="x"> */</style>'
                    . '<title>T</title></head>',
            ],
            'a declaration spelled inside a comment is passed over for the real one' => [
                '<head>' . $p . '<!-- <meta charset="x"> --><meta charset="utf-8"><title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8">' . $lines . '<!-- <meta charset="x"> --><title>T</title></head>',
            ],
            'a script that spells a whole document does not end the head' => [
                '<head>' . $p . $document . '<meta charset="utf-8"><title>T</title></head>',
                self::ELEMENTS,
                '<head><meta charset="utf-8">' . $lines . $document . '<title>T</title></head>',
            ],
            'a head whose only declaration is spelled inside a script moves nothing' => [
                '<head>' . $p . '<script>var s = \'<meta charset="x">\';</script><title>T</title></head>',
                self::ELEMENTS,
                '<head>' . self::ELEMENTS . '<script>var s = \'<meta charset="x">\';</script><title>T</title></head>',
            ],
            'a declaration behind the head moves nothing, whatever the body spells' => [
                '<head>' . $p . '<title>T</title></head><body><meta charset="utf-8"><script>var t = "</head>";</script>'
                    . '</body>',
                self::ELEMENTS,
                '<head>' . self::ELEMENTS . '<title>T</title></head><body><meta charset="utf-8">'
                    . '<script>var t = "</head>";</script></body>',
            ],
            'markup whose head never closes moves nothing' => [
                '<head>' . $p . '<meta charset="utf-8"><title>T</title>',
                self::ELEMENTS,
                '<head>' . self::ELEMENTS . '<meta charset="utf-8"><title>T</title>',
            ],
            'with no elements, a placeholder ahead of the declaration is removed and nothing moves' => [
                '<head>' . $p . '<link rel="icon" href="/i.png"><meta charset="utf-8"><title>T</title></head>',
                '',
                '<head><link rel="icon" href="/i.png"><meta charset="utf-8"><title>T</title></head>',
            ],
            'the elements are written once and every further placeholder is removed' => [
                '<head>' . $p . '<title>T</title>' . $p . '</head><body>' . $p . '</body>',
                self::ELEMENTS,
                '<head>' . self::ELEMENTS . '<title>T</title></head><body></body>',
            ],
            'a page without the placeholder stays as it is' => [
                '<head><meta charset="utf-8"><title>T</title></head><body></body>',
                self::ELEMENTS,
                '<head><meta charset="utf-8"><title>T</title></head><body></body>',
            ],
        ];
    }

    #[DataProvider('pages')]
    public function testTheElementsAreWrittenAtThePlaceholderAndNeverAheadOfTheEncodingDeclaration(
        string $page,
        string $elements,
        string $expected
    ): void {
        self::assertSame($expected, (new HeadPlaceholder())->fill($page, $elements));
    }
}
