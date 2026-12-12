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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FlickrAccountFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\S3AccountFactory;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

/**
 * "Where the images come from" of the event form (type foldertype): the source as a row of
 * segments (radio buttons, name jform[foldertypeid]) - only the sources of this installation - and
 * below them the fields of the chosen source only:
 *
 * - Local: the folder name (#foldertype-0-foldername)
 * - S3 Storage: the account (the select jform[s3accountid]) and the folder in the bucket
 *   (#foldertype-3-foldername); without an account the way to the S3 accounts
 * - Flickr: the account (#foldertype_2_account), the album ID (#foldertype-2-photosetid) with the
 *   button "Choose album" and the name of the album on Flickr (#foldertype-2-title); without an
 *   account the way to the Flickr accounts
 * - Google Photos: the folder name (#foldertype-5-foldername) and the shared album links, an editor
 *   which keeps the links in jform[googlephotossharedpageurl], separated by ";"
 *
 * The inputs of a source carry no name; media/backend/js/EventForm.js copies the one of the chosen
 * source into the hidden jform[folder] and the Flickr account and album name into
 * jform[flickraccountid] and jform[flickrtitle], so the form posts what it always posted. Only the
 * folder input of the chosen source is required, with its own label and error text
 * (data-validation-text); the model says the same when the browser did not check.
 *
 * Shared code: the sources are the installed kinds of storage whose folder class this platform
 * has (WordPress: Local and S3), and the factories of the accounts are asked only for a source which
 * is offered. The texts come from the translator, the addresses of the account lists from the URL
 * builder, escaped once. One of the controls which are the platform's: the Joomla field of the
 * component prints this markup and appends the dialog of the Flickr albums, a layout of Joomla.
 * See documentation_internal/concepts/event-form.md.
 */
final class FoldertypeField extends Field
{
    protected $type = 'foldertype';

    /**
     * The word of every source, in the order of the segments (the one of the event list's filter).
     */
    public const SOURCE_KEYS = [
        FolderType::LOCAL => 'COM_EVENTGALLERY_EVENTS_SOURCE_LOCAL',
        FolderType::S3 => 'COM_EVENTGALLERY_EVENTS_SOURCE_S3',
        FolderType::FLICKR => 'COM_EVENTGALLERY_EVENTS_SOURCE_FLICKR',
        FolderType::GOOGLE_PHOTOS => 'COM_EVENTGALLERY_EVENTS_SOURCE_GOOGLEPHOTOS',
    ];

    /**
     * The folder input of every source, its label, its hint and the text which says that it is empty.
     */
    public const FOLDER_INPUTS = [
        FolderType::LOCAL => [
            'id' => 'foldertype-0-foldername',
            'label' => 'COM_EVENTGALLERY_EVENT_FOLDER_LABEL',
            'hint' => 'COM_EVENTGALLERY_EVENT_FOLDER_LOCAL_HINT',
            'required' => 'COM_EVENTGALLERY_EVENT_FOLDER_REQUIRED',
        ],
        FolderType::S3 => [
            'id' => 'foldertype-3-foldername',
            'label' => 'COM_EVENTGALLERY_EVENT_S3_FOLDER_LABEL',
            'hint' => 'COM_EVENTGALLERY_EVENT_S3_FOLDER_HINT',
            'required' => 'COM_EVENTGALLERY_EVENT_S3_FOLDER_REQUIRED',
        ],
        FolderType::FLICKR => [
            'id' => 'foldertype-2-photosetid',
            'label' => 'COM_EVENTGALLERY_EVENT_FLICKR_ALBUM_LABEL',
            'hint' => 'COM_EVENTGALLERY_EVENT_FLICKR_ALBUM_HINT',
            'required' => 'COM_EVENTGALLERY_EVENT_FLICKR_ALBUM_REQUIRED',
        ],
        FolderType::GOOGLE_PHOTOS => [
            'id' => 'foldertype-5-foldername',
            'label' => 'COM_EVENTGALLERY_EVENT_FOLDER_LABEL',
            'hint' => 'COM_EVENTGALLERY_EVENT_GOOGLE_FOLDER_HINT',
            'required' => 'COM_EVENTGALLERY_EVENT_FOLDER_REQUIRED',
        ],
    ];

    /**
     * The sentence under the segments, per source.
     */
    public const SOURCE_HINTS = [
        FolderType::LOCAL => 'COM_EVENTGALLERY_EVENT_SOURCE_HINT_LOCAL',
        FolderType::S3 => 'COM_EVENTGALLERY_EVENT_SOURCE_HINT_S3',
        FolderType::FLICKR => 'COM_EVENTGALLERY_EVENT_SOURCE_HINT_FLICKR',
        FolderType::GOOGLE_PHOTOS => 'COM_EVENTGALLERY_EVENT_SOURCE_HINT_GOOGLEPHOTOS',
    ];

