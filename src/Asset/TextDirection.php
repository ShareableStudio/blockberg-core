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

namespace Blockberg\Core\Asset;

/**
 * Whether a locale is written right to left, so the adapters can load the RTL builds of the editor files
 * (`blockberg-rtl.css`, `frontend-rtl.css`). The editor itself takes the direction from its translations.
 *
 * @internal shared by the adapters; not part of the public API
 */
final class TextDirection
{
    /**
     * Languages written right to left (ISO 639 codes), as WordPress and CLDR list them.
     */
    private const RTL_LANGUAGES = [
        'ar', 'arc', 'ckb', 'dv', 'fa', 'he', 'khw', 'ks', 'ps', 'sd', 'syr', 'ug', 'ur', 'yi',
    ];

    /**
     * @param string $locale `he`, `he_IL`, `ar-EG`, `fa_IR.UTF-8` …
     */
    public static function isRightToLeft(string $locale): bool
    {
        $language = strtolower((string) preg_split('/[-_.@]/', trim($locale))[0]);

        return in_array($language, self::RTL_LANGUAGES, true);
    }

    /**
     * The direction setting of an adapter: true or false forces it, null derives it from the locale.
     */
    public static function resolve(?bool $rtl, ?string $locale): bool
    {
        if ($rtl !== null) {
            return $rtl;
        }

        return $locale !== null && self::isRightToLeft($locale);
    }
}
