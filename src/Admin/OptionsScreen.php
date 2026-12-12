<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\Toolbar;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FlickrFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Field;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressSettings;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The options of Event Gallery as a screen of the dashboard (`view=options`, step 5-S14 of the
 * WordPress edition, N10 (a)): the options of the component (config.xml) through the form engine,
 * a tab per fieldset as on Joomla, saved into the one option of the site which holds them all
 * (Platform\WordPressSettings). Joomla keeps its own screen, com_config.
 * architecture/wordpress-backend.md, "The options".
 *
 * - **Who may**: who may change the options of the component (`core.options` or `core.admin`, as
 *   com_config asks them): the screen and its tasks; who may only manage gets the overview with the
 *   note `nooptions`.
 * - **What is left out** (LEFT_OUT): the permissions, and the options which only Joomla reads.
 * - **A save** takes the fields of the form only, each through its filter, its rules and the checks
 *   of refusals(), and merges them into what is stored: an option the form does not name (written
 *   by `wp option update`, or left out here) stays as it is. A field of the form which the request
 *   did not post (a list of several values with nothing chosen) is taken out of the stored options,
 *   so it has its default again, as com_config stores no value for it. A refused save stores
 *   nothing and answers with the form and the sentences.
 * - The command `wp eventgallery option` reads and sets the same options with the same form
 *   (Cli\OptionCommand).
 */
final class OptionsScreen
{
    /** The view of the screen: its address, its nonce, its tasks (`options.save`). */
    public const SCREEN = 'options';

    /** The form below app/forms/admin: the options of the component. */
    public const XML = 'config';

    /** The internal address of the options, as the toolbars and the overview name it. */
    public const INTERNAL = 'index.php?option=com_config&view=component&component=com_eventgallery';

    /**
     * The fields of config.xml the plugin does not carry, by name, with the reason. A field which
     * a later step makes the plugin obey leaves this list.
     */
    public const LEFT_OUT = [
        // the fieldset of the permissions: the capabilities of the roles of WordPress take their place (Setup\Capabilities)
        'asset_id' => 'the asset of the permissions of Joomla',
        'rules' => 'the permissions of Joomla',
        'admin_usergroup' => 'only the identity of Joomla reads it (Platform\Joomla\JoomlaIdentity)',
        'use_caching' => 'only the events model of Joomla reads it (Model\EventsModel)',
        'default_folder_type_id' => 'the plugin has one kind of storage, the folders below the upload folder',
        'use_legacy_image_rendering' => 'only the paths of Joomla read it (Platform\Joomla\JoomlaPaths)',
        'eg_extended' => 'the edition of the package of Joomla, which only the section Content Plugin asks (Field\EditionField)',
        // the section "Content Plugin" of the tab Sharing: the defaults of the editor buttons of Joomla
        'eg_section_contentplugin' => self::EDITOR_TAGS,
        'spacer_content_plugin_events' => self::EDITOR_TAGS,
        'event_content_plugin_attr' => self::EDITOR_TAGS,
        'event_content_plugin_image_mode' => self::EDITOR_TAGS,
        'event_content_plugin_link_mode' => self::EDITOR_TAGS,
        'event_content_plugin_max_images' => self::EDITOR_TAGS,
        'event_content_plugin_offset' => self::EDITOR_TAGS,
        'event_content_plugin_image_width' => self::EDITOR_TAGS,
        'event_content_plugin_image_ratio' => self::EDITOR_TAGS,
        'event_content_plugin_use_slider' => self::EDITOR_TAGS,
        'event_content_plugin_slider_rows' => self::EDITOR_TAGS,
        'event_content_plugin_slider_autoplay' => self::EDITOR_TAGS,
        'event_content_plugin_use_cart' => self::EDITOR_TAGS,
        'spacer_content_plugin_image' => self::EDITOR_TAGS,
        'image_content_plugin_attr' => self::EDITOR_TAGS,
        'image_content_plugin_image_mode' => self::EDITOR_TAGS,
        'image_content_plugin_image_width' => self::EDITOR_TAGS,
        'image_content_plugin_image_crop' => self::EDITOR_TAGS,
        'image_content_plugin_cssclass' => self::EDITOR_TAGS,
        'image_content_plugin_use_cart' => self::EDITOR_TAGS,
    ];

    private const EDITOR_TAGS = 'only the dialog of the editor buttons of Joomla reads it (View\Contenttag\HtmlView)';

