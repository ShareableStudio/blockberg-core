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
 * An UploadedMedia or MediaItem was built with invalid values.
 */
final class InvalidMediaException extends \InvalidArgumentException
{
}
