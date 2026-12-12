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
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * What a screen of the dashboard says after a task: a word in the address of the page the task
 * leads to (`eventgallery_note=published`, M9 of the WordPress edition), printed as a notice of
 * WordPress from the language files - the sentence Joomla says after the same task. A number of
 * rows is a whole number beside it (`eventgallery_count`); no sentence and no value is ever taken
 * from the address. A word nobody knows says nothing. architecture/wordpress-backend.md, "Notes".
 */
final class Notes
{
    /** The query word of the note. */
    public const NOTE = 'eventgallery_note';

    /** The query word of the number of rows a task changed. */
    public const COUNT = 'eventgallery_count';

    /** The notes, by their word: the kind of the notice of WordPress. */
    public const KINDS = [
        'saved' => 'success',
        'deleted' => 'success',
        'published' => 'success',
        'unpublished' => 'success',
        'default' => 'success',
        'undefault' => 'success',
        'ordered' => 'success',
        'cartable' => 'success',
        'notcartable' => 'success',
        'batched' => 'success',
        'batchnothing' => 'warning',
        'batchfailed' => 'error',
        'notstored' => 'error',
        // Save as Copy of a promotion with codes: the copy has none and applies automatically
        'copiedwithoutcodes' => 'warning',
        'hitsreset' => 'info',
        // Resend Order Mail of the order page; the reason of a failed mail is in the order log
        'mailsent' => 'success',
        'mailfailed' => 'error',
        // Send test mail of the form of an email template; a mail which did not go out is the form
        'testmail' => 'success',
        // the image list of an event
        'mainimage' => 'success',
        'notmainimage' => 'success',
        'hidden' => 'success',
        'shown' => 'success',
        'moved' => 'success',
        'notmanual' => 'warning',
        'numberedinorder' => 'success',
        'numberedfileasc' => 'success',
        'numberedfiledesc' => 'success',
        'numbereddateasc' => 'success',
        'numbereddatedesc' => 'success',
        'cleared' => 'success',
        'thumbnailsdeleted' => 'success',
        'fileshitsreset' => 'info',
        // the image reports: the image of a report changed, an image which is gone, reports deleted
        'imagesunpublished' => 'success',
        'imagespublished' => 'success',
        'imagegone' => 'warning',
        'reportsdeleted' => 'success',
        // the download log: Clear Log
        'logcleared' => 'success',
        'refused' => 'error',
        'noselection' => 'warning',
        'notfound' => 'error',
        'nocreate' => 'error',
        'noedit' => 'error',
        'nosave' => 'error',
        'noeditstate' => 'error',
        'nodelete' => 'error',
        // the clean-ups and the shop pages of the overview
        'filesremoved' => 'success',
        'cartsremoved' => 'success',
        'pagescreated' => 'success',
        'pagesfailed' => 'error',
        // the options: who may not change them, and a save whose deny files are not as they should be
        'nooptions' => 'error',
        'denyfiles' => 'warning',
        // the export of the page GDPR for who may not change the options
        'gdprnotpermitted' => 'error',
        // "Authorise on Flickr" of the Flickr account form: Flickr did not answer, or refused
        'flickrnoanswer' => 'error',
        'flickrrefused' => 'error',
    ];

    /**
     * The address of the admin page with a note: the screen, or the overview without one.
     *
     * @param string   $view  the screen, '' for the overview
     * @param string   $note  a word of KINDS; '' for none (a move to the place an image has)
     * @param int|null $count the rows the task changed, for the notes which count them; the
     *                        position of a moved image
     * @param array<string, string|int> $more more query words of the screen (`task`, `id`, the
     *                                        event of the image list, the image of the note `moved`)
     */
    public static function address(string $view, string $note, ?int $count = null, array $more = []): string
    {
        $query = ['page' => Plugin::MENU_SLUG];
        if ($view !== '') {
            $query['view'] = $view;
        }
        $query = $query + $more;
        if ($note !== '') {
            $query[self::NOTE] = $note;
        }
        if ($count !== null) {
            $query[self::COUNT] = max(0, $count);
        }

        return add_query_arg(array_map('rawurlencode', array_map('strval', $query)), admin_url('admin.php'));
    }

