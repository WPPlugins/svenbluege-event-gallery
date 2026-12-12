<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\Mail\EmailTemplateFormData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Mail\EmailTemplateListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Mail\EmailTemplatePreview;
use Svenbluege\Component\Eventgallery\Administrator\Library\Mail\EmailTemplateToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\EmailTemplateRecord;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * What the views of the page of the email templates and of the form of a template hand their
 * templates on WordPress - what View\Emailtemplates\HtmlView and View\Emailtemplate\HtmlView of the
 * component hand them on Joomla: the overview "Which mail is sent" per mail and language of the
 * languages port, the own templates grouped by mail, the form of a template with the placeholders,
 * and the toolbars as the definitions of the shared code (Mail\EmailTemplateToolbars). Publish,
 * Unpublish and Delete are the generic tasks of the list; the save of the form is the generic one
 * with the hooks of this class, the preview and Send test mail are tasks of the form.
 * concepts/mails.md, "The mails on WordPress".
 */
final class EmailTemplateScreens
{
    /** The record of an email template in the records port. */
    public const RECORD = 'Emailtemplate';

    /** The form screen. */
    public const FORM = 'emailtemplate';

    /** The list: the overview and every own template, grouped by mail. */
    public static function list(BackendView $view): void
    {
        $overview = EmailTemplateListData::overview();
        $items = EmailTemplateListData::rows();

        $view->items = $items;
        $view->state = null;
        $view->purposeOverview = $overview;
        $view->groups = EmailTemplateListData::groups($overview, $items);
        $view->sentIds = EmailTemplateListData::sentIds($overview);
        // the toggles for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(EmailTemplateToolbars::list($view->canChange, $view->offers(self::FORM)));
    }

    /**
     * The form: the engine form of the screen (formOf()) bound with the stored row, the posted
     * fields of a save which was refused, or the template as the address asks for it - Customise
     * of the overview names the mail and the language of a new one (`defaultkey`,
     * `defaultlanguage`), Load Default (`loaddefault=true`) the ones chosen in the form, by the
     * rules of the shared code (EmailTemplateFormData::prefill()). No override folder: the plugin
     * has none. An id nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the template; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? (int) Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('emailtemplates', 'notfound'));
        }

        $item = $row ?? (object) ['id' => 0, 'key' => null, 'language' => null, 'subject' => null, 'body' => null, 'attachments' => null, 'published' => null];
        $item->attachments = EmailTemplateRecord::attachmentsOf($item->attachments);
        $loadDefault = self::word('loaddefault') === 'true';
        // Customise starts a new template, Load Default reloads one: both name the mail and language
        $asked = $loadDefault || $id < 1;
        $item = EmailTemplateFormData::prefill($item, $loadDefault, $asked ? self::word('defaultkey') : '', $asked ? self::word('defaultlanguage') : '');

        $form = self::formOf($id);
        if (!Screens::may('core.edit.state')) {
            // as on Joomla (Model\StateFieldsTrait): shown, not stored
            $form->setFieldAttribute('published', 'disabled', 'true');
        }
        $form->bind($posted ?? (array) $item);
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = $item;
        $view->state = null;
        $view->placeholders = EmailTemplateFormData::placeholders();
        $view->overrideDirectory = null;
        $view->filterNote = 'COM_EVENTGALLERY_EMAILTEMPLATE_NOTE_WORDPRESS';
        // Send test mail is the task of the toolbar: WordPress takes no task from a link
        $view->setToolbar(EmailTemplateToolbars::form(
            $id < 1,
            EmailTemplateFormData::name((string) $item->key, (string) $item->language),
            null,
            'index.php?option=com_eventgallery&view=emailtemplate&loaddefault=true&id=' . $id
        ));
    }

    /**
     * The form of the screen and of its save (the hook `formOf` of Admin\FormTasks), and the filter
     * of the preview: emailtemplate.xml with
     *
     * - the attachments a list of the PDF files of the Media Library, each by its path below the
     *   upload folder, which Paths::mailAttachment() reads; the rule `options` refuses any other
     *   value, so no posted path leaves the upload folder;
     * - subject and body stored as posted for a user who may post unfiltered HTML (the capability
     *   `unfiltered_html`), else through the filter of a stored text (wp_kses_post()) - a mail of
     *   an administrator may carry a style block;
     * - the body marked for the code editor of WordPress (data-eg-code-editor), which the host
     *   script starts where the page loaded it.
     *
     * @param int $id the template of the address; 0 for a new one
     */
    public static function formOf(int $id = 0): Form
    {
        $form = WatermarkScreens::engineForm(self::FORM);

        $attachments = new \SimpleXMLElement('<field name="attachments" type="list" multiple="true" validate="options"'
            . ' layout="joomla.form.field.list-fancy-select" label="COM_EVENTGALLERY_EMAILTEMPLATE_ATTACHMENT"'
            . ' description="COM_EVENTGALLERY_EMAILTEMPLATE_ATTACHMENT_DESCRIPTION_WORDPRESS"/>');
        foreach (self::pdfFiles() as $file) {
            $option = $attachments->addChild('option');
            // assigned, not handed to addChild(): an ampersand of a file name is escaped then
            $option[0] = $file;
            $option->addAttribute('value', $file);
        }
        $form->setField($attachments, null, true, 'content');

        if (current_user_can('unfiltered_html')) {
            $form->setFieldAttribute('subject', 'filter', 'raw');
            $form->setFieldAttribute('body', 'filter', 'raw');
        }
        $form->setFieldAttribute('body', 'data-eg-code-editor', 'text/html');

        return $form;
    }