    /**
     * The texts of the link editor of Google Photos, by the name EventForm.js uses; %d is the number
     * of a link.
     */
    public const LINK_TEXT_KEYS = [
        'up' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_UP',
        'down' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_DOWN',
        'remove' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_REMOVE',
        'added' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_ADDED',
        'moved' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_MOVED',
        'removed' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_REMOVED',
        'duplicate' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_DUPLICATE',
        'emptyInput' => 'COM_EVENTGALLERY_EVENT_GOOGLE_LINK_EMPTY_INPUT',
    ];

    /** The values of the form the source shows. */
    private const VALUES = ['id', 'foldertypeid', 'folder', 's3accountid', 'flickraccountid', 'flickrtitle', 'googlephotossharedpageurl'];

    protected function control(): string
    {
        $values = [];
        foreach (self::VALUES as $name) {
            $values[$name] = $this->form !== null ? $this->form->getValue($name) : null;
        }

        return self::markup($values);
    }

    /**
     * The language key of the text which says that the folder of a source is empty: "Enter a folder
     * name.", "Enter the album ID, or choose the album." - the same the browser shows.
     */
    public static function requiredMessageKey($folderTypeId): string
    {
        return self::FOLDER_INPUTS[(int) $folderTypeId]['required'] ?? 'COM_EVENTGALLERY_EVENT_FOLDER_REQUIRED';
    }

    /**
     * The kinds of storage of this installation: the published folder types whose folder class
     * the platform has - all of them on Joomla, Local on WordPress.
     *
     * @return array<int, FolderType> by their id
     */
    public static function installed(): array
    {
        $installed = [];
        foreach (FolderTypeFactory::getInstance()->getFolderTypes(true) ?? [] as $id => $folderType) {
            /** @var FolderType $folderType */
            if (class_exists(ltrim((string) $folderType->getFolderHandlerClassname(), '\\'))) {
                $installed[$id] = $folderType;
            }
        }

        return $installed;
    }

    /**
     * The sources the segments offer, in the order of the event list's filter: those of this
     * installation which the form knows.
     *
     * @return array<int, string> folder type id => language key of its word
     */
    public static function sources(): array
    {
        $installed = self::installed();

        $sources = [];
        foreach (self::SOURCE_KEYS as $id => $key) {
            if (isset($installed[$id])) {
                $sources[$id] = $key;
            }
        }

        return $sources;
    }

    /**
     * Whether the form shows the dialog of the Flickr albums (the snippet event/flickralbums): the
     * segments offer Flickr, and there is an account whose albums the dialog can list - without one
     * the source says the way to the Flickr accounts instead of "Choose album".
     */
    public static function offersFlickrAlbums(): bool
    {
        return isset(self::sources()[FolderType::FLICKR]) && count(FlickrAccountFactory::getInstance()->getUsableAccounts()) > 0;
    }

    /**
     * The source the form starts with: the one of the event, the default folder type for a new
     * event or for a source which is not offered any more.
     *
     * @param mixed $value the value of foldertypeid
     * @param array<int, string> $sources
     */
    public static function currentSource($value, array $sources): int
    {
        if ($value !== null && $value !== '' && is_scalar($value) && isset($sources[(int) $value])) {
            return (int) $value;
        }

        $default = FolderTypeFactory::getInstance()->getDefaultFolderType(true);
        if ($default instanceof FolderType && isset($sources[(int) $default->getId()])) {
            return (int) $default->getId();
        }

        return (int) array_key_first($sources);
    }

