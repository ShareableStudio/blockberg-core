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

/**
 * Finds the tags in HTML the way browsers do: a ">" or a tag inside an attribute, a comment or a script is not one.
 *
 * @internal
 */
final class Markup
{
    // The rest of a tag after its name, up to and including ">".
    private const TAG_END = '(?:[ \t\n\r\f/]++|[^ \t\n\r\f/>][^ \t\n\r\f/>=]*+(?:[ \t\n\r\f]*+=[ \t\n\r\f]*+'
        . '(?:"[^"]*+(?:"|\z)|\'[^\']*+(?:\'|\z)|[^ \t\n\r\f"\'>][^ \t\n\r\f>]*+|(?=>|\z)))?+)*+(?:>|\z)';

    // Everything in HTML that isn't text: comments, elements whose content is not markup, tags with their attributes.
    // Read the way browsers do, so that "text" here is text there; what never ends runs to the end of the document.
    public const PATTERN = '~<!--(?:-?>|.*?(?:--!?>|\z))'
        . '|<!\[CDATA\[.*'
        . '|<plaintext(?=[ \t\n\r\f/>]).*'
        . '|<(script|style|textarea|title|xmp|iframe|noembed|noframes|noscript)(?=[ \t\n\r\f/>])' . self::TAG_END
        . '.*?(?=</\1[ \t\n\r\f/>]|\z)'
        . '|</?[a-z][^ \t\n\r\f/>]*+' . self::TAG_END
        . '|<[!?/][^>]*+(?:>|\z)~is';

    /**
     * Whether the HTML is one element with this name, from its first tag to its last: nothing beside it, and no closing
     * tag that belongs to something around it.
     */
    public static function isOneElement(string $html, string $name): bool
    {
        $html = trim($html);
        if (preg_match_all(self::PATTERN, $html, $tags, PREG_OFFSET_CAPTURE) === false) {
            return false;
        }

        $depth = 0;
        foreach ($tags[0] as $index => [$tag, $offset]) {
            if (preg_match('~^<(/?)' . $name . '(?=[ \t\n\r\f/>])~i', $tag, $match) !== 1) {
                if ($index === 0) {
                    return false;
                }
                continue;
            }
            if ($index === 0 && ($match[1] !== '' || $offset !== 0)) {
                return false;
            }
            $depth += $match[1] === '' ? 1 : -1;
            if ($depth === 0) {
                return $offset + strlen($tag) === strlen($html);
            }
        }

        return false;
    }
}
