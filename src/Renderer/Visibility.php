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

namespace Blockberg\Core\Renderer;

use Blockberg\Core\Parser\Block;

/**
 * What an author chose with "Hide" in the editor, saved in the attribute `metadata.blockVisibility`: `false` for a
 * block that is left out of the page, or `{"viewport": {"mobile": false}}` for one that frontend.css hides at some
 * widths.
 *
 * @internal
 */
final class Visibility
{
    private const VIEWPORTS = ['desktop', 'mobile', 'tablet'];

    /**
     * The blocks without the hidden ones, at any depth. Nothing that reads them afterwards, such as a table of contents
     * or a Floe, can show something of a hidden block.
     *
     * @param list<Block> $blocks
     *
     * @return list<Block>
     */
    public static function withoutHidden(array $blocks): array
    {
        $visible = [];
        foreach ($blocks as $block) {
            if (!self::isHidden($block)) {
                $visible[] = self::withoutHiddenInside($block);
            }
        }

        return $visible;
    }

    /**
     * @return list<string> the classes that hide the block at some widths, as WordPress names them
     */
    public static function classes(Block $block): array
    {
        $viewports = self::setting($block)['viewport'] ?? null;
        $classes = [];
        foreach (self::VIEWPORTS as $viewport) {
            if (is_array($viewports) && ($viewports[$viewport] ?? null) === false) {
                $classes[] = 'wp-block-hidden-' . $viewport;
            }
        }

        return $classes;
    }

    private static function isHidden(Block $block): bool
    {
        return self::setting($block) === false;
    }

    private static function withoutHiddenInside(Block $block): Block
    {
        $inner = [];
        $content = [];
        $index = 0;
        foreach ($block->innerContent as $part) {
            if ($part === null) {
                $child = $block->innerBlocks[$index++];
                if (self::isHidden($child)) {
                    continue;
                }
                $inner[] = self::withoutHiddenInside($child);
            }
            $content[] = $part;
        }

        // The same object when nothing was hidden.
        return $inner === $block->innerBlocks
            ? $block
            : new Block($block->name, $block->attributes, $inner, $content, $block->attributesJson);
    }

    private static function setting(Block $block): mixed
    {
        $metadata = $block->attributes['metadata'] ?? null;

        return is_array($metadata) ? $metadata['blockVisibility'] ?? null : null;
    }
}
