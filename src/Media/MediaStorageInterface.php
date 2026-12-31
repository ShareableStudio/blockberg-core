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

use Blockberg\Core\Exception\MediaStorageException;

/**
 * Where editor uploads are kept. Each adapter implements it on its framework's storage (a Laravel disk, a Symfony
 * or Yii3 directory), and host apps may replace it with their own (S3, a media library table, …).
 */
interface MediaStorageInterface
{
    /**
     * Keeps the validated file and returns how the editor can reach it. The MediaItem's mime, width and height
     * should come from $media (read from the file), never from the browser.
     *
     * @throws MediaStorageException when the file can't be stored
     */
    public function store(ValidatedMedia $media): MediaItem;
}
