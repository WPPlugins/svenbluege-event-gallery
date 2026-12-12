<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Mail;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;

defined('ABSPATH') || exit;

/**
 * The toolbars of the page of the email templates and of the form of a template, as definitions
 * the views hand to the platform (Backend\Toolbar). See documentation_internal/concepts/mails.md, "The back end".
 */
final class EmailTemplateToolbars
{
    /**
     * The list: New; Actions with Edit, Publish and Unpublish for a user who may change the state
     * (the tasks refuse anybody else), and Delete with its question; Options. New and Edit only
     * where the platform has the form of a template.
     *
     * @param bool $canChange the user may change the state (core.edit.state)
     * @param bool $withForm  the platform has the form of an email template
     */
    public static function list(bool $canChange, bool $withForm): Toolbar
    {
        $actions = $withForm ? [Toolbar::button('edit', 'emailtemplate.edit')] : [];
        if ($canChange) {
            $actions[] = Toolbar::button('publish', 'emailtemplates.publish');
            $actions[] = Toolbar::button('unpublish', 'emailtemplates.unpublish');
        }
        $actions[] = Toolbar::button('delete', 'emailtemplates.delete', ['message' => 'COM_EVENTGALLERY_EMAILTEMPLATES_DELETE_CONFIRM', 'listCheck' => true]);

        $toolbar = new Toolbar('COM_EVENTGALLERY_EMAILTEMPLATES');
        if ($withForm) {
            $toolbar->add('new', 'emailtemplate.add');
        }

        return $toolbar->addActions($actions)->add('options');
    }

    /**
     * The form: "Email Template: Order confirmation · de-DE" or "New Email Template"; Save, Save &
     * Close, Save as Copy for a saved template, Close; then, for a saved template, Send test mail
     * and Load Default. Send test mail is a link where the platform hands its address (Joomla,
     * with the token in it), else the task emailtemplate.sendtestmail, which the form posts with
     * its token (WordPress). Load Default is a link: the script of the form adds the mail and the
     * language chosen in it.
     *
     * @param bool        $isNew          the template is not saved yet
     * @param string      $name           the name of a saved template (EmailTemplateFormData::name())
     * @param string|null $testMailUrl    the internal address of Send test mail; null for the task
     * @param string      $loadDefaultUrl the internal address of Load Default
     */
    public static function form(bool $isNew, string $name, ?string $testMailUrl, string $loadDefaultUrl): Toolbar
    {
        $toolbar = $isNew
            ? new Toolbar('COM_EVENTGALLERY_EMAILTEMPLATE_TITLE_NEW', [], 'mail')
            : new Toolbar('COM_EVENTGALLERY_EMAILTEMPLATE_TITLE_EDIT', [$name], 'mail');

        $toolbar->add('apply', 'emailtemplate.apply')->add('save', 'emailtemplate.save');
        if (!$isNew) {
            $toolbar->add('save2copy', 'emailtemplate.save2copy');
        }
        $toolbar->add('cancel', 'emailtemplate.cancel', ['label' => 'JTOOLBAR_CLOSE']);

        if ($isNew) {
            return $toolbar;
        }

        $testMail = ['icon' => 'mail', 'label' => 'COM_EVENTGALLERY_BUTTON_SENDTESTMAIL_DESC'];
        if ($testMailUrl !== null) {
            $toolbar->add('link', '', $testMail + ['url' => $testMailUrl]);
        } else {
            $toolbar->add('standard', 'emailtemplate.sendtestmail', $testMail + ['name' => 'mail']);
        }

        return $toolbar->add('link', '', ['icon' => 'file', 'label' => 'COM_EVENTGALLERY_BUTTON_RESETMAILTEMPLATE_DESC', 'url' => $loadDefaultUrl]);
    }
}
