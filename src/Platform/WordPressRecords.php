<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Account\FlickrAccountRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Account\S3AccountRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Cart\CartRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\EntryRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\MethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\FileRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderPosition;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FolderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatGroupRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Format\FormatSetRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\EmailTemplateRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Order\OrderStatusRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Port\RecordsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\PromotionRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark\WatermarkRecord;
use Svenbluege\Eventgallery\WordPress\Setup\Taxonomies;
use Svenbluege\Eventgallery\WordPress\Sitemap\Sitemaps;

defined('ABSPATH') || exit;

/**
 * The records port on WordPress: a record of Event Gallery is stored and deleted through the
 * query builder, by the rules of the record - which are shared code, not code of this class.
 *
 * On Joomla a record is the table class of the backend, and the rules of a record were code
 * of that class. WordPress has no such class and gets no copy of one: the rules of an event
 * are Folder\FolderRecord of the application - its dates, its whole numbers, the position of a
 * new event, and the hooks around the write: the owner, the protection files of its folder -,
 * which the table of Joomla asks as well. What is left for a platform is to write the row, and
 * that is all this class does: an event which the sync makes here is the row the sync makes on
 * Joomla.
 *
 * It knows the event ("Folder"), which the sync makes of a new folder
 * (Folder\LocalFolder::addNewFolder()) and takes away; the image ("File") by the rules of
 * File\FileRecord; the records of a cart ("Cart", "Imagelineitem", "Servicelineitem") by the
 * rules of Cart\CartRecord; the order and its
 * addresses ("Order", "Staticaddress") by the rules of Order\OrderRecord - an order is written
 * inside the order service -; and the entries of a list, the report about an image and a line
 * of the download log ("Message", "Downloadlog"), by the rules of Database\EntryRecord; a
 * watermark ("Watermark"), which its screen stores, by the rules of Watermark\WatermarkRecord; a
 * format ("Imagetype"), which its screen stores, by the rules of Format\FormatRecord; a format
 * group ("Imagetypegroup"), which its screen stores, by the rules of Format\FormatGroupRecord; a
 * format set ("Imagetypeset"), which its screen stores, by the rules of Format\FormatSetRecord; and
 * a payment method, a shipping method and a surcharge ("Paymentmethod", "Shippingmethod",
 * "Surcharge"), which their screens store and delete, by the rules of Methods\MethodRecord; an
 * order status ("Orderstatus"), which its screens store and delete, by the rules of
 * Order\OrderStatusRecord; an email template ("Emailtemplate"), which its screens store and
 * delete, by the rules of Mail\EmailTemplateRecord (its attachments as the JSON of Joomla's table);
 * an S3 account ("S3account"), which its screens store and delete, by the rules of
 * Account\S3AccountRecord (its texts, folders and switches as the table of Joomla writes them),
 * where the plugin has the S3 accounts;
 * and a promotion and its code ("Promotion", "Promotioncode"), which the promotion screens store
 * and delete, by the rules of Promotion\PromotionRecord (an empty date of the validity is NULL).
 * The id of a cart and of an order is the text its factory gave it and is bound as a text,
 * never read as a number. Any other name is refused, as the port says.
 *
 * Every record but the event goes one generic path (saveOfAKind(), the generic delete): the
 * record class of the name says its table (table()), what an id of it is (isId()) and what a
 * row gets before the write (prepare()). A record of the shop joins the path when its screen
 * comes: its record class gets TABLES, table() and isId(), and one line in each of the three
 * methods names it (architecture/platform-ports.md, "Records").
 */
final class WordPressRecords implements RecordsInterface
{
    /** The record of an event, as the application names it. */
    private const EVENT = 'Folder';

    /** The record of an order, which is written inside the order service. */
    private const ORDER = 'Order';

