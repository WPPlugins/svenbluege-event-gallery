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
 * The languages the site of the platform speaks to its visitors: what a mail template can be
 * written for, and what the overview of the mail templates shows a column for.
 *
 * Not the languages of a localizable text (TranslatorInterface::languages(), the default first):
 * this list is every language of the site, by its tag, with the name a person reads.
 */
interface LanguagesInterface
{
    /**
     * @return array<string, string> tag => the name of the language in itself (Deutsch
     *         (Deutschland)), the tag where the platform knows no name; sorted by the tag. The
     *         value "all languages" (`*`) of a form is not one of them
     */
    public function all(): array;
}