    /**
     * Before the rules of the form: the attachments as the record keeps them, a list without an
     * empty value - a form without any attachment chosen posts none, which is no attachment, as
     * Model\EmailtemplateModel::save() of Joomla takes it. The records port stores the list as
     * the JSON of Joomla's table (EmailTemplateRecord::bind()).
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id, string $action, Form $form): array
    {
        $data['attachments'] = EmailTemplateRecord::attachments($data['attachments'] ?? null);

        return $data;
    }

    /**
     * Save as Copy: the copy is unpublished (EmailTemplateRecord::copy()).
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return EmailTemplateRecord::copy($data);
    }

    /**
     * The preview of the posted fields (the `preview` hook of the entry): subject and body through
     * the filter of the form of the save (formOf()), so the preview renders nothing a save would not
     * store, then the shared renderer (Mail\EmailTemplatePreview::render()). JSON, kept by no cache;
     * a mail the installed version does not know is a 400. The dispatcher has checked the method,
     * the nonce and core.edit or core.create first: without them the request is a 303, no JSON.
     *
     * @param int $id the template of the address; 0 for a new one
     */
    public static function preview(int $id): never
    {
        $posted = FormTasks::posted();
        $fields = self::formOf($id)->filter([
            'subject' => \is_string($posted['subject'] ?? null) ? $posted['subject'] : '',
            'body' => \is_string($posted['body'] ?? null) ? $posted['body'] : '',
        ]);
        [$status, $answer] = EmailTemplatePreview::render(
            \is_string($posted['key'] ?? null) ? $posted['key'] : '',
            \is_string($posted['language'] ?? null) ? $posted['language'] : '',
            (string) ($fields['subject'] ?? ''),
            (string) ($fields['body'] ?? '')
        );

        nocache_headers();
        header('Cache-Control: no-store');
        wp_send_json($answer, $status, JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    /**
     * Send test mail (a task of the form): the saved template with the demo data of its mail to
     * the address of the current user, without the copy for the shop. Sent, the form says so with
     * the note `testmail`; a mail which did not go out shows the form with the posted values and
     * the reason - escaped where it is printed, as every sentence of a screen - and answers null.
     *
     * @param int $id the saved template of the address
     *
     * @return string|null the note; null when the form is shown
     */
    public static function sendTestMail(int $id): ?string
    {
        $to = (string) wp_get_current_user()->user_email;
        $result = EmailTemplatePreview::sendTest($id, $to);
        if ($result === null) {
            return 'notfound';
        }
        if ($result === true) {
            return 'testmail';
        }

        FormTasks::refused(self::FORM, FormTasks::posted(), $id, [Container::translator()->t('COM_EVENTGALLERY_EMAILTEMPLATE_TESTMAIL_FAILED', $to, $result)]);

        return null;
    }

    /**
     * The PDF files of the Media Library by their paths below the upload folder, sorted; a file
     * the library keeps outside that folder (an absolute path, a step up) is left out.
     *
     * @return string[]
     */
    private static function pdfFiles(): array
    {
        $files = [];
        $ids = get_posts([
            'post_type' => 'attachment',
            'post_mime_type' => 'application/pdf',
            'post_status' => 'inherit',
            'numberposts' => -1,
            'fields' => 'ids',
        ]);
        foreach ($ids as $attachment) {
            $file = (string) get_post_meta((int) $attachment, '_wp_attached_file', true);
            if ($file !== '' && !path_is_absolute($file) && !\in_array('..', explode('/', str_replace('\\', '/', $file)), true)
                && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'pdf') {
                $files[] = $file;
            }
        }
        sort($files);

        return array_values(array_unique($files));
    }

    /** A word of the address of the request; '' for none. */
    private static function word(string $name): string
    {
        $value = Input::text(INPUT_GET, $name);

        return \is_string($value) ? $value : '';
    }

    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(EmailTemplateRecord::TABLE))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