    /**
     * The field only the plugin has, at the end of the tab General: config.xml is shared with
     * Joomla, which deletes the data of the component with its package. uninstall.php reads
     * `delete_data_on_uninstall` (architecture/wordpress-plugin.md, "Uninstall and the readme").
     */
    public const ONLY_WORDPRESS = <<<'XML'
        <field name="delete_data_on_uninstall" type="radio" class="btn-group" default="0"
               layout="joomla.form.field.radio.switcher"
               label="COM_EVENTGALLERY_OPTIONS_WORDPRESS_DELETE_DATA_ON_UNINSTALL_LABEL"
               description="COM_EVENTGALLERY_OPTIONS_WORDPRESS_DELETE_DATA_ON_UNINSTALL_DESCRIPTION">
            <option value="0">JNO</option>
            <option value="1">JYES</option>
        </field>
        XML;

    /** The types which offer options and refuse a value which is none (the rule `options`). */
    private const CHOICES = ['list', 'radio', 'integer', 'componentlayout'];

    /**
     * The level of the heading of a section (a note): below the title of the screen (h1) and above
     * no other heading, so the outline of the page has no gap. Joomla's com_config prints h4 below
     * the headings of its own page.
     */
    private const SECTION_HEADING = 'h2';

    /** The types which store nothing: a heading, a line, the pictures of the layouts. */
    private const WITHOUT_VALUE = ['note', 'spacer', 'layoutpreview'];

    /** The options which hold the id of a page: a published page, or none. */
    private const PAGES = ['tac_article_link', 'pp_article_link', 'impress_article_link'];

