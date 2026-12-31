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
 * A Floe that adds blocks to the editor.
 */
interface EditorScriptInterface extends FloeInterface
{
    /**
     * The address of a script module on the same site as the page, such as `/floes/callout.js`. Its default export is
     * the function that registers the blocks.
     */
    public function editorScript(): string;
}
