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

namespace Blockberg\Core\Renderer;

use Blockberg\Core\Parser\Block;

/**
 * The layout classes and styles a block's wrapper gets on the front end.
 *
 * WordPress adds these when it renders a page, not when the editor saves, so saved block HTML lacks them and the
 * block-library CSS that selects them (`is-layout-flex`, `is-vertical` …) would not apply. The Renderer adds them
 * to the block's first tag. Class names follow the editor's layout hook; values come from the block's `layout` and
 * `style.spacing.blockGap` attributes, or the block type's default layout.
 *
 * Only allow-listed values become classes, and only strictly validated lengths become styles: saved content is
 * user input. Anything else is ignored.
 */
final class LayoutSupport
{
    /**
     * Layout support of the block set, from each block's block.json in @wordpress/block-library (version
     * pinned in packages/editor). The value is the default layout; [] means flow.
     */
    public const CORE_BLOCKS = [
        'core/accordion' => [],
        'core/accordion-item' => [],
        'core/accordion-panel' => [],
        'core/buttons' => ['type' => 'flex'],
        'core/column' => [],
        'core/columns' => ['type' => 'flex', 'flexWrap' => 'nowrap'],
        'core/cover' => [],
        'core/details' => [],
        'core/gallery' => ['type' => 'flex'],
        'core/group' => [],
        'core/quote' => [],
    ];

    private const TYPE_SLUGS = ['default' => 'flow', 'constrained' => 'constrained', 'flex' => 'flex', 'grid' => 'grid'];
    private const ORIENTATIONS = ['horizontal', 'vertical'];
    private const JUSTIFICATIONS = ['left', 'center', 'right', 'space-between', 'stretch'];
    private const VERTICAL_ALIGNMENTS = ['top' => 'flex-start', 'center' => 'center', 'bottom' => 'flex-end'];
    private const MAX_GRID_COLUMNS = 16;
    private const DEFAULT_GRID_MIN_COLUMN_WIDTH = '12rem';

    /** @var array<string, array<string, mixed>> */
    private readonly array $blocks;

    /**
     * @param array<string, array<string, mixed>> $blocks block name => default layout; pass [] to add no layout
     */
    public function __construct(array $blocks = self::CORE_BLOCKS)
    {
        $this->blocks = $blocks;
    }

    public function supports(string $blockName): bool
    {
        return array_key_exists($blockName, $this->blocks);
    }

    /**
     * @return array{classes: list<string>, styles: array<string, string>} styles as CSS property => value
     */
    public function resolve(Block $block): array
    {
        $none = ['classes' => [], 'styles' => []];
        if ($block->name === null || !$this->supports($block->name)) {
            return $none;
        }

        $own = $block->attributes['layout'] ?? null;
        $layout = $own ?? $this->blocks[$block->name];
        if (!is_array($layout)) {
            return $none;
        }

        $type = $layout['type'] ?? null;
        if ($type === null && (($layout['inherit'] ?? false) === true || isset($layout['contentSize']))) {
            $type = 'constrained';
        }

        $type ??= 'default';
        $slug = is_string($type) ? (self::TYPE_SLUGS[$type] ?? null) : null;
        if ($slug === null) {
            return $none;
        }

        $parts = explode('/', $block->name);
        $blockClass = $parts[0] === 'core' ? $parts[1] : implode('-', $parts);
        $classes = ['is-layout-' . $slug, 'wp-block-' . $blockClass . '-is-layout-' . $slug];

        // Like WordPress, the modifier classes come only from the block's own layout, never the type's default
        // (default columns get no is-nowrap; block-library's columns CSS handles their wrapping).
        $modifiers = is_array($own) ? $own : [];

        $orientation = $modifiers['orientation'] ?? null;
        if (in_array($orientation, self::ORIENTATIONS, true)) {
            $classes[] = 'is-' . $orientation;
        }

        $justification = $modifiers['justifyContent'] ?? null;
        if (in_array($justification, self::JUSTIFICATIONS, true)) {
            $classes[] = 'is-content-justification-' . $justification;
        }

        if (($modifiers['flexWrap'] ?? null) === 'nowrap') {
            $classes[] = 'is-nowrap';
        }

        return ['classes' => $classes, 'styles' => $this->styles($block->name, $slug, $layout, $block->attributes)];
    }

    /**
     * The width a block takes in the row it stands in, set on the block itself: as much as there is, or a size.
     *
     * @return array<string, string> CSS property => value
     */
    public function childStyles(Block $block): array
    {
        $layout = $block->attributes['style']['layout'] ?? null;
        if ($this->blocks === [] || !is_array($layout)) {
            return [];
        }

        $stretch = $layout['selfStretch'] ?? null;
        if ($stretch === 'fill') {
            return ['flex-grow' => '1'];
        }
        $size = is_string($layout['flexSize'] ?? null) ? self::length($layout['flexSize'], false) : null;
        if ($size === null || !in_array($stretch, ['fixed', 'fixedNoShrink'], true)) {
            return [];
        }

        return ['flex-basis' => $size] + ($stretch === 'fixedNoShrink' ? ['flex-shrink' => '0'] : [])
            + ['box-sizing' => 'border-box'];
    }

