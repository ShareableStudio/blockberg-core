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

namespace Blockberg\Core\Media;

use Blockberg\Core\Exception\InvalidMediaException;

/**
 * What an upload may be: allowed MIME types, maximum size and maximum image dimensions.
 *
 * Adapters read the same values back to pass them to the editor (`allowedMimeTypes`, `maxUploadSize` options of
 * `Blockberg.init()`), so the browser's early check and the server's check never disagree.
 *
 * SVG is not allowed by default: it can carry script, and saved content is not sanitised yet.
 */
final class MediaLimits
{
    public const DEFAULT_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    public const DEFAULT_MAX_SIZE = 10 * 1024 * 1024;
    public const DEFAULT_MAX_DIMENSION = 10000;

    /** @var list<string> */
    public readonly array $allowedMimeTypes;

    /**
     * @param list<string> $allowedMimeTypes exact MIME types, lowercase (`image/jpeg`); no wildcards
     * @param int $maxSize in bytes
     * @param int|null $maxWidth in pixels, for images; null means no limit
     * @param int|null $maxHeight in pixels, for images; null means no limit
     *
     * @throws InvalidMediaException
     */
    public function __construct(
        array $allowedMimeTypes = self::DEFAULT_MIME_TYPES,
        public readonly int $maxSize = self::DEFAULT_MAX_SIZE,
        public readonly ?int $maxWidth = self::DEFAULT_MAX_DIMENSION,
        public readonly ?int $maxHeight = self::DEFAULT_MAX_DIMENSION,
    ) {
        if ($allowedMimeTypes === []) {
            throw new InvalidMediaException('Media limits need at least one allowed MIME type.');
        }

        foreach ($allowedMimeTypes as $mimeType) {
            if (preg_match('~^[a-z0-9][a-z0-9!#$&^_.+-]*/[a-z0-9][a-z0-9!#$&^_.+-]*$~', $mimeType) !== 1) {
                throw new InvalidMediaException(sprintf(
                    'Invalid MIME type "%s": expected a lowercase "type/subtype" without wildcards.',
                    $mimeType,
                ));
            }
        }

        if ($maxSize <= 0) {
            throw new InvalidMediaException(sprintf('The maximum upload size must be positive, got %d.', $maxSize));
        }

        foreach (['width' => $maxWidth, 'height' => $maxHeight] as $dimension => $value) {
            if ($value !== null && $value <= 0) {
                throw new InvalidMediaException(sprintf('The maximum %s must be positive, got %d.', $dimension, $value));
            }
        }

        $this->allowedMimeTypes = array_values(array_unique($allowedMimeTypes));
    }

    public function allows(string $mimeType): bool
    {
        return in_array($mimeType, $this->allowedMimeTypes, true);
    }
}
