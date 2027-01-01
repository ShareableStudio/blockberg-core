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
 * One switch in a Group: a Floe, or blocks that come with Blockberg.
 */
final readonly class Entry
{
    /**
     * @param string             $name     In the configuration, such as `icon`. Never change it.
     * @param string             $title    For people, such as `Icon`.
     * @param list<string>       $blocks   Every block it offers, inner blocks too: `core/list` and `core/list-item`.
     *                                     A block belongs to one entry only.
     * @param FloeInterface|null $floe     Null for blocks that come with Blockberg.
     * @param list<string>       $requires Blocks of other entries it is made of. They are offered while this one is on,
     *                                     also when their own entry is off.
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $blocks,
        public ?FloeInterface $floe = null,
        public array $requires = [],
    ) {
    }
}
