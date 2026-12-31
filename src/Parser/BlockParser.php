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

namespace Blockberg\Core\Parser;

/**
 * Parses serialized block HTML (the format the block editor saves) into a list of blocks.
 *
 * Delimiters are HTML comments: `<!-- wp:name {"json":"attrs"} -->` … `<!-- /wp:name -->`, or the void form
 * `<!-- wp:name /-->`. A name without a namespace is in `core/` (`wp:paragraph` is `core/paragraph`).
 *
 * The parser never throws and never drops content. Anything it can't read as a block stays freeform HTML:
 * a delimiter with invalid JSON, a closer with no matching opener, and an opener that is never closed (from
 * that opener to the end of the document), and blocks nested deeper than MAX_DEPTH.
 */
final class BlockParser
{
    // The start of a block delimiter. Groups: 1 closer slash, 2 name.
    private const START = '<!--\s+(/)?wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)\s+';

    // Far more than anybody nests by hand. PHP crashes on objects nested tens of thousands deep.
    private const MAX_DEPTH = 200;

    /** @var list<Block> */
    private array $output = [];

    /** @var list<array{name: string, attributes: array<string, mixed>, json: ?string, start: int, blocks: list<Block>, content: list<?string>}> */
    private array $stack = [];

    /** @var list<string> names of the open blocks below MAX_DEPTH, which stay text */
    private array $tooDeep = [];

    /**
     * @return list<Block>
     */
    public function parse(string $document): array
    {
        $this->output = [];
        $this->stack = [];
        $this->tooDeep = [];

        $cursor = 0;
        foreach (self::delimiters($document) as [$start, $end, $isCloser, $name, $json, $isVoid]) {
            $attributes = $json === null ? [] : self::decodeAttributes($json);
            if ($attributes === null) {
                continue; // invalid JSON: the delimiter stays part of the surrounding text
            }

            if ($this->staysText($name, $isCloser && $json === null && !$isVoid, $isVoid)) {
                continue;
            }

            $textBefore = substr($document, $cursor, $start - $cursor);

            if ($isCloser) {
                if ($json !== null || $isVoid || !$this->closes($name)) {
                    continue; // not a closer we can match: plain text
                }
                $this->closeBlock($textBefore);
            } elseif ($isVoid) {
                $this->addText($textBefore);
                $this->addBlock(new Block($name, $attributes, [], [], $json));
            } else {
                $this->addText($textBefore);
                $this->stack[] = [
                    'name' => $name,
                    'attributes' => $attributes,
                    'json' => $json,
                    'start' => $start,
                    'blocks' => [],
                    'content' => [],
                ];
            }

            $cursor = $end;
        }

        if ($this->stack !== []) {
            // Unclosed opener: keep everything from the outermost one onwards as freeform HTML, untouched.
            $this->output[] = Block::freeform(substr($document, $this->stack[0]['start']));
            $this->stack = [];
        } else {
            $this->addText(substr($document, $cursor));
        }

        $output = $this->output;
        $this->output = [];

        return $output;
    }

    /**
     * Finds the block delimiters. The attributes can't contain `-->`, so each delimiter lies between two of them, and
     * a broken one can't swallow the comments after it. Every byte is looked at a fixed number of times, however long
     * the attributes are: a pattern for the whole delimiter runs into the limits of PCRE.
     *
     * @return \Generator<array{int, int, bool, string, ?string, bool}> start, end, closer, name, JSON, void
     */
    private static function delimiters(string $document): \Generator
    {
        $from = 0;
        while (($close = strpos($document, '-->', $from)) !== false) {
            $part = substr($document, $from, $close - $from);
            $isVoid = str_ends_with($part, '/');
            $body = $isVoid ? substr($part, 0, -1) : $part;
            $trimmed = rtrim($body, " \t\n\r\v\f");

            $found = false;
            if ($trimmed !== $body && str_ends_with($trimmed, '}')) {
                $found = preg_match('~' . self::START . '(?=\{)~', $trimmed, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL);
            } elseif ($trimmed !== $body && ($last = strrpos($body, '<!--')) !== false) {
                $found = preg_match('~\G' . self::START . '\z~', $body, $match, PREG_OFFSET_CAPTURE | PREG_UNMATCHED_AS_NULL, $last);
            }

            if ($found === 1) {
                $attributesAt = $match[0][1] + strlen((string) $match[0][0]);
                yield [
                    $from + $match[0][1],
                    $close + 3,
                    $match[1][0] !== null,
                    self::normalizeName((string) $match[2][0]),
                    $attributesAt < strlen($trimmed) ? substr($trimmed, $attributesAt) : null,
                    $isVoid,
                ];
            }

            $from = $close + 3;
        }
    }

    /**
     * Whether a delimiter lies below MAX_DEPTH. Its block and everything in it is text of the block around it.
     */
    private function staysText(string $name, bool $isCloser, bool $isVoid): bool
    {
        if ($this->tooDeep !== []) {
            if ($isCloser && $this->tooDeep[array_key_last($this->tooDeep)] === $name) {
                array_pop($this->tooDeep);
            } elseif (!$isCloser && !$isVoid) {
                $this->tooDeep[] = $name;
            }

            return true;
        }

        if ($isCloser || $isVoid || count($this->stack) < self::MAX_DEPTH) {
            return false;
        }

        $this->tooDeep[] = $name;

        return true;
    }

    private function closes(string $name): bool
    {
        return $this->stack !== [] && $this->stack[array_key_last($this->stack)]['name'] === $name;
    }

    private function closeBlock(string $textBefore): void
    {
        $frame = array_pop($this->stack);
        assert($frame !== null);

        // Keep an empty string for `<!-- wp:x --><!-- /wp:x -->`, so it isn't mistaken for the void form.
        if ($textBefore !== '' || $frame['content'] === []) {
            $frame['content'][] = $textBefore;
        }

        $this->addBlock(new Block(
            $frame['name'],
            $frame['attributes'],
            $frame['blocks'],
            $frame['content'],
            $frame['json'],
        ));
    }

    private function addText(string $text): void
    {
        if ($text === '') {
            return;
        }

        if ($this->stack === []) {
            $this->output[] = Block::freeform($text);

            return;
        }

        $this->stack[array_key_last($this->stack)]['content'][] = $text;
    }

    private function addBlock(Block $block): void
    {
        if ($this->stack === []) {
            $this->output[] = $block;

            return;
        }

        $top = array_key_last($this->stack);
        $this->stack[$top]['blocks'][] = $block;
        $this->stack[$top]['content'][] = null;
    }

    private static function normalizeName(string $name): string
    {
        return str_contains($name, '/') ? $name : 'core/' . $name;
    }

    /**
     * The delimiter pattern only matches `{…}`, so valid JSON here is always an object (`{"0":"a"}` included).
     *
     * @return array<string, mixed>|null null when the JSON is invalid
     */
    private static function decodeAttributes(string $json): ?array
    {
        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : null;
    }
}
