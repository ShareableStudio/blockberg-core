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
use Blockberg\Core\Renderer\DynamicBlockInterface;
use Blockberg\Core\Renderer\Markup;
use Blockberg\Core\Renderer\OpeningTag;

/**
 * An accordion that closes the other items when one opens: browsers do that for <details> with the same name.
 *
 * @internal
 */
final class Accordion implements DynamicBlockInterface
{
    private int $count = 0;

    public function name(): string
    {
        return 'core/accordion';
    }

    public function render(Block $block, string $innerHtml): string
    {
        if (($block->attributes['autoclose'] ?? false) !== true) {
            return $innerHtml;
        }

        // The number tells apart two accordions with the same content, the hash those of two contents on one page.
        $group = 'accordion-' . substr(hash('sha256', $innerHtml), 0, 12) . '-' . ++$this->count;
        // Only the items of this accordion, not those of one inside it.
        $depth = 0;

        return preg_replace_callback(
            Markup::PATTERN,
            static function (array $tag) use ($group, &$depth): string {
                if (preg_match('~^<(/?)details(?=[ \t\n\r\f/>])~i', $tag[0], $match) !== 1) {
                    return $tag[0];
                }
                if ($match[1] !== '') {
                    $depth--;

                    return $tag[0];
                }

                $classes = preg_split('~\s+~', OpeningTag::attribute($tag[0], 'class') ?? '') ?: [];

                return $depth++ === 0 && in_array('wp-block-accordion-item', $classes, true)
                    ? OpeningTag::setAttribute($tag[0], 'name', $group)
                    : $tag[0];
            },
            $innerHtml,
        ) ?? $innerHtml;
    }
}