    /**
     * The control from the values of the form.
     *
     * @param array<string, mixed> $values id, foldertypeid, folder, s3accountid, flickraccountid,
     *                                     flickrtitle and googlephotossharedpageurl of the event
     */
    public static function markup(array $values): string
    {
        $translator = Container::translator();
        $sources = self::sources();
        $current = self::currentSource($values['foldertypeid'] ?? null, $sources);
        $folder = self::text($values['folder'] ?? '');
        $saved = (int) self::text($values['id'] ?? 0) > 0;

        $texts = [];
        foreach (self::LINK_TEXT_KEYS as $name => $key) {
            $texts[$name] = $translator->t($key);
        }

        $html = '<div class="eg-source" data-eg-source data-eg-source-current="' . $current . '"'
            . ' data-eg-link-texts="' . self::escapeAll(json_encode($texts, JSON_UNESCAPED_UNICODE)) . '">';
        $html .= self::picker($sources, $current);

        foreach (array_keys($sources) as $id) {
            $html .= '<div class="eg-source__panel" data-eg-source-panel="' . $id . '"' . ($id === $current ? '' : ' hidden') . '>';
            switch ($id) {
                case FolderType::LOCAL:
                    $html .= self::folderInput($id, $folder, $current, $saved);
                    break;
                case FolderType::S3:
                    $html .= self::s3Input($folder, $current, $saved, (int) self::text($values['s3accountid'] ?? 0));
                    break;
                case FolderType::FLICKR:
                    $html .= self::flickrInput($folder, $current, $saved, $values['flickraccountid'] ?? null, self::text($values['flickrtitle'] ?? ''));
                    break;
                case FolderType::GOOGLE_PHOTOS:
                    $html .= self::folderInput($id, $folder, $current, $saved) . self::googlePhotosInput();
                    break;
            }
            $html .= '</div>';
        }

        // what the form posts; EventForm.js fills them from the fields of the chosen source
        $html .= '<input type="hidden" name="jform[folder]" id="jform_folder" value="' . self::escapeAll($folder) . '" data-eg-folder>';
        $html .= '<input type="hidden" name="jform[flickraccountid]" id="jform_flickraccountid" value="' . self::escapeAll(self::text($values['flickraccountid'] ?? '')) . '">';
        $html .= '<input type="hidden" name="jform[flickrtitle]" id="jform_flickrtitle" value="' . self::escapeAll(self::text($values['flickrtitle'] ?? '')) . '">';
        $html .= '<input type="hidden" name="jform[googlephotossharedpageurl]" id="jform_googlephotossharedpageurl" value="' . self::escapeAll(self::text($values['googlephotossharedpageurl'] ?? '')) . '">';
        if (!isset($sources[FolderType::S3])) {
            $html .= '<input type="hidden" name="jform[s3accountid]" id="jform_s3accountid" value="' . (int) self::text($values['s3accountid'] ?? 0) . '">';
        }

        return $html . '</div>';
    }

    /**
     * The segments: one radio button per source in a fieldset named "Source", and the sentence
     * about the chosen source below them.
     *
     * @param array<int, string> $sources
     */
    private static function picker(array $sources, int $current): string
    {
        $translator = Container::translator();
        $html = '<fieldset class="eg-form-segments" id="jform_foldertypeid" aria-describedby="jform_foldertypeid-desc" data-eg-source-picker>'
            . '<legend class="eg-form-segments__legend">' . self::escapeAll($translator->t('COM_EVENTGALLERY_EVENTS_SOURCE_LABEL')) . '</legend>'
            . '<div class="eg-form-segments__options">';
        foreach ($sources as $id => $key) {
            $radioId = 'jform_foldertypeid_' . $id;
            $html .= '<input type="radio" class="btn-check" name="jform[foldertypeid]" id="' . $radioId . '" value="' . $id . '"'
                . ($id === $current ? ' checked' : '') . ' data-eg-source-option>'
                . '<label class="btn eg-form-segments__option" for="' . $radioId . '">' . self::escapeAll($translator->t($key)) . '</label>';
        }
        $html .= '</div><p class="eg-form-hint" id="jform_foldertypeid-desc">';
        foreach (array_keys($sources) as $id) {
            $html .= '<span data-eg-source-hint="' . $id . '"' . ($id === $current ? '' : ' hidden') . '>' . self::escapeAll($translator->t(self::SOURCE_HINTS[$id])) . '</span>';
        }

        return $html . '</p></fieldset>';
    }

    /**
     * The folder input of a source in Joomla's markup of a field: the label with the required mark,
     * the input, the hint as <id>-desc. Required only while its source is the chosen one; the
     * script moves the mark along. A button ("Choose album") stands next to the input.
     */
    private static function folderInput(int $source, string $value, int $current, bool $saved, string $button = ''): string
    {
        $translator = Container::translator();
        $input = self::FOLDER_INPUTS[$source];
        $required = $source === $current;
        // The images of a saved S3 event are stored under its folder name in the bucket: the name
        // cannot change (EventModel::validate() refuses it as well).
        $locked = $source === FolderType::S3 && $current === FolderType::S3 && $saved;
        $hint = $locked ? 'COM_EVENTGALLERY_EVENT_S3_FOLDER_LOCKED_HINT' : $input['hint'];

        $field = '<input type="text" class="form-control eg-source__folder' . ($required ? ' required' : '') . '"'
            . ' id="' . $input['id'] . '" value="' . self::escapeAll($value) . '"'
            . ' aria-describedby="' . $input['id'] . '-desc"'
            . ' data-eg-folder-input="' . $source . '"'
            . ' data-validation-text="' . self::escapeAll($translator->t($input['required'])) . '"'
            . ' autocomplete="off" spellcheck="false"'
            . ($locked ? ' readonly data-eg-folder-locked' : '')
            . ($required ? ' required' : '') . '>';

        if ($button !== '') {
            $field = '<div class="input-group eg-source__with-button">' . $field . $button . '</div>';
        }

        return self::controlGroup($input['id'], $translator->t($input['label']), $field, self::escapeAll($translator->t($hint)), true, $required);
    }

