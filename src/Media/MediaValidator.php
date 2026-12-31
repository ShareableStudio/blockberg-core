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

use Blockberg\Core\Exception\MediaValidationException;

/**
 * Checks an upload against MediaLimits, shared by every adapter's upload endpoint.
 *
 * It looks at the file, never at what the browser claims: the size is the file's size, the MIME type is detected
 * from its content (fileinfo), and an image must actually decode its header (getimagesize()) within the limits.
 */
final class MediaValidator
{
    public function __construct(
        private readonly MediaLimits $limits = new MediaLimits(),
    ) {
    }

    public function limits(): MediaLimits
    {
        return $this->limits;
    }

    /**
     * @throws MediaValidationException
     */
    public function validate(UploadedMedia $upload): ValidatedMedia
    {
        $path = $upload->path;

        if (!is_file($path) || !is_readable($path)) {
            throw MediaValidationException::unreadable();
        }

        $size = filesize($path);
        if ($size === false) {
            throw MediaValidationException::unreadable();
        }

        if ($size > $this->limits->maxSize) {
            throw MediaValidationException::tooLarge($size, $this->limits->maxSize);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime === false) {
            throw MediaValidationException::unreadable();
        }

        if (!$this->limits->allows($mime)) {
            throw MediaValidationException::mimeNotAllowed($mime, $this->limits->allowedMimeTypes);
        }

        [$width, $height] = $this->imageDimensions($path, $mime);

        return new ValidatedMedia($path, $mime, $size, $upload->clientFilename, $width, $height);
    }

    /**
     * @return array{int|null, int|null}
     *
     * @throws MediaValidationException
     */
    private function imageDimensions(string $path, string $mime): array
    {
        // SVG is text: getimagesize() can't read it, and it has no fixed pixel size to limit.
        if (!str_starts_with($mime, 'image/') || $mime === 'image/svg+xml') {
            return [null, null];
        }

        $info = @getimagesize($path);
        if ($info === false || $info[0] <= 0 || $info[1] <= 0) {
            throw MediaValidationException::notAnImage();
        }

        [$width, $height] = $info;
        $maxWidth = $this->limits->maxWidth;
        $maxHeight = $this->limits->maxHeight;

        if (($maxWidth !== null && $width > $maxWidth) || ($maxHeight !== null && $height > $maxHeight)) {
            throw MediaValidationException::dimensionsTooLarge($width, $height, $maxWidth, $maxHeight);
        }

        return [$width, $height];
    }
}
