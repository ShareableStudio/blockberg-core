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
        $json = $block->attributesJson ?? ($block->attributes === [] ? null : self::encodeAttributes($block->attributes, $block->previousJson));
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
     * @param string|null          $previousJson the JSON they were read from, before they were changed
     */
    private static function encodeAttributes(array $attributes, ?string $previousJson): string
    {
        $previous = $previousJson === null ? null : json_decode($previousJson);
        $json = json_encode(self::withObjects($attributes, $previous), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return strtr($json, [
            // First of a pair, so that the second one is never taken for the beginning of \".
            '\\\\' => '\\u005c',
            '--' => '\\u002d\\u002d',
            '<' => '\\u003c',
            '>' => '\\u003e',
            '&' => '\\u0026',
            '\\"' => '\\u0022',
        ]);
    }

    /**
     * In PHP an empty object and an empty list are the same array. Where the source had an object, an empty one is
     * written as {} again.
     */
    private static function withObjects(mixed $value, mixed $previous): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if ($value === [] && $previous instanceof \stdClass) {
            return new \stdClass();
        }

        $before = is_object($previous) ? get_object_vars($previous) : $previous;
        if (is_array($before)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::withObjects($item, $before[$key] ?? null);
            }
        }

        return $value;
    }
}