    /**
     * One field in Joomla's markup (layouts/joomla/form/renderfield.php): a control group with the
     * label, the input and the hint, so the form helpers of the tests and the styles of the cards
     * treat it like any other field.
     */
    private static function controlGroup(string $id, string $label, string $input, string $hint = '', bool $canBeRequired = false, bool $required = false, string $attributes = ''): string
    {
        $star = $canBeRequired ? '<span class="star" aria-hidden="true"' . ($required ? '' : ' hidden') . ' data-eg-required-star>&#160;*</span>' : '';

        return '<div class="control-group"' . $attributes . '>'
            . '<div class="control-label"><label id="' . $id . '-lbl" for="' . $id . '"' . ($required ? ' class="required"' : '') . '>' . self::escapeAll($label) . $star . '</label></div>'
            . '<div class="controls">' . $input
            . ($hint !== '' ? '<div id="' . $id . '-desc"><small class="form-text">' . $hint . '</small></div>' : '')
            . '</div></div>';
    }

    private static function s3Input(string $folder, int $current, bool $saved, int $accountId): string
    {
        $translator = Container::translator();
        $factory = S3AccountFactory::getInstance();
        // an unpublished account is not offered for a new event, but an event which uses it keeps it;
        // the classes of the accounts stay unnamed, so the WordPress plugin holds none of them
        $accounts = array_filter($factory->getUsableAccounts(), static function (object $account) use ($accountId): bool {
            return $account->isPublished() || $account->getId() == $accountId;
        });

        if (count($accounts) === 0) {
            return self::noAccount('COM_EVENTGALLERY_EVENT_S3_NO_ACCOUNT', Route::createBackendRoute('s3accounts'),'COM_EVENTGALLERY_S3ACCOUNTS', 's3')
                . '<input type="hidden" name="jform[s3accountid]" id="jform_s3accountid" value="' . $accountId . '">';
        }

        // The select is the form field itself. While another source is chosen its value is stored
        // as well, which is harmless: only an S3 event reads it.
        $select = '<select class="form-select" id="jform_s3accountid" name="jform[s3accountid]" aria-describedby="jform_s3accountid-desc">';
        foreach ($accounts as $account) {
            $select .= '<option ' . ($accountId == $account->getId() ? 'selected ' : '') . 'value="' . (int) $account->getId() . '">' . self::escapeAll($account->getName()) . '</option>';
        }
        $select .= '</select>';

        $missing = '';
        if ($accountId > 0 && $factory->getAccountById($accountId) === null) {
            $missing = '<p class="eg-form-status eg-form-status--warning" data-eg-status="s3-account-missing"><span class="icon-exclamation-triangle" aria-hidden="true"></span><span>'
                . self::escapeAll($translator->t('COM_EVENTGALLERY_FIELD_FOLDERTYPE_S3_ACCOUNT_MISSING')) . '</span></p>';
        }

        return $missing . '<div class="eg-form-row">'
            . self::controlGroup('jform_s3accountid', $translator->t('COM_EVENTGALLERY_FIELD_FOLDERTYPE_S3_ACCOUNT'), $select, self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_S3_ACCOUNT_HINT')))
            . self::folderInput(FolderType::S3, $folder, $current, $saved)
            . '</div>';
    }

    /**
     * @param mixed $accountId the Flickr account of the event
     */
    private static function flickrInput(string $folder, int $current, bool $saved, $accountId, string $title): string
    {
        $translator = Container::translator();
        $accounts = FlickrAccountFactory::getInstance()->getUsableAccounts();

        if (count($accounts) === 0) {
            return self::noAccount('COM_EVENTGALLERY_EVENT_FLICKR_NO_ACCOUNT', Route::createBackendRoute('flickraccounts'),'COM_EVENTGALLERY_FLICKRACCOUNTS', 'flickr');
        }

        // the album dialog lists the albums of the account this select shows when it opens
        $select = '<select class="form-select" id="foldertype_2_account" name="foldertype_2_account" aria-describedby="foldertype_2_account-desc" data-eg-flickr-account>';
        foreach ($accounts as $account) {
            $select .= '<option ' . ($accountId == $account->getId() ? 'selected ' : '') . 'value="' . (int) $account->getId() . '">' . self::escapeAll($account->getName()) . '</option>';
        }
        $select .= '</select>';

        $chooseAlbum = '<button type="button" class="btn btn-outline-secondary eg-source__choose-album" aria-haspopup="dialog" aria-controls="eg-flickr-albums" data-eg-choose-album>'
            . '<span class="icon-images" aria-hidden="true"></span> ' . self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_FLICKR_CHOOSE_ALBUM')) . '</button>';

        $album = self::folderInput(FolderType::FLICKR, $folder, $current, $saved, $chooseAlbum);

        $titleInput = '<input type="text" class="form-control" id="foldertype-2-title" value="' . self::escapeAll($title) . '" readonly aria-describedby="foldertype-2-title-desc" data-eg-flickr-title>';

        return '<div class="eg-form-row">'
            . self::controlGroup('foldertype_2_account', $translator->t('COM_EVENTGALLERY_FIELD_FOLDERTYPE_FLICKR_ACCOUNT'), $select, self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_FLICKR_ACCOUNT_HINT')))
            . $album
            . '</div>'
            . self::controlGroup('foldertype-2-title', $translator->t('COM_EVENTGALLERY_FIELD_FOLDERTYPE_FLICKR_ALBUMNAME'), $titleInput, self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_FLICKR_ALBUMNAME_HINT')));
    }

    /**
     * The shared album links of Google Photos: an input and "Add link", and the list of the links
     * with a button per link to move it up or down and to remove it. EventForm.js draws the list from
     * jform[googlephotossharedpageurl] and writes it back after every change.
     */
    private static function googlePhotosInput(): string
    {
        $translator = Container::translator();
        $id = 'foldertype-5-googlephotossharedpageurl';

        $input = '<div class="input-group">'
            . '<input type="url" inputmode="url" class="form-control" id="' . $id . '" placeholder="' . self::escapeAll($translator->t('COM_EVENTGALLERY_GOOGLEPHOTOS_SHARED_LINK_PLACEHOLDER')) . '" aria-describedby="' . $id . '-desc" autocomplete="off" data-eg-link-input>'
            . '<button type="button" class="btn btn-outline-secondary" id="foldertype-5-addurl" data-eg-link-add><span class="icon-plus" aria-hidden="true"></span> '
            . self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_GOOGLE_LINK_ADD')) . '</button>'
            . '</div>';

        $list = '<div class="eg-source-links" data-eg-links>'
            . '<ol class="eg-source-links__list" id="foldertype-5-url-list" aria-label="' . self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_GOOGLE_LINKS_LABEL')) . '" data-eg-links-list></ol>'
            . '<p class="eg-source-links__empty" data-eg-links-empty>' . self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_GOOGLE_LINKS_EMPTY')) . '</p>'
            . '<p class="visually-hidden" aria-live="polite" data-eg-links-live></p>'
            . '</div>';

        return self::controlGroup($id, $translator->t('COM_EVENTGALLERY_EVENT_GOOGLE_LINKS_LABEL'), $input, self::escapeAll($translator->t('COM_EVENTGALLERY_EVENT_GOOGLE_LINKS_HINT')), false, false, ' data-eg-google-links')
            . $list;
    }

    /**
     * "No S3 account can be used yet: create one, or publish or complete one. Go to S3 Accounts." - the
     * way to the accounts of a source which needs one, also when accounts exist but none is complete
     * (or, for S3, published). The address of the list is escaped once.
     */
    private static function noAccount(string $textKey, string $url, string $listKey, string $kind): string
    {
        $translator = Container::translator();
        $link = '<a href="' . self::escapeAll(Container::urlBuilder()->url($url, false)) . '">' . self::escapeAll($translator->t($listKey)) . '</a>';

        return '<p class="eg-form-status eg-form-status--info" data-eg-no-account="' . $kind . '"><span class="icon-info-circle" aria-hidden="true"></span><span>'
            . self::escapeAll($translator->t($textKey)) . ' '
            . $translator->t('COM_EVENTGALLERY_EVENT_NO_ACCOUNT_LINK', $link)
            . '</span></p>';
    }

    /** A value of the form as a text: '' for one which is no text. */
    private static function text($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private static function escapeAll($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
