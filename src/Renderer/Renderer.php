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
use Blockberg\Core\Registry\BlockRegistry;
use Blockberg\Core\Renderer\Block\Accordion;
use Blockberg\Core\Renderer\Block\AccordionHeading;
use Blockberg\Core\Renderer\Block\AccordionItem;
use Blockberg\Core\Renderer\Block\Embed;
use Blockberg\Core\Renderer\Block\Headings;
use Blockberg\Core\Renderer\Block\TableOfContents;

/**
 * Turns parsed blocks into front-end HTML.
 *
 * A static block's output is the HTML the editor saved for it, with each inner block rendered in its place and the
 * `<!-- wp:… -->` delimiters left out. Freeform HTML is output as-is; a void block (`<!-- wp:name /-->`) has no
 * saved HTML and outputs nothing.
 *
 * A block whose type is registered as a DynamicBlockInterface is rendered by that type instead, at any depth. The
 * accordion, the embed and the table of contents are rendered here unless the registry has a type for them.
 *
 * Blocks with layout support (group, columns, buttons …) get their layout classes and styles on their first tag,
 * as WordPress adds them at render time (see LayoutSupport); pass `new LayoutSupport([])` to turn this off.
 *
 * A block its author has hidden is left out, with everything in it; one that is hidden at some widths gets the class
 * frontend.css hides it with (see Visibility).
 *
 * With a SanitizerInterface, saved HTML is cleaned before output: each block's own HTML once, as one fragment.
 * Dynamic block output and the layout classes are added after cleaning. Without one (the default), saved HTML is
 * output exactly as stored.
 */
final class Renderer
{
    // The rest of a tag after its name, up to and including ">".
    private const TAG_END = '(?:[ \t\n\r\f/]++|[^ \t\n\r\f/>][^ \t\n\r\f/>=]*+(?:[ \t\n\r\f]*+=[ \t\n\r\f]*+'
        . '(?:"[^"]*+(?:"|\z)|\'[^\']*+(?:\'|\z)|[^ \t\n\r\f"\'>][^ \t\n\r\f>]*+|(?=>|\z)))?+)*+(?:>|\z)';

    // Everything in HTML that isn't text: comments, elements whose content is not markup, tags with their attributes.
    // Read the way browsers do, so that "text" here is text there; what never ends runs to the end of the document.
    private const MARKUP = '~<!--(?:-?>|.*?(?:--!?>|\z))'
        . '|<!\[CDATA\[.*'
        . '|<plaintext(?=[ \t\n\r\f/>]).*'
        . '|<(script|style|textarea|title|xmp|iframe|noembed|noframes|noscript)(?=[ \t\n\r\f/>])' . self::TAG_END
        . '.*?(?=</\1[ \t\n\r\f/>]|\z)'
        . '|</?[a-z][^ \t\n\r\f/>]*+' . self::TAG_END
        . '|<[!?/][^>]*+(?:>|\z)~is';

    // The block a cover keeps its content in; the layout belongs to it, not to the cover's own tag.
    private const COVER_CONTENT = '<div class="wp-block-cover__inner-container';

    private readonly BlockRegistry $registry;
    private readonly BlockRegistry $ownTypes;
    private ?Headings $headings = null;
    private readonly LayoutSupport $layout;

    public function __construct(
        ?BlockRegistry $registry = null,
        ?LayoutSupport $layout = null,
        private readonly ?SanitizerInterface $sanitizer = null,
    ) {
        $this->registry = $registry ?? new BlockRegistry();
        $this->ownTypes = new BlockRegistry([new Accordion(), new AccordionItem(), new AccordionHeading(), new Embed()]);
        $this->layout = $layout ?? new LayoutSupport();
    }

