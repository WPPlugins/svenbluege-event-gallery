<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

defined('ABSPATH') || exit;

/**
 * A list of attributes of an element - name => value, in the order they are printed - as
 * markup, and the one way a value is escaped for HTML.
 *
 * A renderer of the application which builds an element says its attributes as such a list
 * (File::getThumbnailAttributes(), Configuration\Slider::getAttributes(), Icons::attributes(),
 * File::getLightboxAttributes()). The list is then printed in one of two ways, which give the
 * same bytes:
 *
 * - a template prints it, $this->showAttributes($attributes): the snippet "attributes", every
 *   name and value through $this->attr(). That is the way of the output contract
 *   (documentation_internal/concepts/output-contract.md): no markup is put together as a
 *   string and printed;
 * - render() returns it as a string, for the methods which return markup - getThumbnailTag(),
 *   getJavaScriptConfigurationString(), Icons::svg() - which the templates not yet converted,
 *   the overrides of a site and the JSON answers use.
 */
final class Attributes
{
    /**
     * A value escaped for HTML, a text or a quoted attribute alike: the characters of markup
     * and both quotes; an entity which stands in the value already is left as it is. That is
     * what esc_html(), esc_attr() and esc_url() of WordPress do, which the build writes in
     * place of text(), attr() and address() of the view context - so a template prints the
     * same on both platforms -, and it is why a value which comes escaped (the address of
     * url(), the classes of an image tag, the alt text of a thumbnail) and a plain one print
     * alike. A byte which is no UTF-8 becomes the replacement character instead of emptying
     * the value.
     */
    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
    }

    /**
     * A value somebody typed - the password a wrong try left in its field, the name in a form
     * which comes back with a message - for a context of the view context, so that the field
     * holds again what was typed, character for character: `echo $this->attr(Attributes::typed($value))`.
     *
     * The contexts leave an entity which stands in a value as it is (escape() above), which is
     * right for a value the application made and wrong for this one: somebody who typed
     * "&amp;" would find "&" in the field, and a password which holds such letters would come
     * back as another password. So every "&" of the value is written as its entity here; then
     * no "&" of it starts an entity the contexts could leave alone, and what the page prints is
     * the value escaped once and whole - the bytes htmlspecialchars() gives with both quotes.
     */
    public static function typed(mixed $value): string
    {
        return str_replace('&', '&amp;', (string) $value);
    }

    /**
     * The attributes as they stand in a tag: a space, the name, the value in double quotes,
     * for every attribute. '' for none.
     *
     * @param array<string, mixed> $attributes name => value
     */
    public static function render(array $attributes): string
    {
        $markup = '';
        foreach ($attributes as $name => $value) {
            $markup .= ' ' . self::escape($name) . '="' . self::escape($value) . '"';
        }

        return $markup;
    }
}
