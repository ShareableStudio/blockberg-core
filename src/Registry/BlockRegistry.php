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

namespace Blockberg\Core\Registry;

use Blockberg\Core\Exception\BlockTypeException;

/**
 * The block types the host app has registered, by full name.
 *
 * Names must include the namespace (`core/paragraph`, not `paragraph`): that is how BlockParser reports them, so a
 * parsed block's name can be looked up directly.
 */
final class BlockRegistry
{
    // Same name grammar as the block delimiters BlockParser reads, with the namespace required.
    private const NAME = '~\A[a-z][a-z0-9_-]*/[a-z][a-z0-9_-]*\z~';

    /** @var array<string, BlockTypeInterface> */
    private array $types = [];

    /**
     * @param iterable<BlockTypeInterface> $types
     *
     * @throws BlockTypeException
     */
    public function __construct(iterable $types = [])
    {
        foreach ($types as $type) {
            $this->register($type);
        }
    }

    /**
     * @throws BlockTypeException when the name is invalid or already registered
     */
    public function register(BlockTypeInterface $type): void
    {
        $name = $type->name();

        if (preg_match(self::NAME, $name) !== 1) {
            throw BlockTypeException::invalidName($name);
        }

        if (isset($this->types[$name])) {
            throw BlockTypeException::alreadyRegistered($name);
        }

        $this->types[$name] = $type;
    }

    public function has(string $name): bool
    {
        return isset($this->types[$name]);
    }

    public function get(string $name): ?BlockTypeInterface
    {
        return $this->types[$name] ?? null;
    }

    /**
     * @return array<string, BlockTypeInterface> by name, in registration order
     */
    public function all(): array
    {
        return $this->types;
    }
}
