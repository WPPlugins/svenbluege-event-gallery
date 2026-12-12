<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Event;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FreeEditionLimit;
use Svenbluege\Component\Eventgallery\Site\Library\FolderType;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * What the event form shows besides its fields, on every platform: the strip with the event at a
 * glance above the cards, the record lines of the Publishing card, the format sets and the hints of
 * the Selling card, the sources which bring their images from elsewhere. The view of each platform
 * hands it to the template (admin/tmpl/event/default.php): View\Event\HtmlView on Joomla, the event
 * screen of the WordPress plugin. See documentation_internal/concepts/event-form.md.
 */
class EventFormData
{
    /** The width of the main image in the strip: shown 120 px wide, twice for sharp screens. */
    public const GLANCE_IMAGE_WIDTH = 240;

    /**
     * @var object|null the database (DatabaseInterface); null for the one of the container
     */
    private $db;

    public function __construct(?object $db = null)
    {
        $this->db = $db;
    }

    private function db(): DatabaseInterface
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * The event at a glance: its main image, whether visitors see it, its images and hits, whether
     * it is in the shop and with which format set, and its orders. The start and the finish of the
     * publishing window are words in the format DATE_FORMAT_LC5 of the language, from the dates
     * port; the moments stay beside them (publishUp, publishDown), as the rows of the event list
     * keep theirs.
     *
     * @param object $item   the row of the event
     * @param Folder $folder the event
     */
    public function glance(object $item, Folder $folder): array
    {
        $name = EventListData::title($folder, (string)$item->folder);

        $image = null;
        foreach ($folder->getFiles(0, 1, 1) as $file) {
            /** @var File $file */
            $image = $file->getThumbUrl(self::GLANCE_IMAGE_WIDTH);
        }

        $set = $folder->getImageTypeSet();
        $images = (new FileListData($this->db()))->summary((string)$item->folder);
        $publishUp = EventListData::windowDate($item->publish_up ?? null);
        $publishDown = EventListData::windowDate($item->publish_down ?? null);
        $dates = Container::dates();

        return [
            'name' => $name,
            'image' => $image,
            'state' => EventListData::publishingState($item->published, $item->publish_up ?? null, $item->publish_down ?? null),
            'publishUp' => $publishUp,
            'publishDown' => $publishDown,
            // the window as words, which the template prints
            'start' => $publishUp !== null ? $dates->format($publishUp, 'DATE_FORMAT_LC5') : '',
            'finish' => $publishDown !== null ? $dates->format($publishDown, 'DATE_FORMAT_LC5') : '',
            'images' => $images,
            // what visitors see of an album the free version cuts, null where they see all of it
            'imagesShown' => FreeEditionLimit::shownOf((int)$item->foldertypeid, $images['published']),
            'imagesUrl' => 'index.php?option=com_eventgallery&view=files&folderid=' . (int)$item->id,
            'hits' => (int)$item->hits,
            'inShop' => (int)$item->cartable === 1,
            'formatSet' => $set instanceof ImageTypeSet ? (string)$set->getName() : null,
            // the event names no published set of its own: it sells the default set
            'formatSetIsDefault' => $set instanceof ImageTypeSet && (int)$item->imagetypesetid !== (int)$set->getId(),
            'orders' => $this->orderCount((string)$item->folder),
            'ordersUrl' => self::ordersUrl((string)$item->folder),
        ];
    }

    /**
     * When the event was created and last changed, and by whom it was changed: the values of the
     * snippet form/record. The table has no column for its creator: userid names who saved it last,
     * whose name the platform knows (userName() on Joomla).
     *
     * @param object      $item       the row of a saved event
     * @param string|null $modifiedBy the name of who saved it last, null for nobody known
     */
    public static function record(object $item, ?string $modifiedBy): array
    {
        return [
            'id' => (int)$item->id,
            'created' => empty($item->created) ? null : (string)$item->created,
            'modified' => empty($item->modified) ? null : (string)$item->modified,
            'modifiedBy' => $modifiedBy,
        ];
    }

    /**
     * The orders which hold at least one image of the event, whatever their status. Carts are not
     * orders: their line items point to #__eventgallery_cart and are left out.
     */
    public function orderCount(string $folder): int
    {
        $db = $this->db();
        $lineItems = $db->getQuery(true)
            ->select($db->quoteName('lineitemcontainerid'))
            ->from($db->quoteName('#__eventgallery_imagelineitem'))
            ->where($db->quoteName('folder') . ' = :folder');

        $query = $db->getQuery(true)
            ->select('COUNT(1)')
            ->from($db->quoteName('#__eventgallery_order'))
            ->where($db->quoteName('id') . ' IN (' . $lineItems . ')')
            ->bind(':folder', $folder, ParameterType::STRING);

        return (int)$db->setQuery($query)->loadResult();
    }

