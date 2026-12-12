<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Form\LanguageSwitcherMarkup;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TranslatorInterface;
use Svenbluege\Eventgallery\WordPress\Admin\AdminRequest;
use Svenbluege\Eventgallery\WordPress\Rest\AdminRoutes;

defined('ABSPATH') || exit;

/**
 * The translator of the WordPress platform: the language keys of the application
 * (COM_EVENTGALLERY_*), answered from the language files of the Joomla component.
 *
 * The build turns every language file into a PHP file which returns its texts by their keys
 * (app/language/site/en-GB.php; build/robotasks/WordPress/PluginPackage.php). This class
 * reads the file of the language of the site on the first key it is asked for, and the
 * English one for a key that language does not have - as Joomla loads en-GB below every
 * language. A text is formatted and a plural chosen as Joomla's Text does it, so the same
 * language file gives the same sentence on both platforms.
 *
 * On the admin page of Event Gallery the file of the backend (app/language/admin, the whole
 * language file of the backend of the component) answers first, then the one of the site - as
 * Joomla reads the file of its administrator for a screen of the backend. So it does on the routes
 * of the tools of the backend in the REST API (Rest\AdminRoutes), whose sentences are keys of the
 * backend, and while withTheBackend() runs something which speaks in them wherever it is asked -
 * the rows of the system check, also in `wp eventgallery status`. Elsewhere the backend
 * file is never read - also not on another page of the dashboard, where a page builder or
 * admin-ajax.php renders a shortcode: that is a page of the site, and a key both files have with
 * different texts (COM_EVENTGALLERY_EVENTS_EMPTY) keeps the text of the site there. The file is
 * also the size of the site file five times over.
 *
 * This is the first of two steps (decisions/platform-ports.md):
 * the texts do not go through gettext yet, so translate.wordpress.org does not see them.
 */
final class WordPressTranslator implements TranslatorInterface
{
    /** The language which has every key, and the one of a site whose language has no file. */
    public const FALLBACK = 'en-GB';

    private string $folder;

    /** The folder of the language files of the backend; '' for none. */
    private string $backend;

    /** @var array<string, array<string, string>> the texts of a language file, once read, by its path */
    private array $read = [];

    /** @var array<string, string> the language file which answers for a language of a request */
    private array $files = [];

    /** The language inLanguage() runs something in, null outside of it. */
    private ?string $switchedTo = null;

    /** How many calls of withTheBackend() run: the file of the backend answers first meanwhile. */
    private int $withTheBackend = 0;

    /**
     * @param string $folder  the folder with one file per language, <tag>.php
     * @param string $backend the folder of the files of the backend, read on a page of the dashboard
     */
    public function __construct(string $folder, string $backend = '')
    {
        $this->folder = rtrim($folder, '/\\');
        $this->backend = rtrim($backend, '/\\');
    }

    public function t(string $key, mixed ...$args): string
    {
        $text = $this->find($key) ?? $key;

        return $args === [] ? $text : self::format($text, $args);
    }

    /**
     * As Text::plural(): the key with the suffix of the count (KEY_1, KEY_MORE ...) if the
     * language has it, else the key itself; the count is the first argument of the format.
     */
    public function plural(string $key, int $count, mixed ...$args): string
    {
        $text = null;
        foreach (self::suffixes($count) as $suffix) {
            $text = $this->find($key . '_' . $suffix);
            if ($text !== null) {
                break;
            }
        }

        return self::format($text ?? $this->find($key) ?? $key, [$count, ...$args]);
    }

    public function has(string $key): bool
    {
        return $this->find($key) !== null;
    }

    /**
     * The language of the current request as Joomla writes it: de-DE for the locale de_DE
     * and for de_DE_formal.
     */
    public function tag(): string
    {
        return $this->switchedTo ?? self::asTag(determine_locale());
    }

    /**
     * The texts of the plugin come in the language of the tag (its file, else one of the same
     * language of another country, else English), and WordPress itself is switched to the
     * locale of the tag (switch_to_locale()) when the site has its language installed - its own
     * texts, those of the text domain of the plugin and the number format of a price. Both are
     * put back afterwards, also when the callback throws.
     */
    public function inLanguage(?string $tag, callable $callback): mixed
    {
        if ($tag === null || !preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $tag) || $tag === $this->tag()) {
            return $callback();
        }

        $before = $this->switchedTo;
        $switched = switch_to_locale(str_replace('-', '_', $tag));
        $this->switchedTo = $tag;