    /**
     * Stores an event: a new row, or the row of the id the data name with what the data say
     * about it. A column the table does not have is left out, as a table of Joomla leaves it
     * out. A failure of the database is an exception, as on Joomla.
     *
     * @return object|false the row as it is stored; false for an id no event has
     */
    public function save(string $name, array $data): object|false
    {
        self::known($name);
        if (self::table($name) !== null) {
            return self::saveOfAKind($name, $data);
        }

        $database = self::database();
        $data = FolderRecord::bind($data);

        $row = new \stdClass();
        if (!empty($data[FolderRecord::KEY])) {
            $row = self::row($database, (int) $data[FolderRecord::KEY]);
            if ($row === null) {
                return false;
            }
        }

        $columns = $database->getTableColumns(FolderRecord::TABLE);
        foreach ($data as $column => $value) {
            if (\array_key_exists($column, $columns)) {
                $row->$column = $value;
            }
        }

        $stored = FolderRecord::store(
            $row,
            new FolderPosition($database),
            // a new row without the columns nobody named: they get the defaults of the table.
            // A row which is there with every column, NULL where it has no value.
            static fn (): bool => empty($row->{FolderRecord::KEY})
                ? (bool) $database->insertObject(FolderRecord::TABLE, $row, FolderRecord::KEY)
                : (bool) $database->updateObject(FolderRecord::TABLE, $row, FolderRecord::KEY, true)
        );

        // the factories keep the events they read for the request
        FolderFactory::clear();

        if (!$stored) {
            return false;
        }
        // a plugin for search engines which keeps its sitemap lists the event as it was
        Sitemaps::changed();

        return self::row($database, (int) $row->{FolderRecord::KEY}) ?? false;
    }

    /**
     * Stores an image, a record of a cart, of an order, an entry of a list, a watermark or a format by its
     * rules: a new row, or the row of the id the data name with what the data say about it - a
     * column the table does not have and a value which is null are left out, as the table of
     * Joomla leaves them out. Before the write the row gets what the record class of the name
     * gives it (prepare()). A record whose id its factory gives - a cart, an order - is made by
     * that factory, which writes its row first: the data name its id.
     *
     * An order is written inside the order service (Order\OrderRecord::store()), as the table
     * of Joomla writes it: the version check against the row as it was read before - a row
     * older than the one in the database is refused with an exception, and nothing is
     * written -, then what the change of its statuses sets off: the status hooks of the
     * methods, the mails, the automatic shipping.
     *
     * @param array<string, mixed> $data
     *
     * @return object|false the row as it is stored; false for an id no row of the record has
     */
    private static function saveOfAKind(string $name, array $data): object|false
    {
        $database = self::database();
        $table = (string) self::table($name);
        $columns = $database->getTableColumns($table);
        // no id, or an empty one, is a new row - as for the table of Joomla
        $id = !empty($data[CartRecord::KEY]) && \is_scalar($data[CartRecord::KEY]) ? (string) $data[CartRecord::KEY] : '';

        if ($id === '' && !self::counted($name)) {
            return false;
        }
        $row = new \stdClass();
        $before = null;
        if ($id !== '') {
            $row = self::rowOfAKind($database, $name, $id);
            if ($row === null) {
                return false;
            }
            $before = clone $row;
        }

        if (EmailTemplateRecord::table($name) !== null) {
            // the attachments as the JSON Joomla's table writes
            $data = EmailTemplateRecord::bind($data);
        }
        CartRecord::bind($row, $data, $columns);
        self::prepare($name, $row);
        // what the stamp gave a table without such a column: a line of the log is never modified
        foreach (array_keys(get_object_vars($row)) as $property) {
            if (!\array_key_exists($property, $columns)) {
                unset($row->$property);
            }
        }

        // a new row without the columns nobody named: they get the defaults of the table.
        // A row which is there: what is NULL stays as it is, as the table of Joomla writes it
        $write = static function () use ($database, $table, $row, &$id): bool {
            if ($id === '') {
                unset($row->{CartRecord::KEY});
                if (!$database->insertObject($table, $row, CartRecord::KEY)) {
                    return false;
                }
                $id = (string) $row->{CartRecord::KEY};

                return true;
            }

            return (bool) $database->updateObject($table, $row, CartRecord::KEY, false);
        };

        $written = $name === self::ORDER
            ? OrderRecord::store($before, $row, $write, new WordPressOrderNotices())
            : $write();
        if (!$written) {
            return false;
        }
        self::changed($name);

        return self::rowOfAKind($database, $name, $id) ?? false;
    }

