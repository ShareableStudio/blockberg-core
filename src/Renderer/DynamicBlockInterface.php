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
use Blockberg\Core\Registry\BlockTypeInterface;

/**
 * A block type whose front-end HTML is produced by the server, not saved by the editor: latest posts, a product
 * card, anything that must show current data. Register it in the BlockRegistry the Renderer uses.
 *
 * Without a registered implementation, such a block falls back to its saved HTML, which for most dynamic blocks is
 * nothing (they are saved as void `<!-- wp:name /-->` blocks).
 */
interface DynamicBlockInterface extends BlockTypeInterface
{
    /**
     * @param string $innerHtml the block's saved HTML with its inner blocks already rendered, to wrap or replace
     */
    public function render(Block $block, string $innerHtml): string;
}