    /**
     * @param list<Block> $blocks
     */
    public function render(array $blocks): string
    {
        $blocks = Visibility::withoutHidden($blocks);
        $previous = $this->headings;
        $this->headings = null;
        try {
            // Every heading gets an id, but only in content that has a table of contents to link to them.
            if ($this->hasTableOfContents($blocks)) {
                $this->headings = new Headings($blocks, $this->renderVisible(...));
            }

            $html = '';
            foreach ($blocks as $block) {
                $html .= $this->renderVisible($block);
            }

            return $html;
        } finally {
            $this->headings = $previous;
        }
    }

    public function renderBlock(Block $block): string
    {
        $html = '';
        foreach (Visibility::withoutHidden([$block]) as $visible) {
            $html .= $this->renderVisible($visible);
        }

        return $html;
    }

    private function renderVisible(Block $block): string
    {
        return $this->headings?->html($block)
            ?? OpeningTag::addTo($this->blockHtml($block), Visibility::classes($block), []);
    }

    private function blockHtml(Block $block): string
    {
        $html = $this->sanitizer === null ? $this->savedHtml($block) : $this->sanitizedHtml($block, $this->sanitizer);

        $type = $block->name === null ? null : $this->registry->get($block->name) ?? $this->ownTypes->get($block->name);
        if ($type instanceof DynamicBlockInterface) {
            $html = $type->render($block, $html);
        } elseif ($type === null && $block->name === TableOfContents::NAME) {
            return (new TableOfContents())->render($block, $this->headings->list ?? []);
        }

        if ($block->name === null || !$this->layout->supports($block->name)) {
            return $html;
        }

        $layout = $this->layout->resolve($block);

        if ($block->name === 'core/cover') {
            $at = strpos($html, self::COVER_CONTENT);

            return $at === false ? $html : substr($html, 0, $at)
                . OpeningTag::addTo(substr($html, $at), $layout['classes'], $layout['styles']);
        }

        return OpeningTag::addTo($html, $layout['classes'], $layout['styles']);
    }

    /**
     * @param list<Block> $blocks
     */
    private function hasTableOfContents(array $blocks): bool
    {
        if ($this->registry->has(TableOfContents::NAME)) {
            return false;
        }
        foreach ($blocks as $block) {
            if ($block->name === TableOfContents::NAME || $this->hasTableOfContents($block->innerBlocks)) {
                return true;
            }
        }

        return false;
    }

    private function savedHtml(Block $block): string
    {
        $html = '';
        $index = 0;
        foreach ($block->innerContent as $part) {
            $html .= $part ?? $this->renderVisible($block->innerBlocks[$index++]);
        }

        return $html;
    }

    /**
     * The block's own HTML goes to the sanitizer in one piece, so its tags stay balanced: each inner block is
     * replaced by a random placeholder, rendered (and cleaned) on its own, and put back after cleaning. A sanitizer
     * that drops a placeholder (it sat inside a removed element) drops that inner block with it.
     *
     * A block belongs between tags. One that was saved inside a tag or a comment is dropped: its quotes would end the
     * attribute around it, and turn text the sanitizer has cleaned into markup.
     */
    private function sanitizedHtml(Block $block, SanitizerInterface $sanitizer): string
    {
        if ($block->innerContent === []) {
            return '';
        }

        $prefix = 'blockberg-inner-' . bin2hex(random_bytes(8)) . '-';
        $own = '';
        $inner = [];
        $index = 0;
        foreach ($block->innerContent as $part) {
            if ($part !== null) {
                $own .= $part;
                continue;
            }

            $placeholder = $prefix . $index . '-';
            $own .= $placeholder;
            $inner[$placeholder] = $this->renderVisible($block->innerBlocks[$index++]);
        }

        $clean = $sanitizer->sanitize($own, $block);

        if ($inner === []) {
            return $clean;
        }

        $nothing = array_fill_keys(array_keys($inner), '');
        $clean = preg_replace_callback(
            self::MARKUP,
            static fn (array $markup): string => strtr($markup[0], $nothing),
            $clean,
        ) ?? strtr($clean, $nothing);

        return strtr($clean, $inner);
    }
}
