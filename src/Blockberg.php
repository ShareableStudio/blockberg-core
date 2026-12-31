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

namespace Blockberg\Core;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Parser\BlockParser;
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\Renderer;
use Blockberg\Core\Renderer\SanitizerInterface;

/**
 * The public PHP API: parse saved block content, and render it to front-end HTML.
 *
 * Stateless on purpose (safe in long-running workers): pass the registry with your dynamic block types on each
 * call, or build a Renderer once and reuse it.
 */
final class Blockberg
{
    /**
     * @return list<Block>
     */
    public static function parse(string $content): array
    {
        return (new BlockParser())->parse($content);
    }

    /**
     * @param string|list<Block> $content saved block HTML, or blocks from parse()
     * @param BlockRegistry|null $registry the dynamic block types to render; none means every block renders its
     *                                     saved HTML
     * @param SanitizerInterface|null $sanitizer cleans saved HTML before output; none means it is output as stored,
     *                                     which is safe only when every author is trusted (docs/output-safety.md)
     */
    public static function render(
        string|array $content,
        ?BlockRegistry $registry = null,
        ?SanitizerInterface $sanitizer = null,
    ): string {
        $blocks = is_string($content) ? self::parse($content) : $content;

        return (new Renderer($registry, null, $sanitizer))->render($blocks);
    }
}
