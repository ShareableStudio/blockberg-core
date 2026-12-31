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

use Blockberg\Core\Exception\BlockTypeException;
use Blockberg\Core\Registry\BlockRegistry;

/**
 * The Floes of an app, as the framework adapters need them.
 *
 * @internal
 */
final class FloeList
{
    /** @var list<FloeInterface> */
    private readonly array $floes;

    /**
     * @param iterable<mixed> $floes
     *
     * @throws \InvalidArgumentException when one of them is not a Floe
     */
    public function __construct(iterable $floes = [])
    {
        $list = [];
        foreach ($floes as $floe) {
            if (!$floe instanceof FloeInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'A Floe must implement %s, got %s.',
                    FloeInterface::class,
                    get_debug_type($floe),
                ));
            }
            $list[] = $floe;
        }
        $this->floes = $list;
    }

    /**
     * For the `floes` option of Blockberg.init().
     *
     * @return list<string>
     */
    public function editorScripts(): array
    {
        $scripts = [];
        foreach ($this->floes as $floe) {
            if ($floe instanceof EditorScriptInterface) {
                $scripts[] = $floe->editorScript();
            }
        }

        return $scripts;
    }

    /**
     * For Blockberg::render().
     *
     * @throws BlockTypeException when two Floes render the same block
     */
    public function registry(): BlockRegistry
    {
        $registry = new BlockRegistry();
        foreach ($this->floes as $floe) {
            if ($floe instanceof RenderedBlocksInterface) {
                foreach ($floe->renderedBlocks() as $block) {
                    $registry->register($block);
                }
            }
        }

        return $registry;
    }
}
