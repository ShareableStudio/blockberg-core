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

namespace Blockberg\Core\Renderer\Block;

use Blockberg\Core\Parser\Block;

/**
 * Links to the headings of the content it stands in. The Renderer gives it the headings.
 *
 * @internal
 */
final class TableOfContents
{
    public const NAME = 'blockberg/table-of-contents';

    private const DEFAULT_MAX_LEVEL = 3;

    /**
     * @param list<array{level: int, id: string, text: string}> $headings
     */
    public function render(Block $block, array $headings): string
    {
        $max = $block->attributes['maxLevel'] ?? null;
        $max = is_int($max) && $max >= 2 && $max <= 6 ? $max : self::DEFAULT_MAX_LEVEL;
        $headings = array_filter($headings, static fn (array $heading): bool => $heading['level'] <= $max);
        if ($headings === []) {
            return '';
        }

        $list = ($block->attributes['ordered'] ?? false) === true ? 'ol' : 'ul';
        $title = $block->attributes['title'] ?? null;
        $title = is_string($title) ? trim($title) : '';

        // Not a <nav>: sites style that element for their menus.
        $html = '<div class="wp-block-blockberg-table-of-contents" role="navigation"';
        $html .= $title === '' ? '>' : ' aria-label="' . self::escape($title) . '">'
            . '<p class="wp-block-blockberg-table-of-contents__title">' . self::escape($title) . '</p>';

        // A heading goes into the list of the nearest heading above it with a lower level, however many it skips.
        $open = [];
        foreach ($headings as $heading) {
            while ($open !== [] && count($open) > 1 && $heading['level'] <= $open[count($open) - 2]) {
                $html .= '</li></' . $list . '>';
                array_pop($open);
            }
            if ($open !== [] && $heading['level'] <= $open[count($open) - 1]) {
                $html .= '</li>';
                $open[count($open) - 1] = $heading['level'];
            } else {
                $html .= '<' . $list . '>';
                $open[] = $heading['level'];
            }
            $html .= '<li><a href="#' . self::escape($heading['id']) . '">' . self::escape($heading['text']) . '</a>';
        }

        return $html . str_repeat('</li></' . $list . '>', count($open)) . '</div>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
