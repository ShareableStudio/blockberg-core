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

namespace Blockberg\Core\Registry;

/**
 * A block type the host app tells Blockberg about, registered in a BlockRegistry.
 *
 * Static blocks need no registration: their saved HTML is the output. Register a type when the server must do
 * something with it, for example render it (DynamicBlockInterface).
 */
interface BlockTypeInterface
{
    /**
     * The full block name with its namespace, as the parser reports it: `core/paragraph`, `acme/callout`.
     */
    public function name(): string;
}
