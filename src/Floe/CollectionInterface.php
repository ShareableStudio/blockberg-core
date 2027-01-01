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

namespace Blockberg\Core\Floe;

/**
 * A set of Floes and blocks that is installed together, such as Essential, sorted into groups.
 *
 * It only describes them. Which entries are on is decided by the tool that reads it, such as Blockberg One.
 */
interface CollectionInterface
{
    /**
     * Its name in the configuration, such as `essential`. Configurations refer to it, so never change it.
     */
    public function name(): string;

    /**
     * Its name for people, such as `Essential`.
     */
    public function title(): string;

    /**
     * @return list<Group>
     */
    public function groups(): array;
}
