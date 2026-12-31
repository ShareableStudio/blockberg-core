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

namespace Blockberg\Core\Renderer\Block;

use Blockberg\Core\Parser\Block;
use Blockberg\Core\Renderer\DynamicBlockInterface;

/**
 * An embedded video. The editor saves only its address; WordPress asks the video site for the player when a page is
 * shown. We build the player ourselves, for YouTube and Vimeo, without a request. Any other address becomes a link.
 *
 * @internal
 */
final class Embed implements DynamicBlockInterface
{
    public function name(): string
    {
        return 'core/embed';
    }

    public function render(Block $block, string $innerHtml): string
    {
        $url = $block->attributes['url'] ?? null;
        if (!is_string($url)) {
            return $innerHtml;
        }

        $content = $this->player($url) ?? $this->link($url);

        // Only the text between the wrapper's tags is replaced: what an author put there instead stays as it was.
        return preg_replace_callback(
            '~(<div class="wp-block-embed__wrapper">)[^<]*(</div>)~',
            static fn (array $wrapper): string => $wrapper[1] . $content . $wrapper[2],
            $innerHtml,
            1,
        ) ?? $innerHtml;
    }

    private function player(string $url): ?string
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }
        $host = preg_replace('~^(?:www|m|music)\.~', '', strtolower($parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $video = null;
        if ($host === 'youtu.be') {
            $video = substr($path, 1);
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com'], true)) {
            $video = $path === '/watch' ? ($query['v'] ?? null) : preg_replace('~^/(?:embed|shorts|live)/~', '', $path);
        }
        if (is_string($video) && preg_match('~^[A-Za-z0-9_-]{6,20}/?$~D', $video) === 1) {
            return $this->iframe('https://www.youtube-nocookie.com/embed/' . rtrim($video, '/'), 'YouTube');
        }

        // An unlisted video has a second part, which the player takes as "h".
        if (
            in_array($host, ['vimeo.com', 'player.vimeo.com'], true)
            && preg_match('~^/(?:video/)?([0-9]+)(?:/([0-9a-f]+))?/?$~D', $path, $match) === 1
        ) {
            $hash = $match[2] ?? $query['h'] ?? '';
            $hash = is_string($hash) && preg_match('~^[0-9a-f]+$~D', $hash) === 1 ? '&amp;h=' . $hash : '';

            return $this->iframe('https://player.vimeo.com/video/' . $match[1] . '?dnt=1' . $hash, 'Vimeo');
        }

        return null;
    }

    private function iframe(string $source, string $title): string
    {
        return '<iframe src="' . $source . '" title="' . $title . '" loading="lazy" allowfullscreen'
            . ' allow="encrypted-media; fullscreen; picture-in-picture"'
            . ' referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }

    private function link(string $url): string
    {
        $text = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

        return preg_match('~^https?://~i', $url) === 1 ? '<a href="' . $text . '">' . $text . '</a>' : $text;
    }
}