    /**
     * The name of a Joomla user, null for none or one who does not exist any more. The users of
     * Joomla are a table of its own; another platform names the user itself.
     */
    public function userName($userId): ?string
    {
        $userId = (int)$userId;
        if ($userId < 1) {
            return null;
        }

        $db = $this->db();
        $query = $db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $userId, ParameterType::INTEGER);

        $name = $db->setQuery($query)->loadResult();

        return $name === null || $name === '' ? null : (string)$name;
    }

    /**
     * The address of the order list which finds the orders of an event. The order list has no
     * filter by event; its search looks at the folder of the line items (among other columns), so
     * the list opens searched for the folder name. It may find a few more orders than
     * orderCount() counts: the search matches parts of words, also in file names and addresses.
     */
    public static function ordersUrl(string $folder): string
    {
        return 'index.php?option=com_eventgallery&view=orders&filter[search]=' . rawurlencode($folder);
    }

    /**
     * The sources which bring their images from elsewhere: no thumbnails of their own, so no
     * watermark.
     *
     * @return int[]
     */
    public static function remoteSources(): array
    {
        return [FolderType::FLICKR, FolderType::GOOGLE_PHOTOS];
    }

    /**
     * Whether the images of the chosen source can be put in order by hand: not those of Flickr,
     * whose order comes from the album.
     */
    public static function canOrderByHand(int $source): bool
    {
        return $source !== FolderType::FLICKR;
    }

    /**
     * What the Selling card needs of the format sets: whether there is a published set at all, and
     * the default set, which "Edit this set" opens while the option "Default set (X)" is chosen.
     *
     * @return array{none: bool, defaultId: int, editUrl: string, setsUrl: string}
     */
    public static function formatSets(): array
    {
        /** @var ImageTypeSetFactory $setFactory */
        $setFactory = ImageTypeSetFactory::getInstance();
        $defaultSet = $setFactory->getDefaultImageTypeSet(true);

        return [
            'none' => $defaultSet === null,
            'defaultId' => $defaultSet !== null ? (int)$defaultSet->getId() : 0,
            'editUrl' => 'index.php?option=com_eventgallery&task=imagetypeset.edit&id=',
            'setsUrl' => 'index.php?option=com_eventgallery&view=imagetypesets',
        ];
    }

    /**
     * The hint of In the shop, as HTML: "Buyers also need a published payment and shipping
     * method." with the links to both lists where the platform has them, each address escaped once;
     * the same words without the links where it has not.
     *
     * @param bool $withLinks the platform offers the lists of the payment and the shipping methods
     */
    public static function cartableHint(bool $withLinks): string
    {
        $translator = Container::translator();
        if (!$withLinks) {
            $words = Container::textFilter()->withoutTags($translator->t('COM_EVENTGALLERY_EVENTS_CARTABLE_DESCRIPTION', '', ''));

            return htmlspecialchars(trim($words), ENT_QUOTES, 'UTF-8', false);
        }

        $urls = Container::urlBuilder();

        return $translator->t(
            'COM_EVENTGALLERY_EVENTS_CARTABLE_DESCRIPTION',
            htmlspecialchars($urls->url('index.php?option=com_eventgallery&view=paymentmethods', false), ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($urls->url('index.php?option=com_eventgallery&view=shippingmethods', false), ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * The hint of the watermark, as HTML: the default watermark an event without one of its own
     * gets, by its name as text, or that none is published as the default.
     */
    public static function watermarkHint(): string
    {
        /** @var WatermarkFactory $watermarkFactory */
        $watermarkFactory = WatermarkFactory::getInstance();
        $defaultWatermark = $watermarkFactory->getDefaultWatermark();
        $translator = Container::translator();

        return ($defaultWatermark !== null && $defaultWatermark->isPublished())
            ? $translator->t('COM_EVENTGALLERY_EVENTS_WATERMARK_DESCRIPTION', htmlspecialchars((string)$defaultWatermark->getName(), ENT_QUOTES, 'UTF-8'))
            : $translator->t('COM_EVENTGALLERY_EVENT_WATERMARK_HINT_NO_DEFAULT');
    }
}
