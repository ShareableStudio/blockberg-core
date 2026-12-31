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
 * A file uploaded from the editor, in a framework-neutral form. Adapters build it from their framework's upload
 * object (Symfony/Laravel `UploadedFile`, PSR-7 `UploadedFileInterface`) and pass it to MediaValidator, whose
 * ValidatedMedia result is what a MediaStorageInterface stores.
 *
 * `clientFilename`, `clientMimeType` and `size` come from the browser or the framework and are not trusted;
 * MediaValidator re-reads them from the file.
 */
final class UploadedMedia
{
    /**
     * @throws InvalidMediaException
     */
    public function __construct(
        public readonly string $path,
        public readonly string $clientFilename,
        public readonly string $clientMimeType,
        public readonly int $size,
    ) {
        if ($path === '') {
            throw new InvalidMediaException('An uploaded file needs the path of its temporary file.');
        }

        if ($size < 0) {
            throw new InvalidMediaException(sprintf('An uploaded file size cannot be negative, got %d.', $size));
        }
    }
}