    /**
     * @param array<mixed> $layout
     * @param array<string, mixed> $attributes
     *
     * @return array<string, string>
     */
    private function styles(string $blockName, string $slug, array $layout, array $attributes): array
    {
        $styles = [];
        $gap = $attributes['style']['spacing']['blockGap'] ?? null;
        $columnGap = is_array($gap) ? ($gap['left'] ?? null) : $gap;
        $columnGap = is_string($columnGap) ? self::length($columnGap, true) : null;

        if ($slug === 'flex' || $slug === 'grid') {
            if (is_string($gap)) {
                $value = self::length($gap, true);
                if ($value !== null) {
                    $styles['gap'] = $value;
                }
            } elseif (is_array($gap)) {
                $row = is_string($gap['top'] ?? null) ? self::length($gap['top'], true) : null;
                $column = is_string($gap['left'] ?? null) ? self::length($gap['left'], true) : null;
                if ($row !== null) {
                    $styles['row-gap'] = $row;
                }
                if ($column !== null) {
                    $styles['column-gap'] = $column;
                }
            }
        } else {
            $vertical = is_array($gap) ? ($gap['top'] ?? null) : $gap;
            $value = is_string($vertical) ? self::length($vertical, true) : null;
            if ($value !== null) {
                $styles['--blockberg-block-gap'] = $value;
            }
        }

        $alignment = $layout['verticalAlignment'] ?? null;
        if ($slug === 'flex' && is_string($alignment)) {
            // Down the page in a row is along the line in a stack.
            $isStack = ($layout['orientation'] ?? null) === 'vertical';
            $options = self::VERTICAL_ALIGNMENTS
                + ($isStack ? ['space-between' => 'space-between'] : ['stretch' => 'stretch']);
            if (isset($options[$alignment])) {
                $styles[$isStack ? 'justify-content' : 'align-items'] = $options[$alignment];
            }
        }

        if ($slug === 'constrained') {
            foreach (['contentSize' => '--blockberg-content-size', 'wideSize' => '--blockberg-wide-size'] as $key => $property) {
                $value = is_string($layout[$key] ?? null) ? self::length($layout[$key], false) : null;
                if ($value !== null) {
                    $styles[$property] = $value;
                }
            }
        }

        // Gallery's CSS sizes images from this variable, so it must follow a custom column gap.
        if ($blockName === 'core/gallery' && $columnGap !== null) {
            $styles['--wp--style--unstable-gallery-gap'] = $columnGap;
        }

        if ($slug === 'grid') {
            $styles += self::gridStyles($layout, $columnGap);
        }

        return $styles;
    }

    /**
     * A column count alone gives fixed columns; a minimum width (or neither) gives responsive auto-fill columns,
     * and both together give at most that many columns, none narrower than the minimum.
     *
     * @param array<mixed> $layout
     *
     * @return array<string, string>
     */
    private static function gridStyles(array $layout, ?string $columnGap): array
    {
        $columns = $layout['columnCount'] ?? null;
        $columns = is_int($columns) && $columns >= 1 && $columns <= self::MAX_GRID_COLUMNS ? $columns : null;
        $minWidth = is_string($layout['minimumColumnWidth'] ?? null)
            ? self::length($layout['minimumColumnWidth'], false)
            : null;

        if ($columns !== null && $minWidth === null) {
            return ['grid-template-columns' => sprintf('repeat(%d, minmax(0, 1fr))', $columns)];
        }

        $minWidth ??= self::DEFAULT_GRID_MIN_COLUMN_WIDTH;
        $track = $columns === null
            ? sprintf('min(%s, 100%%)', $minWidth)
            : sprintf(
                'max(min(%s, 100%%), (100%% - (%s * %d)) / %d)',
                $minWidth,
                $columnGap ?? 'var(--wp--style--block-gap, 0.5em)',
                $columns - 1,
                $columns,
            );

        return [
            'grid-template-columns' => sprintf('repeat(auto-fill, minmax(%s, 1fr))', $track),
            'container-type' => 'inline-size',
        ];
    }

    /**
     * A CSS length from saved content, or null when it isn't one we accept. Spacing presets
     * (`var:preset|spacing|40`) become `var(--wp--preset--spacing--40)`.
     */
    private static function length(string $value, bool $allowPreset): ?string
    {
        if (preg_match('/^(?:0|\d{1,5}(?:\.\d{1,4})?(?:px|em|rem|%|vh|vw|vmin|vmax|ch|ex))$/D', $value) === 1) {
            return $value;
        }

        if ($allowPreset && preg_match('/^var:preset\|spacing\|([a-z0-9-]{1,40})$/D', $value, $match) === 1) {
            return 'var(--wp--preset--spacing--' . $match[1] . ')';
        }

        return null;
    }
}
