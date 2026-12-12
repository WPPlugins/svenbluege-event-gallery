<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

defined('ABSPATH') || exit;

/**
 * The style of a theme, as a page loads it after the stylesheet of the frontend.
 *
 * It has the shape of tokens.less: a block with the plain light values, then an @supports
 * block with the light-dark() pairs for the browsers which know it, both on :where(:root).
 * Zero specificity, as the defaults, and later than them, so the theme wins over tokens.less;
 * a `:root { --eg-... }` of the theme slot or of the site owner has a higher specificity and
 * wins over the theme wherever it loads (concepts/design-editor.md, "On the page").
 *
 * A theme with a font of the headings also gives it to the names of the events, which keep the
 * font of the template's headings otherwise; a rule in the stylesheet could not tell an unset
 * token from a set one and would take the template's font away from every site.
 */
final class ThemeStyle
{
    /** The names of the events: the head of an event page, the cards and the rows of the lists. */
    public const EVENT_NAMES = ['.eg-event-head > .displayname', '.eg-card__event-title', '.eg-event-row .displayname'];

    public static function css(Theme $theme): string
    {
        return self::fromTokens(Derivation::tokens($theme));
    }

    /** @param array<string, string|array{light: string, dark: string}> $tokens */
    public static function fromTokens(array $tokens): string
    {
        if ($tokens === []) {
            return '';
        }

        $plain = [];
        $pairs = [];
        foreach (array_keys(Tokens::LIST) as $name) {
            if (!isset($tokens[$name])) {
                continue;
            }
            $value = $tokens[$name];
            if (is_array($value)) {
                $plain[] = '--eg-' . $name . ':' . $value['light'] . ';';
                if ($value['light'] !== $value['dark']) {
                    $pairs[] = '--eg-' . $name . ':light-dark(' . $value['light'] . ', ' . $value['dark'] . ');';
                }
            } else {
                $plain[] = '--eg-' . $name . ':' . $value . ';';
            }
        }

        $css = ':where(:root){' . implode('', $plain) . '}';
        if ($pairs !== []) {
            $css .= '@supports (color: light-dark(#000, #fff)){:where(:root){' . implode('', $pairs) . '}}';
        }
        if (isset($tokens['font-display'])) {
            $css .= implode(',', self::EVENT_NAMES) . '{font-family:var(--eg-font-display);}';
        }

        return $css;
    }
}
