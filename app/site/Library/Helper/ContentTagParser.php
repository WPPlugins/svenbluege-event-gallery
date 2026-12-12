<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * Finds the content tags of Event Gallery in a text and reads their parameters:
 * {eventgallery event='folder' max_images=5} and {eventgallery-image event='folder' file='name.jpg'}.
 * The content plugin and the tests use it, and media/backend/vue/contenttag/contentTag.js follows the
 * same rule for the dialog of the editor buttons; it is written down in
 * documentation_internal/concepts/content-plugin.md ("Values").
 *
 * - A value in single quotes may hold any character; a single quote inside it is written twice:
 *   file='Peter''s party (2).jpg'. quote() writes a value this way.
 * - A value in double quotes follows the same rule with the double quote (older and hand-written
 *   tags: event="foo").
 * - A value without quotes holds letters, digits and _ @ - . : (older tags: mode=grid,
 *   image_ratio=4:3).
 * - An empty value counts as left out: the default applies.
 */
class ContentTagParser
{
    /** The name of the event tag: {eventgallery ...} */
    public const EVENT_TAG = 'eventgallery';

    /** The name of the image tag: {eventgallery-image ...} */
    public const IMAGE_TAG = 'eventgallery-image';

    /**
     * The tags of one name in an HTML text, each from its { to its }, in the order they appear.
     *
     * The name is followed by white space, so {eventgallery-image ...} is never an event tag. A tag
     * ends at its first } outside a quoted value, so a file name may hold a }. A tag whose quotes do
     * not pair up - a hand-written one - or which holds markup ends at its first }, as before 7.0.
     *
     * @return string[]
     */
    public static function findTags(string $text, string $name): array
    {
        // Without /u: an article may hold bytes which are no UTF-8, and every character the
        // pattern looks at is ASCII. A quoted value never holds a <, so it can not run across
        // markup into the rest of the article.
        $pattern = '/\{' . preg_quote($name, '/') . '\s'
            . '(?:(?:[^}\'"<]++|\'(?:[^\'<]++|\'\')*+\'|"(?:[^"<]++|"")*+")*+|[^}]*)'
            . '\}/';

        if (!preg_match_all($pattern, $text, $matches)) {
            return [];
        }

        return $matches[0];
    }

    /**
     * Every parameter of a tag with a value, by name; a name which comes twice keeps its first value.
     * The tag is expected with its HTML entities decoded (html_entity_decode()).
     *
     * @return array<string, string>
     */
    public static function getParameters(string $tag): array
    {
        $parameters = [];

        // a name starts after white space, so a key inside a quoted value is no parameter
        if (!preg_match_all(
            '/(?<=\s)([A-Za-z_][\w-]*)=(?:\'((?:[^\']|\'\')*)\'|"((?:[^"]|"")*)"|([@\w\-.:]+))?/u',
            $tag,
            $matches,
            PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL
        )) {
            return $parameters;
        }

        foreach ($matches as $match) {
            if (isset($match[2])) {
                $value = str_replace("''", "'", $match[2]);
            } elseif (isset($match[3])) {
                $value = str_replace('""', '"', $match[3]);
            } else {
                $value = $match[4] ?? '';
            }

            if ($value !== '' && !isset($parameters[$match[1]])) {
                $parameters[$match[1]] = $value;
            }
        }

        return $parameters;
    }

    /**
     * Extracts a parameter value from a content tag string, handling various quoting styles.
     *
     * @param string $string a string like foo="bar" bar="1223" bar=foobar bar='222'
     * @param string $key a string like foo
     * @param mixed $defaultValue the result for a parameter which is missing or empty
     * @return mixed the value of the parameter, else $defaultValue
     */
    public static function getParameterValue($string, $key, $defaultValue)
    {
        return self::getParameters((string)$string)[$key] ?? $defaultValue;
    }

    /**
     * A value as a tag writes it: in single quotes, a single quote inside written twice.
     */
    public static function quote(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }
}
