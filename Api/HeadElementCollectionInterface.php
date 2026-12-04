<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\HeadTagManager\Api;

use Hryvinskyi\HeadTagManager\Api\HeadElement\HeadElementInterface;

/**
 * Holds the head elements of the current request, each under its key, in the order they were added
 *
 * This is the part of the head tag manager for code that keeps and reads elements and neither creates nor renders
 * them, as the block HTML cache does when it brings a cached block's elements back.
 *
 * @api
 */
interface HeadElementCollectionInterface
{
    /**
     * Add a head element, replacing any element stored under the same key
     *
     * @param HeadElementInterface $element Head element
     * @param string $key Key for replacing/removing element later
     * @return $this
     */
    public function addElement(HeadElementInterface $element, string $key): HeadElementCollectionInterface;

    /**
     * Remove an element by key
     *
     * @param string $key Element key
     * @return $this
     */
    public function removeElement(string $key): HeadElementCollectionInterface;

    /**
     * Check if element exists by key
     *
     * @param string $key Element key
     * @return bool
     */
    public function hasElement(string $key): bool;

    /**
     * Get element by key
     *
     * @param string $key Element key
     * @return HeadElementInterface|null
     */
    public function getElement(string $key): ?HeadElementInterface;

    /**
     * Get every element added so far, keyed by element key, in insertion order
     *
     * @return array<string, HeadElementInterface>
     */
    public function getAllElements(): array;

    /**
     * Remove every element
     *
     * @return $this
     */
    public function clear(): HeadElementCollectionInterface;
}
