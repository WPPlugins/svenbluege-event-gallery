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
 * Joomla's language of the site (type language, the language of an order and of a mail template):
 * a list whose options after the ones of the XML ("All", `*`) are the languages of the site of the
 * platform (Port\LanguagesInterface::all()) by their tags and names, as Joomla's field lists the
 * installed languages of the site. Joomla keeps its own field; the control is the platform's in
 * the parity test, since Joomla's reads the language packs installed on the test site
 * (architecture/form-engine.md, "Some controls are the platform's").
 */
final class LanguageField extends ListField
{
    protected $type = 'Language';

    protected function options(): array
    {
        $languages = [];
        foreach (Container::languages()->all() as $tag => $name) {
            $languages[] = [(string) $tag, (string) $name];
        }

        return array_merge(parent::options(), self::asOptions($languages));
    }
}
