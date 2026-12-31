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

namespace Blockberg\Core\Parser;

/**
 * Turns blocks back into serialized block HTML, the inverse of BlockParser.
 *
 * Markup the block editor saved round-trips byte for byte: parsed attributes keep their original JSON, and
 * delimiters are written the way the editor writes them (single spaces, `core/` omitted). Hand-written markup
 * with other spacing, or `wp:core/name`, comes back in that canonical form.
 */
final class BlockSerializer
{
    /**
     * @param list<Block> $blocks
     */
    public function serialize(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->serializeBlock($block);
        }

        return $html;
    }

    public function serializeBlock(Block $block): string
    {
        if ($block->name === null) {
            return $block->innerHtml;
        }

        $name = str_starts_with($block->name, 'core/') ? substr($block->name, 5) : $block->name;
        $json = $block->attributesJson ?? ($block->attributes === [] ? null : self::encodeAttributes($block->attributes));
        $opener = '<!-- wp:' . $name . ' ' . ($json === null ? '' : $json . ' ');

        if ($block->isVoid()) {
            return $opener . '/-->';
        }

        $content = '';
        $index = 0;
        foreach ($block->innerContent as $part) {
            $content .= $part ?? $this->serializeBlock($block->innerBlocks[$index++]);
        }

        return $opener . '-->' . $content . '<!-- /wp:' . $name . ' -->';
    }

    /**
     * JSON the way the block editor writes it: unescaped slashes and unicode, and the characters that could end
     * or confuse an HTML comment written as unicode escapes.
     *
     * @param array<string, mixed> $attributes
     */
    private static function encodeAttributes(array $attributes): string
    {
        $json = json_encode($attributes, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return strtr($json, [
            '--' => '\\u002d\\u002d',
            '<' => '\\u003c',
            '>' => '\\u003e',
            '&' => '\\u0026',
            '\\"' => '\\u0022',
        ]);
    }
}
