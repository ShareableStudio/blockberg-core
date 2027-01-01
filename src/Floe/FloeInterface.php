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
 * A Floe is a plugin of Blockberg: a block of its own, for the editor, the page, or both. See docs/floes.md.
 *
 * This interface alone does nothing. A Floe implements the interface of each place it takes part in:
 * {@see EditorScriptInterface}, {@see RenderedBlocksInterface} and {@see PageAssetsInterface}.
 */
interface FloeInterface
{
}
