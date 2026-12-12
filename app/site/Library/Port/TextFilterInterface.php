<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Takes the markup out of a text. Two questions, which are not the same:
 *
 * - plain(): a text which comes from outside the application is cleaned before it is stored -
 *   the title, the caption and the date an image carries in its metadata
 *   (File\LocalFile::updateMetadata()).
 * - withoutTags(): a text of the site which may hold markup - the title or the caption of an
 *   image, the name of an event - is shown in a place which takes none: an attribute, the alt
 *   text of an image (File\File::getAltPlainText(), getPlainTextTitle()).
 *
 * And a third question, which is the opposite one and stands here because it is asked of the
 * same texts: a text of the site as a page shows it with its markup - prepared() for a text
 * of a page, richText() for a text a class writes into a string of markup. And the fifth, the
 * same text on its way in: stored(), an editor's text as the platform stores it.
 *
 * Removing markup from a text nobody may trust is the work of a filter which is kept up to
 * date against the tricks of the day. Both platforms have one, and the application uses the
 * one of the platform it runs on instead of a copy of its own: on Joomla the input filter
 * (Platform\Joomla\JoomlaTextFilter). What exactly a filter does with a text which is broken
 * on purpose is its own business; the application relies on the result having no markup.
 */
interface TextFilterInterface
{
    /**
     * The text without markup: no element, no attribute, no script. The words between the
     * tags of harmless markup stay, as do line breaks.
     */
    public function plain(string $text): string;

    /**
     * The words of a text of the site without its tags, for a place which takes no markup.
     * Nothing is escaped and no entity is decoded: who prints the result escapes it, as
     * before. A `<` which opens no tag stays ("a < b"), which is why this is not plain():
     * the filter for a text from outside cuts such a text on one platform and writes the
     * character as an entity on the other.
     *
     * On Joomla it is PHP's strip_tags(), which the application called itself until the
     * scanner of WordPress.org refused the function in shared code; on WordPress the function
     * the scanner names in its place, which also drops what a script or a style element holds
     * and the white space around the text.
     */
    public function withoutTags(string $text): string;

    /**
     * A text an editor of the site wrote - the text of an event, the greeting of a list, the
     * description of a category - as the platform shows such a text on a page. The one method
     * of this port which takes no markup out by contract: it hands back markup, and a template
     * prints the result as rich text (richText() of the view context).
     *
     * On Joomla the content plugins of the site run over it (the event onContentPrepare: a
     * module loaded by its position, a mail address hidden from robots, a tag of Event Gallery
     * itself), which is what an editor of a Joomla site expects of any text. On WordPress the
     * text is shown as it is written, without what the filter of a post takes out: no shortcode
     * and no filter of another plugin runs over it.
     *
     * @param string $context what the text is, for the plugins of a platform which has them, as
     *                        the templates have always named it: com_eventgallery.event,
     *                        com_eventgallery.events, com_eventgallery.category,
     *                        com_eventgallery.eventaccess
     * @return string the text with its markup, not escaped
     */
    public function prepared(string $text, string $context): string;

    /**
     * A text an editor of the site wrote, which may hold markup - the title and the caption of
     * an image -, for a class which writes it into a string of markup it builds itself
     * (File\File::getLightBoxTitle()). It is what richText() of the view context is for a
     * template: the platform decides which markup an editor may write, and where. A template
     * needs no port for it - the build of the WordPress plugin writes the function of WordPress
     * in its place -, a class has only this one.
     *
     * On Joomla the text comes back as it is stored: the text filters of the site ran over it
     * when it was saved, and no content plugin runs over it (that is prepared()). On WordPress
     * it passes the filter of the content of a post, which takes out a script, the handler of
     * an event and an address which runs a script, wherever the text came from.
     *
     * @return string the text with the markup the platform lets an editor write, not escaped
     */
    public function richText(string $text): string;

    /**
     * A text an editor of the site wrote in a form of the backend - the title and the text of an
     * event, a password hint, the meta texts - as the platform stores such a text: the filter a
     * save runs over it (the form engine, Form\LocalizedText::filter(), for each language).
     *
     * On Joomla the text filters of the site for the groups of who saves
     * (ComponentHelper::filterText(): Global Configuration -> Text Filters), as the forms of
     * Joomla filtered it (Administrator\Filter\LocalizedTextFilter). On WordPress the filter of
     * the content of a post (wp_kses_post()), which takes out a script, the handler of an event
     * and an address which runs a script.
     *
     * @return string the text with the markup the platform lets an editor store, not escaped
     */
    public function stored(string $text): string;
}
