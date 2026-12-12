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
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;

defined('ABSPATH') || exit;

/**
 * The mail a mail template is for (type emailtemplatekeys, admin/forms/emailtemplate.xml): a select
 * of the keys of the mails (EmailTemplateManager::getEmailtemplateKeys()) by their translated
 * names, written as Joomla's select.genericlist writes a select (SelectMarkup), the key of the
 * template selected (concepts/mails.md, "The back end"). The Joomla field of the component is a
 * shell over markup().
 */
final class EmailtemplatekeysField extends Field
{
    protected $type = 'emailtemplatekeys';

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value);
    }

    /** @param mixed $value the key of the mail */
    public static function markup(string $name, string $id, $value): string
    {
        $translator = Container::translator();
        $options = [];
        foreach (EmailTemplateManager::getInstance()->getEmailtemplateKeys() as $key => $displayName) {
            $options[] = [(string) $key, $translator->t((string) $displayName), 'disable' => false, 'class' => '', 'onclick' => ''];
        }

        return SelectMarkup::list($name, $id, 'class="form-select"', $options, is_scalar($value) ? (string) $value : '');
    }
}
