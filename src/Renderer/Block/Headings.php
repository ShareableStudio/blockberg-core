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
use Blockberg\Core\Renderer\OpeningTag;

/**
 * The headings of some content, each with an id to link to. A heading keeps the id its author gave it; the others get
 * one made from their text. Those begin with "h-", so a heading called "Login" can't take the place of anything on the
 * page that is found by the name "login".
 *
 * @internal
 */
final class Headings
{
    /** @var list<array{level: int, id: string, text: string}> */
    public readonly array $list;

    /** @var \WeakMap<Block, string> the rendered headings, with their ids */
    private \WeakMap $html;

    /**
     * @param list<Block>              $blocks
     * @param callable(Block): string  $render
     */
    public function __construct(array $blocks, callable $render)
    {
        $this->html = new \WeakMap();
        $found = [];
        self::collect($blocks, $found);

        $used = [];
        foreach ($found as $block) {
            $html = $render($block);
            $this->html[$block] = $html;
            $id = OpeningTag::attribute($html, 'id');
            if ($id !== null && $id !== '') {
                $used[$id] = true;
            }
        }

        $list = [];
        foreach ($found as $block) {
            $html = $this->html[$block];
            $text = trim(preg_replace('~\s+~u', ' ', self::text($html)) ?? '');
            if ($text === '') {
                continue;
            }

            $id = OpeningTag::attribute($html, 'id');
            if ($id === null || $id === '') {
                $slug = trim(preg_replace('~[^\p{L}\p{M}\p{N}]+~u', '-', strtolower($text)) ?? '', '-');
                $id = $base = 'h-' . ($slug === '' ? 'section' : $slug);
                for ($number = 2; isset($used[$id]); $number++) {
                    $id = $base . '-' . $number;
                }
                $used[$id] = true;

                $linked = OpeningTag::setAttribute($html, 'id', $id);
                if ($linked === $html) {
                    continue;
                }
                $this->html[$block] = $linked;
            }

            $level = $block->attributes['level'] ?? 2;
            $list[] = ['level' => is_int($level) ? $level : 2, 'id' => $id, 'text' => $text];
        }
        $this->list = $list;
    }

    public function html(Block $block): ?string
    {
        return $this->html[$block] ?? null;
    }

    /**
     * @param list<Block> $blocks
     * @param list<Block> $found
     */
    private static function collect(array $blocks, array &$found): void
    {
        foreach ($blocks as $block) {
            if ($block->name === 'core/heading') {
                // One inside it is part of its text. The editor doesn't make those, and each level of them would be
                // rendered again for every level above it.
                $found[] = $block;
                continue;
            }
            self::collect($block->innerBlocks, $found);
        }
    }

    private static function text(string $html): string
    {
        // A line break separates words; a footnote mark is not part of the heading.
        $html = preg_replace(['~<br\b[^>]*>~i', '~<sup\b.*?</sup>~is'], [' ', ''], $html) ?? '';

        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
