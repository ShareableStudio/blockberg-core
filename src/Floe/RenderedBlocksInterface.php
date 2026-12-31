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

use Blockberg\Core\Renderer\DynamicBlockInterface;

/**
 * A Floe with blocks whose HTML is made by PHP when a page is shown. A block that is saved as HTML doesn't need it.
 */
interface RenderedBlocksInterface extends FloeInterface
{
    /**
     * @return iterable<DynamicBlockInterface>
     */
    public function renderedBlocks(): iterable;
}
