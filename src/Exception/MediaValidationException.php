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
 * An upload was rejected by MediaValidator. The user's fault, not the server's: adapters answer HTTP 422 with
 * `{"error": getMessage()}`, which the editor shows as-is, so messages are plain sentences with no paths.
 * `reason` is stable for code (tests, logs, custom responses).
 */
final class MediaValidationException extends \RuntimeException
{
    public const UNREADABLE = 'unreadable';
    public const TOO_LARGE = 'too_large';
    public const MIME_NOT_ALLOWED = 'mime_not_allowed';
    public const NOT_AN_IMAGE = 'not_an_image';
    public const DIMENSIONS_TOO_LARGE = 'dimensions_too_large';

    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function unreadable(): self
    {
        return new self('The uploaded file could not be read. Please try again.', self::UNREADABLE);
    }

    public static function tooLarge(int $size, int $maxSize): self
    {
        return new self(
            sprintf('The file is too large (%s). The maximum is %s.', self::formatBytes($size), self::formatBytes($maxSize)),
            self::TOO_LARGE,
        );
    }

    /**
     * @param list<string> $allowed
     */
    public static function mimeNotAllowed(string $mime, array $allowed): self
    {
        return new self(
            sprintf('This file type (%s) is not allowed. Allowed types: %s.', $mime, implode(', ', $allowed)),
            self::MIME_NOT_ALLOWED,
        );
    }

    public static function notAnImage(): self
    {
        return new self('The file is not a valid image.', self::NOT_AN_IMAGE);
    }

    public static function dimensionsTooLarge(int $width, int $height, ?int $maxWidth, ?int $maxHeight): self
    {
        return new self(
            sprintf(
                'The image is too large (%d × %d pixels). The maximum is %s × %s pixels.',
                $width,
                $height,
                $maxWidth ?? 'any',
                $maxHeight ?? 'any',
            ),
            self::DIMENSIONS_TOO_LARGE,
        );
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / (1024 * 1024), 1) . ' MB';
    }
}
