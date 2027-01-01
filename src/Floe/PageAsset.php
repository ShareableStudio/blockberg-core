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
 * The files a page needs when its content has a block.
 */
final readonly class PageAsset
{
    /**
     * @param string      $block      The full name of the block, such as `acme/icon`.
     * @param string|null $stylesheet The address of a CSS file. Scope it by the class of the block, such as
     *                                `.wp-block-acme-icon`: the editor can use the same file.
     * @param string|null $script     The address of a script module.
     */
    public function __construct(
        public string $block,
        public ?string $stylesheet = null,
        public ?string $script = null,
    ) {
    }
}
