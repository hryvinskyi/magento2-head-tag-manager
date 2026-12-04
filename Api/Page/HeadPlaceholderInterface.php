<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Api\Page;

/**
 * The placeholder a page's head template prints where the head elements belong
 *
 * The head of a page is rendered before its body, while most elements are added by the blocks of the body. So the
 * head template prints a placeholder, and the elements are written into the finished page.
 */
interface HeadPlaceholderInterface
{
    /**
     * Whether a rendered page carries the placeholder
     *
     * @param string $html the rendered page
     * @return bool
     */
    public function isIn(string $html): bool;

    /**
     * Write the rendered head elements into a page and remove every placeholder from it
     *
     * The elements are written once, where the first placeholder stands. When the page's character encoding
     * declaration follows that placeholder in the head, the declaration is moved up to the placeholder and the
     * elements follow it, so they never stand ahead of it. A page without a placeholder is returned as it is.
     *
     * @param string $html the rendered page
     * @param string $elements the rendered head elements; empty when the page adds none
     * @return string the page with the elements in its head
     */
    public function fill(string $html, string $elements): string;
}
