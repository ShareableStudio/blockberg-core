<?php

/**
 * This file is part of Blockberg.
 *
 * @copyright 2026 Shareable.Studio
 * @author    Yang <yang@shareable.studio>
 * @link      https://blockberg.dev
 * @license   MIT (see LICENSE)
 */

declare(strict_types=1);

namespace Blockberg\Core\Floe;

/**
 * Entries of a Collection that belong together, such as those for a static website.
 */
final readonly class Group
{
    /**
     * @param string      $name    In the configuration, such as `static-website`. Never change it.
     * @param string      $title   For people, such as `Static Website`.
     * @param list<Entry> $entries
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $entries,
    ) {
    }
}