    /**
     * What a row gets before it is written, by the record class of its name: a watermark the
     * moment it is stored and a position behind the last when it names none (as the table of
     * Joomla, without `created`); every other record the stamp the records adapter of Joomla gives
     * it (`modified` now, `created` when it has none), an entry besides the moment it was made, an
     * image its whole numbers, a format the rules of its record (the state of a new one, an
     * emptied number 0), a format group the state 1, a format set the state of a new one and a
     * position behind the last, a method and an order status a position behind the last when it
     * names none, an S3 account its texts, folders and switches, a promotion NULL for an empty
     * date.
     */
    private static function prepare(string $name, object $row): void
    {
        if (WatermarkRecord::table($name) !== null) {
            WatermarkRecord::prepare($row, [WatermarkRecord::class, 'next']);

            return;
        }

        CartRecord::stamp($row);
        if (EntryRecord::table($name) !== null) {
            EntryRecord::stamp($row);
        }
        if (FileRecord::table($name) !== null) {
            FileRecord::prepare($row);
        }
        if (FormatRecord::table($name) !== null) {
            FormatRecord::prepare($row);
        }
        if (FormatGroupRecord::table($name) !== null) {
            FormatGroupRecord::prepare($row);
        }
        if (FormatSetRecord::table($name) !== null) {
            FormatSetRecord::prepare($row);
        }
        if (MethodRecord::table($name) !== null) {
            MethodRecord::prepare($name, $row);
        }
        if (OrderStatusRecord::table($name) !== null) {
            OrderStatusRecord::prepare($row);
        }
        if (self::s3AccountTable($name) !== null) {
            S3AccountRecord::prepare($row);
        }
        if (self::flickrAccountTable($name) !== null) {
            FlickrAccountRecord::prepare($row);
        }
        if (PromotionRecord::table($name) !== null) {
            PromotionRecord::prepare($row);
        }
    }

    /**
     * What follows a write of an image: the factories keep the images they read for the request,
     * and a plugin for search engines which keeps its sitemap lists an event while it has an image
     * which is shown - as after a write of an event. The factories of the formats, of the format
     * groups, of the format sets, of the methods and of the order statuses keep what they read for
     * the request as well.
     */
    private static function changed(string $name): void
    {
        if (FileRecord::table($name) !== null) {
            FileFactory::clear();
            Sitemaps::changed();
        }
        if (FormatRecord::table($name) !== null) {
            ImageTypeFactory::clear();
        }
        if (FormatGroupRecord::table($name) !== null) {
            ImageTypeGroupFactory::clear();
        }
        if (FormatSetRecord::table($name) !== null) {
            ImageTypeSetFactory::clear();
        }
        if (MethodRecord::table($name) !== null) {
            Container::refreshInstancesOf(MethodFactory::class);
        }
        if (OrderStatusRecord::table($name) !== null) {
            Container::refreshInstancesOf(OrderStatusFactory::class);
        }
        if (PromotionRecord::table($name) !== null) {
            PromotionRecord::changed();
        }
    }

