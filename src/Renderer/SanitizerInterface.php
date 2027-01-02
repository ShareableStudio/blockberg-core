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

/**
 * Cleans saved block HTML before it is output, for apps where people who aren't fully trusted write content.
 *
 * Off by default: without a sanitizer the Renderer outputs saved HTML exactly as stored, which is only safe when
 * every author is trusted (see docs/output-safety.md). Adapters provide implementations on Symfony HtmlSanitizer
 * or HTMLPurifier; core has no sanitizer of its own.
 *
 * The Renderer calls it once per block with that block's own HTML as one fragment (inner blocks appear as opaque
 * placeholder text, cleaned in their own call) and once per freeform HTML run. It never sees block delimiters,
 * dynamic block output or the layout classes the Renderer adds.
 */
interface SanitizerInterface
{
    /**
     * Write "<" and ">" in the values of attributes as &lt; and &gt;. HTML allows them there as they are, but code that
     * looks for tags after this, ours or a Floe's, could take them for markup.
     *
     * @param string $html  the block's saved HTML; keep plain text in it as text (placeholders depend on it)
     * @param Block  $block the block it belongs to (name null for freeform HTML), e.g. to allow more in core/html
     */
    public function sanitize(string $html, Block $block): string;
}
