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
 * An accordion item as <details>, so it opens and closes without a script. WordPress brings its own script for the
 * saved HTML, which a page of ours doesn't have.
 *
 * @internal
 */
final class AccordionItem implements DynamicBlockInterface
{
    public function name(): string
    {
        return 'core/accordion-item';
    }

    public function render(Block $block, string $innerHtml): string
    {
        // Without its heading there would be nothing to click: leave the item open, as saved. The same when it is not
        // one <div>: its first and its last tag don't belong together then.
        if (
            !str_contains($innerHtml, '<summary>')
            || !str_ends_with(rtrim($innerHtml), '</div>')
            || !Markup::isOneElement($innerHtml, 'div')
        ) {
            return $innerHtml;
        }

        $details = OpeningTag::rename($innerHtml, 'div', 'details');
        if ($details === null) {
            return $innerHtml;
        }
        if (($block->attributes['openByDefault'] ?? false) === true) {
            $details = OpeningTag::setAttribute($details, 'open', 'open');
        }

        return substr(rtrim($details), 0, -strlen('</div>')) . '</details>';
    }
}
