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

/**
 * An upload that passed MediaValidator, with the facts read from the file itself: its real MIME type, size and,
 * for images, dimensions. This is what MediaStorageInterface::store() receives, so storage can trust every value
 * except `clientFilename` (still the browser's; never use it as a path without cleaning it).
 */
final class ValidatedMedia
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'image/bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/svg+xml' => 'svg',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/msword' => 'doc',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.ms-powerpoint' => 'ppt',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'audio/mpeg' => 'mp3',
        'audio/ogg' => 'ogg',
        'audio/x-wav' => 'wav',
        'audio/x-m4a' => 'm4a',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
        'video/quicktime' => 'mov',
    ];

    public function __construct(
        public readonly string $path,
        public readonly string $mime,
        public readonly int $size,
        public readonly string $clientFilename,
        public readonly ?int $width = null,
        public readonly ?int $height = null,
    ) {
    }

    /**
     * The extension to store the file with, from its real type; "bin" for a type without a known one. Never take it
     * from `clientFilename`: a PDF may contain PHP code, and a web server runs it when the name ends in ".php".
     */
    public function extension(): string
    {
        return self::EXTENSIONS[$this->mime] ?? 'bin';
    }

    public function isImage(): bool
    {
        return $this->width !== null && $this->height !== null;
    }
}
