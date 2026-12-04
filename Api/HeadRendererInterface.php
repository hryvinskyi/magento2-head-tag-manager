<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Api;

/**
 * Renders the head elements of the current request, lowest sort order first
 *
 * This is the part of the head tag manager for code that only prints the elements, as the plugin that writes them
 * into the page does.
 *
 * @api
 */
interface HeadRendererInterface
{
    /**
     * Render every element, lowest sort order first, one per line
     *
     * An element that fails to render is logged and left out; the others are still rendered.
     *
     * @return string
     */
    public function render(): string;

    /**
     * Get the HTML of every element that renders, keyed by element key, in the order render() uses
     *
     * @return array<string, string>
     */
    public function getRenderedElements(): array;
}
