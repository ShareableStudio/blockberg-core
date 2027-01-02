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

namespace Blockberg\Core\Parser;

use Blockberg\Core\Exception\InvalidBlockException;

/**
 * One block of parsed content, immutable.
 *
 * A block with a null name is freeform HTML: text between or outside block delimiters, kept as-is.
 * `innerContent` holds the block's own HTML in order, with a null where each inner block sits, so the
 * markup can be rebuilt exactly.
 */
final class Block
{
    public readonly string $innerHtml;

    /**
     * @param array<string, mixed> $attributes
     * @param list<Block>          $innerBlocks
     * @param list<string|null>    $innerContent   HTML strings, and one null per inner block, in document order.
     *                                             Empty for a void block (`<!-- wp:name /-->`).
     * @param string|null          $attributesJson @internal The attributes exactly as written in the source,
     *                                             reused by BlockSerializer so a parse/serialize round-trip is exact.
     * @param string|null          $previousJson   @internal The same for attributes that were changed since:
     *                                             BlockSerializer reads in it what was an object.
     *
     * @throws InvalidBlockException
     */
    public function __construct(
        public readonly ?string $name,
        public readonly array $attributes = [],
        public readonly array $innerBlocks = [],
        public readonly array $innerContent = [],
        public readonly ?string $attributesJson = null,
        public readonly ?string $previousJson = null,
    ) {
        $placeholders = 0;
        $html = '';
        foreach ($innerContent as $part) {
            if ($part === null) {
                $placeholders++;
            } else {
                $html .= $part;
            }
        }

        if ($placeholders !== count($innerBlocks)) {
            throw new InvalidBlockException(sprintf(
                'innerContent has %d inner block placeholders but %d inner blocks were given.',
                $placeholders,
                count($innerBlocks),
            ));
        }

        if ($name === null && ($attributes !== [] || $innerBlocks !== [])) {
            throw new InvalidBlockException('A freeform block has no attributes and no inner blocks.');
        }

        $this->innerHtml = $html;
    }

    public static function freeform(string $html): self
    {
        return new self(null, innerContent: [$html]);
    }

    public function isFreeform(): bool
    {
        return $this->name === null;
    }

    public function isVoid(): bool
    {
        return $this->name !== null && $this->innerContent === [];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    public function withAttributes(array $attributes): self
    {
        return new self(
            $this->name,
            $attributes,
            $this->innerBlocks,
            $this->innerContent,
            previousJson: $this->attributesJson ?? $this->previousJson,
        );
    }
}
