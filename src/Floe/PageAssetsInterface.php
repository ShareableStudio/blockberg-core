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

/**
 * A Floe with CSS or JavaScript of its own for the page that shows its blocks.
 */
interface PageAssetsInterface extends FloeInterface
{
    /**
     * @return list<PageAsset>
     */
    public function pageAssets(): array;
}
