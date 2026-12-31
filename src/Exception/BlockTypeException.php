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

namespace Blockberg\Core\Exception;

/**
 * A block type can't be registered: its name is invalid, or the name is already taken.
 */
final class BlockTypeException extends \InvalidArgumentException
{
    public static function invalidName(string $name): self
    {
        return new self(sprintf(
            'Invalid block type name "%s": expected "namespace/name" in lowercase letters, digits, "-" and "_", '
            . 'each part starting with a letter.',
            $name,
        ));
    }

    public static function alreadyRegistered(string $name): self
    {
        return new self(sprintf('Block type "%s" is already registered.', $name));
    }
}