    /**
     * The note of the request, as [kind, sentence]; null for none.
     *
     * @return array{0: string, 1: string}|null
     */
    public static function ofTheRequest(): ?array
    {
        $note = Input::text(INPUT_GET, self::NOTE);
        if (!\is_string($note) || !isset(self::KINDS[$note])) {
            return null;
        }
        // an order which is gone: the sentence of Joomla's order page on the order list
        if ($note === 'notfound' && Input::text(INPUT_GET, 'view') === 'orders') {
            return [self::KINDS[$note], Container::translator()->t('COM_EVENTGALLERY_ORDER_ERROR_NOT_FOUND')];
        }
        $count = filter_input(INPUT_GET, self::COUNT, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
        $file = filter_input(INPUT_GET, FileScreens::FILE, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return [self::KINDS[$note], self::sentence($note, \is_int($count) ? $count : 1, \is_int($file) ? $file : 0)];
    }

    /**
     * The sentence of a note, in the words Joomla says after the same task.
     *
     * @param int $count the rows a task changed; the position of a moved image
     * @param int $file  the image the notes `moved`, `imagesunpublished` and `imagespublished`
     *                   name: its name is read from its row
     */
    public static function sentence(string $note, int $count = 1, int $file = 0): string
    {
        $translator = Container::translator();

        return match ($note) {
            'saved' => $translator->t('JLIB_APPLICATION_SAVE_SUCCESS'),
            'deleted' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_DELETED', $count),
            'published' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_PUBLISHED', $count),
            'unpublished' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_UNPUBLISHED', $count),
            'default' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_DEFAULT', $count),
            'undefault' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_UNDEFAULT', $count),
            'ordered' => $translator->t('JLIB_APPLICATION_SUCCESS_ITEM_REORDERED'),
            'cartable' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_CARTABLE', $count),
            'notcartable' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_NOTCARTABLE', $count),
            // the sentences of Joomla's batch: done, nothing chosen, refused by the platform
            'batched' => $translator->t('JLIB_APPLICATION_SUCCESS_BATCH'),
            'batchnothing' => $translator->t('JLIB_APPLICATION_ERROR_BATCH_FAILED', $translator->t('JLIB_APPLICATION_ERROR_INSUFFICIENT_BATCH_INFORMATION')),
            'batchfailed' => $translator->t('JLIB_APPLICATION_ERROR_BATCH_FAILED', $translator->t('JERROR_AN_ERROR_HAS_OCCURRED')),
            'notstored' => $translator->t('JERROR_AN_ERROR_HAS_OCCURRED'),
            // the two messages of Joomla after the copy, in one notice: saved, and without the codes
            'copiedwithoutcodes' => $translator->t('JLIB_APPLICATION_SAVE_SUCCESS') . ' ' . $translator->t('COM_EVENTGALLERY_PROMOTION_COPY_WITHOUT_CODES'),
            // Reset Hits of the event form
            'hitsreset' => $translator->t('COM_EVENTGALLERY_EVENT_RESET_HITS_DONE'),
            // Resend Order Mail: the sentence of OrderController on success; on failure no reason in
            // the address (M9), so the sentence names the order log where the reason is
            'mailsent' => $translator->t('COM_EVENTGALLERY_ORDER_RESEND_MAIL_SUCCESS'),
            'mailfailed' => $translator->t('COM_EVENTGALLERY_ORDER_RESEND_MAIL_FAILED_SEE_LOG'),
            // Send test mail: the address it went to is the one of the current user, never a text of the address
            'testmail' => $translator->t('COM_EVENTGALLERY_EMAILTEMPLATE_TESTMAIL_SENT_TO', (string) wp_get_current_user()->user_email),
            // the image list of an event: the sentences of FilesController
            'mainimage' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_ISMAINIMAGE', $count),
            'notmainimage' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_ISNOTMAINIMAGE', $count),
            'hidden' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_ISMAINIMAGEONLY', $count),
            'shown' => $translator->plural('COM_EVENTGALLERY_N_ITEMS_ISNOTMAINIMAGEONLY', $count),
            'moved' => $translator->t('COM_EVENTGALLERY_FILES_MOVED', self::fileName($file), $count),
            'notmanual' => $translator->t('COM_EVENTGALLERY_FILES_MOVE_NOT_MANUAL'),
            'numberedinorder' => $translator->plural('COM_EVENTGALLERY_FILES_NUMBERED_IN_ORDER', $count),
            'numberedfileasc', 'numberedfiledesc', 'numbereddateasc', 'numbereddatedesc' => $translator->plural(
                'COM_EVENTGALLERY_FILES_NUMBERED',
                $count,
                $translator->t(str_contains($note, 'date') ? 'COM_EVENTGALLERY_FILES_NUMBER_BY_DATE' : 'COM_EVENTGALLERY_FILES_NUMBER_BY_FILE'),
                $translator->t(str_ends_with($note, 'desc') ? 'COM_EVENTGALLERY_FILES_NUMBER_DESC' : 'COM_EVENTGALLERY_FILES_NUMBER_ASC')
            ),
            'cleared' => $translator->t('COM_EVENTGALLERY_EVENT_CLEAR_ORDERING_SUCCESS'),
            'thumbnailsdeleted' => $translator->plural('COM_EVENTGALLERY_N_THUMBNAILS_DELETED', $count),
            'fileshitsreset' => $translator->t('COM_EVENTGALLERY_FILES_RESET_HITS_DONE'),
            // the image reports: the sentences of MessagesController, the first image named by its id
            'imagesunpublished' => $translator->plural('COM_EVENTGALLERY_MESSAGES_N_IMAGES_UNPUBLISHED', $count, self::fileName($file)),
            'imagespublished' => $translator->plural('COM_EVENTGALLERY_MESSAGES_N_IMAGES_PUBLISHED', $count, self::fileName($file)),
            'imagegone' => $translator->t('COM_EVENTGALLERY_MESSAGES_IMAGE_GONE'),
            'reportsdeleted' => $translator->plural('COM_EVENTGALLERY_MESSAGES_N_ITEMS_DELETED', $count),
            // the download log: the sentence of DownloadlogController
            'logcleared' => $translator->t('COM_EVENTGALLERY_DOWNLOADLOG_TRUNCATE_SUCCESS'),
            // the clean-ups of the overview: the sentences of EventgalleryController
            'filesremoved' => $translator->t('COM_EVENTGALLERY_FILES_CLEANUP_DONE', $count),
            'cartsremoved' => $translator->t('COM_EVENTGALLERY_CART_CLEANUP_DONE', $count),
            // the card "Shop pages" of the overview
            'pagescreated' => $translator->t('COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_CREATED', $count),
            'pagesfailed' => $translator->t('COM_EVENTGALLERY_OVERVIEW_SHOPPAGES_FAILED'),
            'refused' => $translator->t('JINVALID_TOKEN_NOTICE'),
            'noselection' => $translator->t('COM_EVENTGALLERY_NO_ITEM_SELECTED'),
            // a task the user may not run: the sentence of Joomla's controllers
            'nocreate' => $translator->t('JLIB_APPLICATION_ERROR_CREATE_RECORD_NOT_PERMITTED'),
            'noedit' => $translator->t('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'),
            'nosave' => $translator->t('JLIB_APPLICATION_ERROR_SAVE_NOT_PERMITTED'),
            'noeditstate' => $translator->t('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'),
            'nodelete' => $translator->t('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'),
            // the options for who may not change them: the sentence of com_config
            'nooptions' => $translator->t('JERROR_ALERTNOAUTHOR'),
            // the export of the page GDPR: the sentence of GdprController
            'gdprnotpermitted' => $translator->t('COM_EVENTGALLERY_GDPR_EXPORT_NOT_PERMITTED'),
            // "Authorise on Flickr": the sentences of Joomla's controller, the keys Account\FlickrAuthorisation
            // answers - named as words, so the free zip does not take the classes of Flickr
            'flickrnoanswer' => $translator->t('COM_EVENTGALLERY_FLICKRACCOUNT_AUTHORISE_NO_ANSWER'),
            'flickrrefused' => $translator->t('COM_EVENTGALLERY_FLICKRACCOUNT_AUTHORISE_REFUSED'),
            // the options are stored, but the deny files of the thumbnails are not as the option says:
            // one could not be written or removed, or Event Gallery did not write it (a foreign file)
            'denyfiles' => __('The options are saved, but the files .htaccess and web.config in the folder eventgallery_generated do not match the option for thumbnails. Event Gallery could not write or remove them, or it did not write them. Check the folder rights, then save again. Run "wp eventgallery status" to see what the web server delivers.', 'svenbluege-event-gallery'),
            // what to do next: the screen or the record is chosen again where it is listed
            default => __('This screen or item does not exist. Select it again in the menu or in the list.', 'svenbluege-event-gallery'),
        };
    }

    /**
     * The file name of an image by its id, read from its row - never a text of the address; the id
     * itself for an image which is gone, as FilesController of the component says it.
     */
    private static function fileName(int $id): string
    {
        if ($id < 1) {
            return '';
        }
        $db = Container::get(DatabaseInterface::class);
        $name = $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('file'))
            ->from($db->quoteName(FileRecord::TABLE))
            ->where($db->quoteName(FileRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadResult();

        return \is_string($name) && $name !== '' ? $name : (string) $id;
    }

    /**
     * Prints the note of the request as a notice of WordPress where the call stands: `inline`, so
     * the script of the dashboard leaves it in the place of the messages of the screen.
     */
    public static function show(): void
    {
        $note = self::ofTheRequest();
        if ($note === null) {
            return;
        }
        [$kind, $sentence] = $note;
        ?>
        <div class="notice notice-<?php echo esc_attr($kind); ?> inline" data-eg-note="<?php echo esc_attr($kind); ?>"><p><?php echo esc_html($sentence); ?></p></div>
        <?php
    }
}
