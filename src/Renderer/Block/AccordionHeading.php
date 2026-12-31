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

/**
 * The heading of an accordion item as its <summary>, see AccordionItem. The saved <button> becomes a <span>: the
 * summary itself is what is clicked, and a button inside it would take the click.
 *
 * @internal
 */
final class AccordionHeading implements DynamicBlockInterface
{
    public function name(): string
    {
        return 'core/accordion-heading';
    }

    public function render(Block $block, string $innerHtml): string
    {
        $html = preg_replace(
            ['~<button(?: type="button")?(?=[ >])~', '~</button>~'],
            ['<span', '</span>'],
            trim($innerHtml),
        );

        return '<summary>' . $html . '</summary>';
    }
}
