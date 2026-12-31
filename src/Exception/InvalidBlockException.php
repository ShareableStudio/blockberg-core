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
 * A Block was constructed with inconsistent data. The parser never throws this; only hand-built blocks can.
 */
final class InvalidBlockException extends \InvalidArgumentException
{
}