    /**
     * Deletes the row of an event, of an image, of a watermark, of a format, of a format group (a
     * group with formats is kept by who calls, Format\FormatGroupRecord::keptDelete()), or of a record of a
     * cart, an order or a list. The tags of an event go with its row: WordPress keeps them as relationships of the
     * taxonomy eventgallery_tag (Setup\Taxonomies); its category is a column of the row. The rows
     * of its images, like the line items of a cart or an order, are the business of
     * who calls. So are the file of an image and its thumbnails: the row of the image goes, and
     * only the row. The image of a watermark stays where it is: it is a file of the media of the
     * site. The rows of a format in the sets are the business of who calls, as the model of Joomla
     * deletes them after the row (Format\FormatRecord::removeFromSets()); so are the formats of a
     * set, its events and its images (Format\FormatSetRecord::deleteWhatPointsTo()).
     */
    public function delete(string $name, int|string $id): bool
    {
        self::known($name);

        $table = self::table($name);
        if ($table !== null) {
            $id = (string) $id;
            if (!self::isId($name, $id)) {
                return true;
            }
            $database = self::database();
            $query = $database->getQuery(true)
                ->delete($database->quoteName($table))
                ->where($database->quoteName(CartRecord::KEY) . ' = :id')
                ->bind(':id', $id, ParameterType::STRING);
            $database->setQuery($query)->execute();
            self::changed($name);

            return true;
        }

        $database = self::database();
        $id = (int) $id;
        $query = $database->getQuery(true)
            ->delete($database->quoteName(FolderRecord::TABLE))
            ->where($database->quoteName(FolderRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $database->setQuery($query)->execute();
        if ($id > 0) {
            wp_delete_object_term_relationships($id, Taxonomies::TAG);
        }

        FolderFactory::clear();
        Sitemaps::changed();

        return true;
    }

    private static function database(): DatabaseInterface
    {
        return Container::get(DatabaseInterface::class);
    }

    private static function row(DatabaseInterface $database, int $id): ?object
    {
        $query = $database->getQuery(true)
            ->select('*')
            ->from($database->quoteName(FolderRecord::TABLE))
            ->where($database->quoteName(FolderRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return $database->setQuery($query)->loadObject() ?: null;
    }

    /**
     * The table of an image, of a record of a cart, of an order, of a list, of a watermark, of a
     * format, of a format group, of a format set, of a method, of an order status, of an email
     * template or of an S3 account; null for the event and for a name which is no record.
     */
    private static function table(string $name): ?string
    {
        return FileRecord::table($name) ?? CartRecord::table($name) ?? OrderRecord::table($name) ?? EntryRecord::table($name)
            ?? WatermarkRecord::table($name) ?? FormatRecord::table($name) ?? FormatGroupRecord::table($name)
            ?? FormatSetRecord::table($name) ?? MethodRecord::table($name) ?? OrderStatusRecord::table($name)
            ?? EmailTemplateRecord::table($name) ?? self::s3AccountTable($name) ?? self::flickrAccountTable($name) ?? PromotionRecord::table($name);
    }

    /**
     * The table of an S3 account, where the plugin has the S3 accounts: the free zip leaves them
     * out (build-manifest.json, "leaveOut"), and there the record is refused as any unknown one.
     */
    private static function s3AccountTable(string $name): ?string
    {
        return class_exists(S3AccountRecord::class) ? S3AccountRecord::table($name) : null;
    }

    /** The table of a Flickr account, where the plugin has the class: the free zip leaves Flickr out. */
    private static function flickrAccountTable(string $name): ?string
    {
        return class_exists(FlickrAccountRecord::class) ? FlickrAccountRecord::table($name) : null;
    }

    /** Whether the database counts the id of the record, rather than who makes it. */
    private static function counted(string $name): bool
    {
        if (CartRecord::table($name) !== null) {
            return CartRecord::counted($name);
        }
        if (OrderRecord::table($name) !== null) {
            return OrderRecord::counted($name);
        }

        return true;
    }

    /** Whether a text can be the id of a row of the record, by the rules of the record. */
    private static function isId(string $name, string $id): bool
    {
        if (CartRecord::table($name) !== null) {
            return CartRecord::isId($name, $id);
        }
        if (OrderRecord::table($name) !== null) {
            return OrderRecord::isId($name, $id);
        }
        if (FileRecord::table($name) !== null) {
            return FileRecord::isId($id);
        }
        if (WatermarkRecord::table($name) !== null) {
            return WatermarkRecord::isId($id);
        }
        if (FormatRecord::table($name) !== null) {
            return FormatRecord::isId($id);
        }
        if (FormatGroupRecord::table($name) !== null) {
            return FormatGroupRecord::isId($id);
        }
        if (FormatSetRecord::table($name) !== null) {
            return FormatSetRecord::isId($id);
        }
        if (MethodRecord::table($name) !== null) {
            return MethodRecord::isId($id);
        }
        if (OrderStatusRecord::table($name) !== null) {
            return OrderStatusRecord::isId($id);
        }
        if (EmailTemplateRecord::table($name) !== null) {
            return EmailTemplateRecord::isId($id);
        }
        if (self::s3AccountTable($name) !== null) {
            return S3AccountRecord::isId($id);
        }
        if (self::flickrAccountTable($name) !== null) {
            return FlickrAccountRecord::isId($id);
        }
        if (PromotionRecord::table($name) !== null) {
            return PromotionRecord::isId($id);
        }

        return EntryRecord::isId($id);
    }

    /**
     * The row of a record by its id, which is bound as the text it is: an id which cannot be one
     * of the record names no row.
     */
    private static function rowOfAKind(DatabaseInterface $database, string $name, string $id): ?object
    {
        if (!self::isId($name, $id)) {
            return null;
        }
        $query = $database->getQuery(true)
            ->select('*')
            ->from($database->quoteName((string) self::table($name)))
            ->where($database->quoteName(CartRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::STRING);

        return $database->setQuery($query)->loadObject() ?: null;
    }

    private static function known(string $name): void
    {
        if ($name !== self::EVENT && self::table($name) === null) {
            throw new \RuntimeException('Event Gallery for WordPress has no record ' . esc_html($name) . '.');
        }
    }
}
