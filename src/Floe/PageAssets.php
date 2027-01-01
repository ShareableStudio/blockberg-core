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

use Blockberg\Core\Blockberg;
use Blockberg\Core\Parser\Block;

/**
 * Finds the CSS and JavaScript that content needs, so a page loads only the files of the blocks it shows.
 *
 * Give it every installed Floe, also those that are switched off: their blocks are still shown where they are used.
 * The addresses are returned as the Floes give them. Escape them when you write the tags.
 */
final class PageAssets
{
    /** @var list<PageAsset> */
    private readonly array $assets;

    /**
     * @param iterable<FloeInterface> $floes Those without page assets are skipped.
     */
    public function __construct(iterable $floes)
    {
        $assets = [];
        foreach ($floes as $floe) {
            if ($floe instanceof PageAssetsInterface) {
                array_push($assets, ...$floe->pageAssets());
            }
        }
        $this->assets = $assets;
    }

    /**
     * @param string|list<Block> $content saved block HTML, or blocks from Blockberg::parse()
     *
     * @return list<string> each address once, in the order of the Floes
     */
    public function stylesheets(string|array $content): array
    {
        return self::addresses(array_column($this->neededBy($content), 'stylesheet'));
    }

    /**
     * @param string|list<Block> $content saved block HTML, or blocks from Blockberg::parse()
     *
     * @return list<string> addresses of script modules, each once, in the order of the Floes
     */
    public function scripts(string|array $content): array
    {
        return self::addresses(array_column($this->neededBy($content), 'script'));
    }

    /**
     * @param string|list<Block> $content
     *
     * @return list<PageAsset>
     */
    private function neededBy(string|array $content): array
    {
        if ($this->assets === []) {
            return [];
        }

        $names = self::names(is_string($content) ? Blockberg::parse($content) : $content);

        return array_values(array_filter(
            $this->assets,
            static fn (PageAsset $asset): bool => isset($names[$asset->block]),
        ));
    }

    /**
     * @param list<Block> $blocks
     *
     * @return array<string, true>
     */
    private static function names(array $blocks): array
    {
        $names = [];
        while ($blocks !== []) {
            $block = array_pop($blocks);
            if ($block->name !== null) {
                $names[$block->name] = true;
            }
            array_push($blocks, ...$block->innerBlocks);
        }

        return $names;
    }

    /**
     * @param list<string|null> $addresses
     *
     * @return list<string>
     */
    private static function addresses(array $addresses): array
    {
        return array_values(array_unique(array_filter(
            $addresses,
            static fn (?string $address): bool => $address !== null,
        )));
    }
}
