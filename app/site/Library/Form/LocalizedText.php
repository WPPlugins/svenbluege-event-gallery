<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The filter of a localized text which a form of the engine saves: what
 * Administrator\Filter\LocalizedTextFilter::filterText() does on Joomla, over the text filter of
 * the platform. A localized text is stored as JSON, one entry per language
 * ({"en-GB":"...","de-DE":"..."}); each entry goes through the filter of the platform for a text
 * an editor saves (TextFilterInterface::stored(): on Joomla the text filters of the site for the
 * groups of who saves, on WordPress the filter of the content of a post, which takes out a script,
 * the handler of an event and an address which runs a script).
 * A value which is no JSON object is filtered as one text, an empty value is null.
 * A field without a filter of its own asks for a text without markup: plain() for each entry.
 */
final class LocalizedText
{
    /**
     * @param mixed $text what the field posted: the JSON of a localized text
     * @param bool $markup true: the filter of a text an editor saves; false: a text without markup
     *
     * @return string|null the JSON with every entry filtered; a value which is no JSON object
     *                     filtered as one text; null for an empty value
     */
    public static function filter($text, bool $markup = true): ?string
    {
        if ($text == null || !is_scalar($text)) {
            return null;
        }

        $filter = Container::textFilter();
        $texts = json_decode((string) $text);
        if ($texts != null && is_object($texts)) {
            foreach ($texts as $tag => $value) {
                $entry = is_scalar($value) ? (string) $value : '';
                $texts->$tag = $markup ? $filter->stored($entry) : $filter->plain($entry);
            }

            return (string) json_encode($texts);
        }

        return $markup ? $filter->stored((string) $text) : $filter->plain((string) $text);
    }
}
