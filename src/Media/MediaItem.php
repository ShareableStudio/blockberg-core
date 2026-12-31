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
 * A stored file the editor can insert, as returned by MediaStorageInterface::store().
 *
 * Its JSON is the upload endpoint's response body, so adapters can return it as-is:
 * `{"id":"123","url":"https://…/image.jpg","alt":"","width":1200,"height":800,"mime":"image/jpeg"}`.
 * Width and height are null when unknown (not an image, or not measured).
 */
final class MediaItem implements \JsonSerializable
{
    /**
     * @throws InvalidMediaException
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly string $mime,
        public readonly string $alt = '',
        public readonly ?int $width = null,
        public readonly ?int $height = null,
    ) {
        if ($id === '') {
            throw new InvalidMediaException('A media item needs an id.');
        }

        if ($url === '') {
            throw new InvalidMediaException('A media item needs a URL.');
        }

        if ($mime === '') {
            throw new InvalidMediaException('A media item needs a MIME type.');
        }

        foreach (['width' => $width, 'height' => $height] as $dimension => $value) {
            if ($value !== null && $value <= 0) {
                throw new InvalidMediaException(sprintf('A media item %s must be positive, got %d.', $dimension, $value));
            }
        }
    }

    /**
     * @return array{id: string, url: string, alt: string, width: int|null, height: int|null, mime: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'alt' => $this->alt,
            'width' => $this->width,
            'height' => $this->height,
            'mime' => $this->mime,
        ];
    }

    /**
     * @return array{id: string, url: string, alt: string, width: int|null, height: int|null, mime: string}
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