    /**
     * What the options which refusals() checks take: in the words of the command (`takes`), as the
     * key of the sentence of the screen (`key`), and the pattern of each one which is a text.
     *
     * @var array<string, array{takes: string, key: string, pattern?: string}>
     */
    public const CHECKED = [
        'currency_code' => ['takes' => 'three capital letters, the code of ISO 4217 (EUR, USD, CHF)', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_CURRENCY_CODE', 'pattern' => '/^[A-Z]{3}$/'],
        'currency_symbol' => ['takes' => '1 to 10 characters without < and >', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_CURRENCY_SYMBOL', 'pattern' => '/^[^<>\p{Cc}]{1,10}$/u'],
        'mail_logo' => [
            'takes' => 'the id of an image of the media library, an address with https:// or a path below the upload folder, or an empty text',
            'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_MAIL_LOGO',
            'pattern' => '/^(?:|\d+|https?:\/\/[^\s<>"\']+|(?!.*\.\.)(?![\\\\\/])[^<>"\'\\\\:?#]{1,250})$/',
        ],
        // an empty value is the default of the field (Form::filter(), as on Joomla), not "no colour"
        'mail_accentcolor' => ['takes' => 'a colour as #rgb or #rrggbb, or an empty text, which sets the default', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_MAIL_ACCENTCOLOR', 'pattern' => '/^(?:|#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}))$/'],
        'tac_article_link' => ['takes' => 'the id of a published page, or an empty text', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_PAGE'],
        'pp_article_link' => ['takes' => 'the id of a published page, or an empty text', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_PAGE'],
        'impress_article_link' => ['takes' => 'the id of a published page, or an empty text', 'key' => 'COM_EVENTGALLERY_OPTIONS_TAKES_PAGE'],
    ];

    /** Whether the user of the request may change the options: core.options or core.admin, as com_config asks. */
    public static function may(): bool
    {
        return Screens::may('core.options') || Screens::may('core.admin');
    }

    /**
     * The form of the options: the engine over config.xml with the form control `jform`, without
     * the fields LEFT_OUT, with the field ONLY_WORDPRESS. Every field which offers options and
     * names no rule gets the rule `options`, so a word which is no option is refused - not a list of user groups, whose
     * default "1" is no role of WordPress. The heading of a section is an h2 (SECTION_HEADING).
     */
    public static function form(): Form
    {
        $form = WatermarkScreens::engineForm(self::XML);
        foreach (array_keys(self::LEFT_OUT) as $name) {
            $form->removeField($name);
        }
        $form->setField(new \SimpleXMLElement(self::ONLY_WORDPRESS), null, true, 'general');
        foreach ($form->getFieldset() as $field) {
            $type = strtolower((string) $field->getAttribute('type'));
            if (\in_array($type, self::CHOICES, true) && (string) $field->getAttribute('validate') === '') {
                $form->setFieldAttribute((string) $field->fieldname, 'validate', 'options');
            }
            if ($type === 'note' && (string) $field->getAttribute('heading') === '') {
                $form->setFieldAttribute((string) $field->fieldname, 'heading', self::SECTION_HEADING);
            }
        }

        return $form;
    }

    /**
     * The fields of the form which store a value, by name, in the order of the XML: no heading,
     * no line, no picture and no field with the filter `unset`.
     *
     * @return array<string, Field>
     */
    public static function fields(Form $form): array
    {
        $fields = [];
        foreach ($form->getFieldset() as $field) {
            $type = strtolower((string) $field->getAttribute('type'));
            if (\in_array($type, self::WITHOUT_VALUE, true) || strtolower((string) $field->getAttribute('filter')) === 'unset') {
                continue;
            }
            $fields[(string) $field->fieldname] = $field;
        }

        return $fields;
    }

    /**
     * The value of each option of the screen on a site which never set it: the default of the XML.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        $form = self::form();
        $defaults = [];
        foreach (array_keys(self::fields($form)) as $name) {
            $defaults[$name] = (string) $form->getFieldAttribute($name, 'default', '');
        }

        return $defaults;
    }

    /**
     * What the view of the screen hands the template: the form, bound with the stored options or
     * with the posted fields of a refused save, the tabs - a fieldset with a field - by name with
     * the key of their label, and the toolbar: Save, Save & Close, Close and the help.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     */
    public static function prepare(BackendView $view, ?array $posted = null): void
    {
        $form = self::form();
        $form->bind($posted ?? self::stored());
        // the help names only the sources the plugin has: S3 in the paid plugin, Flickr and Google Photos in none yet
        if (!$view->offers('s3accounts')) {
            $form->setFieldAttribute('image_url_bust', 'description', 'COM_EVENTGALLERY_OPTIONS_COMMON_THUMBNAIL_URL_BUST_DESC_LOCAL');
        }
        if (!class_exists(FlickrFolder::class)) {
            $form->setFieldAttribute('eg_section_image', 'description', 'COM_EVENTGALLERY_EVENTS_OPTIONS_IMAGE_DESC_WITHOUT_FLICKR');
            $form->setFieldAttribute('use_checkout_file_name', 'description', 'COM_EVENTGALLERY_OPTIONS_COMMON_CHECKOUT_USE_FILE_NAME_DESC_WITHOUT_FLICKR');
        }

        $tabs = [];
        foreach ($form->getFieldsets() as $name => $fieldset) {
            if ($form->getFieldset((string) $name) !== []) {
                $tabs[(string) $name] = (string) $fieldset->label;
            }
        }

        $view->form = $form;
        $view->tabs = $tabs;
        $view->setToolbar((new Toolbar('COM_EVENTGALLERY_MENU_OPTIONS', [], 'cog'))
            ->add('apply', self::SCREEN . '.apply')
            ->add('save', self::SCREEN . '.save')
            ->add('cancel', self::SCREEN . '.cancel', ['label' => 'JTOOLBAR_CLOSE'])
            ->add('help', '', ['url' => Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/configuration-option']));
    }

    /**
     * Runs a task of the screen; the caller has checked the method, the nonce and who may. Every
     * task but a refused save ends the request.
     *
     * @param string $action the task without its controller: apply, save or cancel
     */
    public static function run(string $action): void
    {
        switch ($action) {
            case 'apply':
            case 'save':
                self::save($action);

                return;
            case 'cancel':
                Screens::redirect(Notes::address('', ''));
            default:
                Screens::refuse();
        }
    }

    /**
     * What a save refuses, by the name of the option, with the sentence of the screen, which names
     * the field: a list or a number in a field of one value; a field of options without one of its
     * options ("Select a value for ..."); a value the rule of its field refuses, a page which is no
     * published page, and a text CHECKED names which does not match its pattern ("Check ...: what
     * it takes").
     *
     * @param array<string, mixed> $data the filtered fields, by name
     *
     * @return array<string, string>
     */
    public static function refusals(array $data): array
    {
        $fields = self::fields(self::form());
        $translator = Container::translator();
        $refused = [];
        foreach ($data as $name => $value) {
            $name = (string) $name;
            $takes = isset($fields[$name]) ? self::refuses($fields[$name], $name, $value) : null;
            if ($takes === null) {
                continue;
            }
            $title = (string) $fields[$name]->title;
            $refused[$name] = $takes === ''
                ? $translator->t('COM_EVENTGALLERY_OPTIONS_REFUSED_SELECT', $title)
                : $translator->t('COM_EVENTGALLERY_OPTIONS_REFUSED', $title, $takes);
        }

        return $refused;
    }

    /**
     * What a field takes, in the words of the screen, when it refuses the value; an empty text
     * for a field of options, null when it takes the value.
     *
     * @param mixed $value the filtered value
     */
    private static function refuses(Field $field, string $name, $value): ?string
    {
        $translator = Container::translator();
        $choices = \in_array(strtolower((string) $field->getAttribute('type')), self::CHOICES, true);
        // a field of one value takes no list: a posted jform[name][] would be stored as a list,
        // which the getters of the options do not read
        if (!$field->multiple && $value !== null && !is_scalar($value)) {
            return $choices ? '' : $translator->t('COM_EVENTGALLERY_OPTIONS_TAKES_ONE_VALUE');
        }
        // a field of options always holds one: no option of the options is empty
        if ($choices) {
            return $value === '' || $value === null || $value === [] || $field->validate($value, '') !== true ? '' : null;
        }
        if ($field->validate($value, '') !== true) {
            $min = $field->getAttribute('min');
            $max = $field->getAttribute('max');

            return $min !== null && $max !== null
                ? $translator->t('COM_EVENTGALLERY_OPTIONS_TAKES_NUMBER', (string) $min, (string) $max)
                : $translator->t('COM_EVENTGALLERY_OPTIONS_TAKES_ONE_VALUE');
        }
        if (\in_array($name, self::PAGES, true)) {
            return self::isAPage($value) ? null : $translator->t(self::CHECKED[$name]['key']);
        }
        if (isset(self::CHECKED[$name]['pattern'])) {
            return preg_match(self::CHECKED[$name]['pattern'], (string) $value) === 1 ? null : $translator->t(self::CHECKED[$name]['key']);
        }

        return null;
    }

    /** @param mixed $value an empty text, or the id of a published page */
    private static function isAPage($value): bool
    {
        if ($value === '' || $value === null) {
            return true;
        }
        if (!is_scalar($value) || !ctype_digit((string) $value)) {
            return false;
        }
        $page = get_post((int) $value);

        return $page instanceof \WP_Post && $page->post_type === 'page' && $page->post_status === 'publish';
    }

    /**
     * The options the site stored, merged with the values of a save: a value of null (a field
     * with the filter `unset`) is no value, a field of the form which the save does not name is
     * taken out, every other option stays.
     *
     * @param array<string, mixed> $stored   what the site stored, by name
     * @param array<string, mixed> $filtered the fields of the save, through their filters
     * @param string[]             $names    the options of the form
     *
     * @return array<string, mixed>
     */
    public static function merged(array $stored, array $filtered, array $names): array
    {
        $filtered = array_filter($filtered, static fn ($value): bool => $value !== null);
        foreach ($names as $name) {
            if (!\array_key_exists($name, $filtered)) {
                unset($stored[$name]);
            }
        }

        return array_replace($stored, $filtered);
    }

    /** @return array<string, mixed> what the site stored, by name */
    public static function stored(): array
    {
        return Container::settings()->all()->toArray();
    }

    /**
     * A save: the posted fields of the form through their filters and refusals() - the rules of
     * the fields and the checks of the screen -, merged into the stored options
     * (WordPressSettings::store()). Apply leads back to the screen, Save to the overview, each
     * with the note `saved` - or `denyfiles` when a file
     * which keeps the web server out of the folder of the thumbnails could not be written or
     * removed, or is not the one Event Gallery writes. A refused save answers the POST itself.
     */
    private static function save(string $action): void
    {
        $form = self::form();
        $posted = FormTasks::posted();
        $fields = self::fields($form);
        $names = array_keys($fields);
        $data = array_intersect_key($form->filter($posted), array_flip($names));

        // refusals() runs the rule of each field, as Form::validate() does, and names the field
        $errors = array_values(self::refusals($data));
        if ($errors !== []) {
            // a list posted to a field of one value is not shown again: the field prints one text
            foreach ($fields as $name => $field) {
                if (!$field->multiple && isset($posted[$name]) && !is_scalar($posted[$name])) {
                    unset($posted[$name]);
                }
            }
            $view = Screens::prepare(self::SCREEN, $posted);
            $view->errors = array_values(array_map('strval', $errors));
            Screens::show($view);

            return;
        }

        $denyFiles = WordPressSettings::store(self::merged(self::stored(), $data, $names));
        $note = $denyFiles[Security::FAILED] !== [] || $denyFiles[Security::FOREIGN] !== [] ? 'denyfiles' : 'saved';

        Screens::redirect(Notes::address($action === 'save' ? '' : self::SCREEN, $note));
    }

    /** The entry of the menu: the address of the screen below the admin page. */
    public static function address(): string
    {
        return 'admin.php?page=' . Plugin::MENU_SLUG . '&view=' . self::SCREEN;
    }
}