        try {
            return $callback();
        } finally {
            $this->switchedTo = $before;
            if ($switched) {
                restore_previous_locale();
            }
        }
    }

    /**
     * Runs something whose words are keys of the backend - the rows of the system check - with
     * the language file of the backend answering first, as on the admin page, and afterwards as
     * before, also when the callback throws.
     */
    public function withTheBackend(callable $callback): mixed
    {
        $this->withTheBackend++;
        try {
            return $callback();
        } finally {
            $this->withTheBackend--;
        }
    }

    /**
     * The language of the site (Settings - General - Site Language), whatever language a
     * user chose for the own backend.
     */
    public function defaultTag(): string
    {
        return self::asTag(get_locale());
    }

    /**
     * The language of the site and the languages installed on it (Settings - General - Site
     * Language offers them), as tags: a site with language packs gets a text per language in a
     * localizable field, a site with one language a plain field.
     */
    public function languages(): array
    {
        $tags = array_map(static fn ($locale): string => self::asTag((string) $locale), get_available_languages());
        $default = $this->defaultTag();

        return LanguageSwitcherMarkup::order(array_merge([$default], $tags), $default);
    }

    /**
     * The translations of the text domain the plugin brings: languages/svenbluege-event-gallery-<locale>.l10n.php,
     * which the build writes from the .po file beside it. WordPress itself finds them by the
     * header "Domain Path" of the main file, when it first translates a text of the domain; a
     * language pack of translate.wordpress.org stays first. For a locale the plugin has no file of,
     * WordPress asks the folder of the plugin all the same: a locale of a language which the plugin
     * has for another locale (de_DE_formal, de_AT) reads that file here, as t() reads de-DE for them.
     * The JSON file of an editor script is found the same way (wp_set_script_translations() names the folder).
     *
     * @param string $folder the folder languages/ of the plugin
     */
    public static function bringTranslations(string $folder): void
    {
        add_filter('load_textdomain_mofile', static function ($file, $domain) use ($folder) {
            $locale = $domain === 'svenbluege-event-gallery' && preg_match('/^svenbluege-event-gallery-(\w+)\.mo$/', basename((string) $file), $match) && \dirname((string) $file) === $folder ? self::translatedLocale($folder, $match[1]) : null;

            return $locale !== null ? $folder . '/svenbluege-event-gallery-' . $locale . '.mo' : $file;
        }, 10, 2);

        // the same for the JSON file of an editor script (wp_set_script_translations() with the folder)
        add_filter('load_script_translation_file', static function ($file, $handle, $domain) use ($folder) {
            if ($domain !== 'svenbluege-event-gallery' || !\is_string($file) || \dirname($file) !== $folder || is_file($file)
                || !preg_match('/^svenbluege-event-gallery-(\w+?)(-.+\.json)$/', basename($file), $match)) {
                return $file;
            }
            $locale = self::translatedLocale($folder, $match[1]);
            $same = $locale !== null ? $folder . '/svenbluege-event-gallery-' . $locale . $match[2] : '';

            return is_file($same) ? $same : $file;
        }, 10, 3);
    }

    /**
     * The locale whose file of translations answers for a locale: its own, else one of its
     * language; null for none. Once per locale: WordPress asks on every text of a domain it has
     * no translation for.
     */
    private static function translatedLocale(string $folder, string $locale): ?string
    {
        // '' for none, so that a locale without a file is looked up once as well
        static $found = [];

        $found[$folder . '|' . $locale] ??= (static function () use ($folder, $locale): string {
            if (!preg_match('/^([a-z]{2,3})(_\w+)?$/', $locale, $match)) {
                return '';
            }
            if (is_file($folder . '/svenbluege-event-gallery-' . $locale . '.l10n.php')) {
                return $locale;
            }
            foreach ((array) glob($folder . '/svenbluege-event-gallery-' . $match[1] . '_*.l10n.php') as $file) {
                return substr(basename((string) $file, '.l10n.php'), \strlen('svenbluege-event-gallery-'));
            }

            return '';
        })();

        return $found[$folder . '|' . $locale] === '' ? null : $found[$folder . '|' . $locale];
    }

    private static function asTag(string $locale): string
    {
        $parts = explode('_', $locale);

        return isset($parts[1]) ? $parts[0] . '-' . $parts[1] : $parts[0];
    }

    private function find(string $key): ?string
    {
        $key = strtoupper($key);
        if ($key === '') {
            return null;
        }
        if (isset(self::OF_THE_PLATFORM[$key])) {
            return $this->ofThePlatform($key);
        }

        $folders = $this->backend !== '' && ($this->withTheBackend > 0 || AdminRequest::onTheAdminPage() || AdminRoutes::isAsked()) ? [$this->backend, $this->folder] : [$this->folder];
        foreach ([$this->language(), self::FALLBACK] as $tag) {
            foreach ($folders as $folder) {
                $text = $this->strings($folder, $tag)[$key] ?? null;
                if ($text !== null) {
                    return $text;
                }
            }
        }

        return null;
    }

    /**
     * The keys of Joomla's own language files which the templates of the component print -
     * the four words of the paging (event/inc/paging_bottom, event/inc/paging_top) - and what
     * answers each of them on WordPress. No language file of the component has them: on
     * Joomla they are texts of the platform, and so they are here.
     *
     * "Previous" and "Next" are words the component has itself, for the page of an image, in
     * every language it is translated to: those keys answer. "All" and the counter "Page 2 of
     * 5" are in no language file of the component, so they are texts of the text domain of the
     * plugin, as the notes of a shortcode are; their German is in languages/svenbluege-event-gallery-de_DE.po
     * (bringTranslations()).
     *
     * The two separators of a price (Common\Money) are the number format of the locale of the
     * request, as number_format_i18n() writes a number: '.' and ',' where WordPress knows none.
     *
     * The screens of the backend print more words of Joomla (the watermark list and form): the
     * headings of a list, the words of the toolbar, the controls of a form, the sentences of
     * the notes after a task, and the search tools, the sort select and the pager of a list. They are texts of the text domain too, in the English of Joomla's
     * en-GB and with German in the .po file (architecture/wordpress-backend.md, "Texts").
     *
     * Some texts of the component name what only Joomla has - the folder images/eventgallery,
     * menu items and modules, user groups, the language overrides. Their key answers with the key of the words of
     * WordPress (<key>_WORDPRESS), which the language files of the component hold.
     */
    private const OF_THE_PLATFORM = [
        'JPREV' => 'COM_EVENTGALLERY_SINGLEIMAGE_NAV_PREV',
        'JNEXT' => 'COM_EVENTGALLERY_SINGLEIMAGE_NAV_NEXT',
        'COM_EVENTGALLERY_EVENT_FOLDER_LOCAL_HINT' => 'COM_EVENTGALLERY_EVENT_FOLDER_LOCAL_HINT_WORDPRESS',
        'COM_EVENTGALLERY_EVENT_CATEGORY_HINT' => 'COM_EVENTGALLERY_EVENT_CATEGORY_HINT_WORDPRESS',
        'COM_EVENTGALLERY_EVENT_TAGS_HINT' => 'COM_EVENTGALLERY_EVENT_TAGS_HINT_WORDPRESS',
        'COM_EVENTGALLERY_EVENTS_USERGROUPS' => 'COM_EVENTGALLERY_EVENTS_USERGROUPS_WORDPRESS',
        'COM_EVENTGALLERY_EVENTS_USERGROUPS_DESCRIPTION' => 'COM_EVENTGALLERY_EVENTS_USERGROUPS_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_DOWNLOAD_ORIGINAL_USERGROUP_DESCRIPTION' => 'COM_EVENTGALLERY_OPTIONS_COMMON_DOWNLOAD_ORIGINAL_USERGROUP_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_DOWNLOAD_ORIGINAL_USERGROUP_OVERRIDE_DESCRIPTION' => 'COM_EVENTGALLERY_OPTIONS_COMMON_DOWNLOAD_ORIGINAL_USERGROUP_OVERRIDE_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_USE_PRECALCULATED_THUMBNAILS_FOR_LOCAL_IMAGES_DESCRIPTION' => 'COM_EVENTGALLERY_OPTIONS_COMMON_USE_PRECALCULATED_THUMBNAILS_FOR_LOCAL_IMAGES_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_SHOW_CATEGORY_SUBCATEGORIES_HEADLINE_DESC' => 'COM_EVENTGALLERY_OPTIONS_SHOW_CATEGORY_SUBCATEGORIES_HEADLINE_DESC_WORDPRESS',
        'COM_EVENTGALLERY_BATCH_USERGROUP_LABEL' => 'COM_EVENTGALLERY_BATCH_USERGROUP_LABEL_WORDPRESS',
        'COM_EVENTGALLERY_BATCH_USERGROUP_KEEP' => 'COM_EVENTGALLERY_BATCH_USERGROUP_KEEP_WORDPRESS',
        'COM_EVENTGALLERY_BATCH_USERGROUP_SELECT' => 'COM_EVENTGALLERY_BATCH_USERGROUP_SELECT_WORDPRESS',
        'COM_EVENTGALLERY_PROMOTION_RULE_USERGROUP' => 'COM_EVENTGALLERY_PROMOTION_RULE_USERGROUP_WORDPRESS',
        'COM_EVENTGALLERY_PROMOTION_CONDITION_USERGROUP' => 'COM_EVENTGALLERY_PROMOTION_CONDITION_USERGROUP_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_DEFAULTUSERGROUP_LABEL' => 'COM_EVENTGALLERY_OPTIONS_COMMON_DEFAULTUSERGROUP_LABEL_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_DEFAULTUSERGROUP_DESCRIPTION' => 'COM_EVENTGALLERY_OPTIONS_COMMON_DEFAULTUSERGROUP_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_SHOWUSERGROUPSPECIFICEVENTSINLIST_LABEL' => 'COM_EVENTGALLERY_OPTIONS_COMMON_SHOWUSERGROUPSPECIFICEVENTSINLIST_LABEL_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_COMMON_SHOWUSERGROUPSPECIFICEVENTSINLIST_DESCRIPTION' => 'COM_EVENTGALLERY_OPTIONS_COMMON_SHOWUSERGROUPSPECIFICEVENTSINLIST_DESCRIPTION_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_HIDE_MAINIMAGE_FOR_USERGROUP_PROTECTED_EVENT_LABEL' => 'COM_EVENTGALLERY_OPTIONS_HIDE_MAINIMAGE_FOR_USERGROUP_PROTECTED_EVENT_LABEL_WORDPRESS',
        'COM_EVENTGALLERY_OPTIONS_HIDE_MAINIMAGE_FOR_USERGROUP_PROTECTED_EVENT_DESC' => 'COM_EVENTGALLERY_OPTIONS_HIDE_MAINIMAGE_FOR_USERGROUP_PROTECTED_EVENT_DESC_WORDPRESS',
        'COM_EVENTGALLERY_TRANSFER_NOTE_OTHER_PLATFORM' => 'COM_EVENTGALLERY_TRANSFER_NOTE_OTHER_PLATFORM_WORDPRESS',
        'COM_EVENTGALLERY_TRANSFER_NOTE_GROUPS_OF_OTHER_PLATFORM' => 'COM_EVENTGALLERY_TRANSFER_NOTE_GROUPS_OF_OTHER_PLATFORM_WORDPRESS',
        'JALL' => '',
        'JLIB_HTML_PAGE_CURRENT_OF_TOTAL' => '',
        'DECIMALS_SEPARATOR' => '',
        'THOUSANDS_SEPARATOR' => '',
        'JPUBLISHED' => '',
        'JUNPUBLISHED' => '',
        'JDEFAULT' => '',
        'JGRID_HEADING_ORDERING' => '',
        'JGRID_HEADING_ID' => '',
        'JGLOBAL_FIELD_ID_LABEL' => '',
        'JGLOBAL_CHECK_ALL' => '',
        'JSELECT' => '',
        'JBROWSERTARGET_NEW' => '',
        'INFO' => '',
        'JNO' => '',
        'JYES' => '',
        'JTOOLBAR' => '',
        'JTOOLBAR_NEW' => '',
        'JTOOLBAR_EDIT' => '',
        'JTOOLBAR_PUBLISH' => '',
        'JTOOLBAR_UNPUBLISH' => '',
        'JTOOLBAR_DELETE' => '',
        'JTOOLBAR_CHANGE_STATUS' => '',
        'JTOOLBAR_APPLY' => '',
        'JAPPLY' => '',
        'JTOOLBAR_SAVE' => '',
        'JTOOLBAR_SAVE_AS_COPY' => '',
        'JTOOLBAR_CANCEL' => '',
        'JCANCEL' => '',
        'JTOOLBAR_CLOSE' => '',
        'JTOOLBAR_HELP' => '',
        'JLIB_FORM_BUTTON_SELECT' => '',
        'JLIB_FORM_BUTTON_CLEAR' => '',
        'JLIB_FORM_MEDIA_PREVIEW_EMPTY' => '',
        'JLIB_FORM_MEDIA_PREVIEW_ALT' => '',
        'JSHOWPASSWORD' => '',
        'JHIDEPASSWORD' => '',
        'JGLOBAL_USE_GLOBAL' => '',
        'JGLOBAL_FIELD_ID_DESC' => '',
        'JFIELD_META_KEYWORDS_LABEL' => '',
        'JFIELD_META_KEYWORDS_DESC' => '',
        'JFIELD_META_DESCRIPTION_LABEL' => '',
        'JFIELD_META_DESCRIPTION_DESC' => '',
        'JLIB_APPLICATION_SAVE_SUCCESS' => '',
        'JLIB_APPLICATION_SUCCESS_ITEM_REORDERED' => '',
        'JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST' => '',
        'JINVALID_TOKEN_NOTICE' => '',
        'JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED' => '',
        'JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED' => '',
        'JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED' => '',
        'JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED' => '',
        'JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED' => '',
        'JSEARCH_FILTER' => '',
        'JSEARCH_FILTER_SUBMIT' => '',
        'JSEARCH_FILTER_CLEAR' => '',
        'JSEARCH_TOOLS' => '',
        'JFILTER_OPTIONS' => '',
        'JGLOBAL_SORT_BY' => '',
        'JOPTION_SELECT_PUBLISHED' => '',
        'JOPTION_SELECT_CATEGORY' => '',
        'JOPTION_SELECT_TAG' => '',
        'JSTATUS' => '',
        'JCATEGORY' => '',
        'JFIELD_CATEGORY_DESC' => '',
        'JNONE' => '',
        'JTAG' => '',
        'JDATE' => '',
        'JGRID_HEADING_ORDERING_ASC' => '',
        'JGRID_HEADING_ORDERING_DESC' => '',
        'JDATE_ASC' => '',
        'JDATE_DESC' => '',
        'JCATEGORY_ASC' => '',
        'JCATEGORY_DESC' => '',
        'JGLOBAL_HITS_ASC' => '',
        'JGLOBAL_HITS_DESC' => '',
        'JSTATUS_ASC' => '',
        'JSTATUS_DESC' => '',
        'JGRID_HEADING_ID_ASC' => '',
        'JGRID_HEADING_ID_DESC' => '',
        'JLIB_HTML_START' => '',
        'JLIB_HTML_END' => '',
        'JLIB_HTML_PAGINATION' => '',
        'JGLOBAL_NO_MATCHING_RESULTS' => '',
        'JGLOBAL_FILTERED_BY' => '',
        'JGLOBAL_SORTED_BY' => '',
        'JLIB_HTML_RESULTS_OF' => '',
        'JLIB_HTML_GOTO_PAGE' => '',
        'JTOOLBAR_BATCH' => '',
        'JTOOLBAR_HELP' => '',
        'JGLOBAL_BATCH_PROCESS' => '',
        'JLIB_HTML_BATCH_TAG_NOCHANGE' => '',
        'JLIB_HTML_BEHAVIOR_CLOSE' => '',
        'JLIB_HTML_PUBLISHED_START' => '',
        'JLIB_HTML_PUBLISHED_FINISHED' => '',
        'JLIB_HTML_PUBLISHED_PENDING_ITEM' => '',
        'JLIB_HTML_PUBLISHED_EXPIRED_ITEM' => '',
        'JLIB_APPLICATION_SUCCESS_BATCH' => '',
        'JLIB_APPLICATION_ERROR_BATCH_FAILED' => '',
        'JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION' => '',
        'JERROR_AN_ERROR_HAS_OCCURRED' => '',
        // the options: the button of a toolbar, the refusal for who may not change them, and
        // their title - a key of the menu of Joomla (the .sys file), which the plugin does not carry
        'JTOOLBAR_OPTIONS' => '',
        'JERROR_ALERTNOAUTHOR' => '',
        'COM_EVENTGALLERY_MENU_OPTIONS' => '',
        // the months of the filter of the download log
        'JANUARY' => '',
        'FEBRUARY' => '',
        'MARCH' => '',
        'APRIL' => '',
        'MAY' => '',
        'JUNE' => '',
        'JULY' => '',
        'AUGUST' => '',
        'SEPTEMBER' => '',
        'OCTOBER' => '',
        'NOVEMBER' => '',
        'DECEMBER' => '',
    ];

    private function ofThePlatform(string $key): ?string
    {
        if (self::OF_THE_PLATFORM[$key] !== '') {
            return $this->find(self::OF_THE_PLATFORM[$key]);
        }
        if ($key === 'DECIMALS_SEPARATOR' || $key === 'THOUSANDS_SEPARATOR') {
            return self::separator($key === 'DECIMALS_SEPARATOR' ? 'decimal_point' : 'thousands_sep');
        }

        // literal texts, so that a reader of gettext finds each
        return match ($key) {
            'JALL' => __('All', 'svenbluege-event-gallery'),
            /* translators: 1: the number of the page which is shown, 2: the number of pages */
            'JLIB_HTML_PAGE_CURRENT_OF_TOTAL' => __('Page %1$s of %2$s', 'svenbluege-event-gallery'),
            'JPUBLISHED' => __('Published', 'svenbluege-event-gallery'),
            'JUNPUBLISHED' => __('Unpublished', 'svenbluege-event-gallery'),
            'JDEFAULT' => __('Default', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ORDERING' => __('Ordering', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ID', 'JGLOBAL_FIELD_ID_LABEL' => __('ID', 'svenbluege-event-gallery'),
            'JGLOBAL_CHECK_ALL' => __('Check All Items', 'svenbluege-event-gallery'),
            'JSELECT' => __('Select', 'svenbluege-event-gallery'),
            'JBROWSERTARGET_NEW' => __('Opens in a new window', 'svenbluege-event-gallery'),
            'INFO' => __('Info', 'svenbluege-event-gallery'),
            'JNO' => __('No', 'svenbluege-event-gallery'),
            'JYES' => __('Yes', 'svenbluege-event-gallery'),
            'JTOOLBAR' => __('Toolbar', 'svenbluege-event-gallery'),
            'JTOOLBAR_NEW' => __('New', 'svenbluege-event-gallery'),
            'JTOOLBAR_EDIT' => __('Edit', 'svenbluege-event-gallery'),
            'JTOOLBAR_PUBLISH' => __('Publish', 'svenbluege-event-gallery'),
            'JTOOLBAR_UNPUBLISH' => __('Unpublish', 'svenbluege-event-gallery'),
            'JTOOLBAR_DELETE' => __('Delete', 'svenbluege-event-gallery'),
            'JTOOLBAR_CHANGE_STATUS' => __('Actions', 'svenbluege-event-gallery'),
            'JTOOLBAR_APPLY', 'JAPPLY' => __('Save', 'svenbluege-event-gallery'),
            'JTOOLBAR_SAVE' => __('Save & Close', 'svenbluege-event-gallery'),
            'JTOOLBAR_SAVE_AS_COPY' => __('Save as Copy', 'svenbluege-event-gallery'),
            'JTOOLBAR_CANCEL', 'JCANCEL' => __('Cancel', 'svenbluege-event-gallery'),
            'JTOOLBAR_CLOSE' => __('Close', 'svenbluege-event-gallery'),
            'JTOOLBAR_HELP' => __('Help', 'svenbluege-event-gallery'),
            'JLIB_FORM_BUTTON_SELECT' => __('Select', 'svenbluege-event-gallery'),
            'JLIB_FORM_BUTTON_CLEAR' => __('Clear', 'svenbluege-event-gallery'),
            'JLIB_FORM_MEDIA_PREVIEW_EMPTY' => __('No image selected.', 'svenbluege-event-gallery'),
            'JLIB_FORM_MEDIA_PREVIEW_ALT' => __('Selected image.', 'svenbluege-event-gallery'),
            'JSHOWPASSWORD' => __('Show Password', 'svenbluege-event-gallery'),
            'JHIDEPASSWORD' => __('Hide Password', 'svenbluege-event-gallery'),
            'JGLOBAL_USE_GLOBAL' => __('Use Global', 'svenbluege-event-gallery'),
            'JGLOBAL_FIELD_ID_DESC' => __('Record number in the database.', 'svenbluege-event-gallery'),
            'JFIELD_META_KEYWORDS_LABEL' => __('Keywords', 'svenbluege-event-gallery'),
            'JFIELD_META_KEYWORDS_DESC' => __('Keywords describing the content.', 'svenbluege-event-gallery'),
            'JFIELD_META_DESCRIPTION_LABEL' => __('Meta Description', 'svenbluege-event-gallery'),
            'JFIELD_META_DESCRIPTION_DESC' => __('Metadata description.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_SAVE_SUCCESS' => __('Item saved.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_SUCCESS_ITEM_REORDERED' => __('Ordering successfully saved.', 'svenbluege-event-gallery'),
            'JLIB_HTML_PLEASE_MAKE_A_SELECTION_FROM_THE_LIST' => __('Please first make a selection from the list.', 'svenbluege-event-gallery'),
            'JINVALID_TOKEN_NOTICE' => __('The most recent request was denied because it had an invalid security token. Please refresh the page and try again.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED' => __('Create record not permitted.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED' => __('Edit not permitted.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED' => __('Save not permitted.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED' => __('Edit state is not permitted.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED' => __('Delete not permitted.', 'svenbluege-event-gallery'),
            // the search tools, the sorting headings and the pager of a list
            'JSEARCH_FILTER' => __('Search', 'svenbluege-event-gallery'),
            'JSEARCH_FILTER_SUBMIT' => __('Search', 'svenbluege-event-gallery'),
            'JSEARCH_FILTER_CLEAR' => __('Clear', 'svenbluege-event-gallery'),
            'JSEARCH_TOOLS' => __('Search Tools', 'svenbluege-event-gallery'),
            'JFILTER_OPTIONS' => __('Filter Options', 'svenbluege-event-gallery'),
            'JGLOBAL_SORT_BY' => __('Sort Table By:', 'svenbluege-event-gallery'),
            'JOPTION_SELECT_PUBLISHED' => __('- Select Status -', 'svenbluege-event-gallery'),
            'JOPTION_SELECT_CATEGORY' => __('- Select Category -', 'svenbluege-event-gallery'),
            'JOPTION_SELECT_TAG' => __('- Select Tag -', 'svenbluege-event-gallery'),
            'JSTATUS' => __('Status', 'svenbluege-event-gallery'),
            'JCATEGORY' => __('Category', 'svenbluege-event-gallery'),
            'JFIELD_CATEGORY_DESC' => __('The category that this item is assigned to.', 'svenbluege-event-gallery'),
            'JNONE' => __('None', 'svenbluege-event-gallery'),
            'JTAG' => __('Tags', 'svenbluege-event-gallery'),
            'JDATE' => __('Date', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ORDERING_ASC' => __('Ordering ascending', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ORDERING_DESC' => __('Ordering descending', 'svenbluege-event-gallery'),
            'JDATE_ASC' => __('Date ascending', 'svenbluege-event-gallery'),
            'JDATE_DESC' => __('Date descending', 'svenbluege-event-gallery'),
            'JCATEGORY_ASC' => __('Category ascending', 'svenbluege-event-gallery'),
            'JCATEGORY_DESC' => __('Category descending', 'svenbluege-event-gallery'),
            'JGLOBAL_HITS_ASC' => __('Hits ascending', 'svenbluege-event-gallery'),
            'JGLOBAL_HITS_DESC' => __('Hits descending', 'svenbluege-event-gallery'),
            'JSTATUS_ASC' => __('Status ascending', 'svenbluege-event-gallery'),
            'JSTATUS_DESC' => __('Status descending', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ID_ASC' => __('ID ascending', 'svenbluege-event-gallery'),
            'JGRID_HEADING_ID_DESC' => __('ID descending', 'svenbluege-event-gallery'),
            'JLIB_HTML_START' => __('Start', 'svenbluege-event-gallery'),
            'JLIB_HTML_END' => __('End', 'svenbluege-event-gallery'),
            'JLIB_HTML_PAGINATION' => __('Pagination', 'svenbluege-event-gallery'),
            'JGLOBAL_NO_MATCHING_RESULTS' => __('No Matching Results', 'svenbluege-event-gallery'),
            'JGLOBAL_FILTERED_BY' => __('Filtered by:', 'svenbluege-event-gallery'),
            'JGLOBAL_SORTED_BY' => __('Sorted by:', 'svenbluege-event-gallery'),
            /* translators: 1: the first row the page shows, 2: the last one, 3: the rows of the list */
            'JLIB_HTML_RESULTS_OF' => __('Results %1$s - %2$s of %3$s', 'svenbluege-event-gallery'),
            /* translators: %s: the number of a page */
            'JLIB_HTML_GOTO_PAGE' => __('Go to page %s', 'svenbluege-event-gallery'),
            // the event list: the batch dialog, the help, the window of a published event
            'JTOOLBAR_BATCH' => __('Batch', 'svenbluege-event-gallery'),
            'JTOOLBAR_HELP' => __('Help', 'svenbluege-event-gallery'),
            'JGLOBAL_BATCH_PROCESS' => __('Process', 'svenbluege-event-gallery'),
            'JLIB_HTML_BATCH_TAG_NOCHANGE' => __('- Keep original Tags -', 'svenbluege-event-gallery'),
            'JLIB_HTML_BEHAVIOR_CLOSE' => __('Close', 'svenbluege-event-gallery'),
            /* translators: %s: the moment the publishing of an item starts */
            'JLIB_HTML_PUBLISHED_START' => __('Start: %s', 'svenbluege-event-gallery'),
            /* translators: %s: the moment the publishing of an item ends */
            'JLIB_HTML_PUBLISHED_FINISHED' => __('Finish: %s', 'svenbluege-event-gallery'),
            'JLIB_HTML_PUBLISHED_PENDING_ITEM' => __('Published, but is Pending.', 'svenbluege-event-gallery'),
            'JLIB_HTML_PUBLISHED_EXPIRED_ITEM' => __('Published, but has Expired.', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_SUCCESS_BATCH' => __('Batch process completed successfully.', 'svenbluege-event-gallery'),
            /* translators: %s: why the batch process failed */
            'JLIB_APPLICATION_ERROR_BATCH_FAILED' => __('Batch process failed with the following error: %s', 'svenbluege-event-gallery'),
            'JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION' => __('Insufficient information to perform the batch operation.', 'svenbluege-event-gallery'),
            'JERROR_AN_ERROR_HAS_OCCURRED' => __('An error has occurred.', 'svenbluege-event-gallery'),
            'JTOOLBAR_OPTIONS' => __('Options', 'svenbluege-event-gallery'),
            'JERROR_ALERTNOAUTHOR' => __('You are not authorised to view this resource.', 'svenbluege-event-gallery'),
            'COM_EVENTGALLERY_MENU_OPTIONS' => __('Event Gallery - Options', 'svenbluege-event-gallery'),
            'JANUARY' => __('January', 'svenbluege-event-gallery'),
            'FEBRUARY' => __('February', 'svenbluege-event-gallery'),
            'MARCH' => __('March', 'svenbluege-event-gallery'),
            'APRIL' => __('April', 'svenbluege-event-gallery'),
            'MAY' => __('May', 'svenbluege-event-gallery'),
            'JUNE' => __('June', 'svenbluege-event-gallery'),
            'JULY' => __('July', 'svenbluege-event-gallery'),
            'AUGUST' => __('August', 'svenbluege-event-gallery'),
            'SEPTEMBER' => __('September', 'svenbluege-event-gallery'),
            'OCTOBER' => __('October', 'svenbluege-event-gallery'),
            'NOVEMBER' => __('November', 'svenbluege-event-gallery'),
            'DECEMBER' => __('December', 'svenbluege-event-gallery'),
            default => null,
        };
    }

    /**
     * A separator of the number format of the locale (WP_Locale::$number_format).
     *
     * @param string $part decimal_point or thousands_sep
     */
    private static function separator(string $part): string
    {
        $locale = $GLOBALS['wp_locale'] ?? null;
        $format = \is_object($locale) && \is_array($locale->number_format ?? null) ? $locale->number_format : [];

        return (string) ($format[$part] ?? ($part === 'decimal_point' ? '.' : ','));
    }

    /**
     * The language file for the language of the request: its own, else one of the same
     * language of another country (de-AT reads de-DE), else none - the English texts answer.
     */
    private function language(): string
    {
        $tag = $this->tag();

        return $this->files[$tag] ??= $this->fileFor($tag);
    }

    private function fileFor(string $tag): string
    {
        if (is_file($this->folder . '/' . $tag . '.php')) {
            return $tag;
        }

        $language = strtolower(explode('-', $tag)[0]);
        if (preg_match('/^[a-z]{2,3}$/', $language)) {
            foreach ((array) glob($this->folder . '/' . $language . '-*.php') as $file) {
                return basename((string) $file, '.php');
            }
        }

        return self::FALLBACK;
    }

    /**
     * @param string $folder the folder of the site or of the backend
     *
     * @return array<string, string>
     */
    private function strings(string $folder, string $tag): array
    {
        $file = $folder . '/' . $tag . '.php';
        if (!isset($this->read[$file])) {
            // a tag is a name of a file of the plugin, never something a request wrote
            $strings = preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $tag) && is_file($file) ? include $file : [];
            $this->read[$file] = \is_array($strings) ? $strings : [];
        }

        return $this->read[$file];
    }

    /**
     * As Text::sprintf(): the named placeholders of Joomla ([[%1:name]]) become those of
     * sprintf(). A text whose placeholders do not fit its arguments is handed out as it is
     * written - a page with a raw sentence is better than no page.
     *
     * @param array<int, mixed> $args
     */
    private static function format(string $text, array $args): string
    {
        $text = (string) preg_replace('/\[\[%([0-9]+):[^\]]*\]\]/', '%\1$s', $text);

        try {
            return sprintf($text, ...$args);
        } catch (\ValueError | \ArgumentCountError $problem) {
            return $text;
        }
    }

    /**
     * The suffixes Joomla tries for a count in English and in German, in its order: the
     * count itself for more than one ("a dozen" as KEY_12), then the words.
     *
     * @return string[]
     */
    private static function suffixes(int $count): array
    {
        if ($count === 0) {
            return ['0'];
        }
        if ($count === 1) {
            return ['ONE', '1'];
        }

        return $count > 1 ? [(string) $count, 'OTHER', 'MORE'] : ['OTHER', 'MORE'];
    }
}
