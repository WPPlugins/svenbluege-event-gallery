<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Salesstatistics;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Administrator\Library\Backend\ListDefinition;
use Svenbluege\Component\Eventgallery\Administrator\Library\Common\Period;
use Svenbluege\Component\Eventgallery\Administrator\Library\Event\EventListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\File\FileListData;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderStatusFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;

defined('ABSPATH') || exit;

/**
 * The sales statistics of one period, on every platform: every card of the page
 * (tmpl/salesstatistics/default.php) and the answer of the dialog "Sold images". Joomla's
 * Model\SalesstatisticsModel keeps the period and the sort in its user state and asks this class;
 * the WordPress plugin hands the words of its address. See
 * documentation_internal/concepts/sales-statistics.md.
 *
 * - **The period**: this year (default, also for a period nobody knows), last year, the last 12
 *   months, all time or from - to, in the time zone of the user (Common\Period), for the creation
 *   date of an order (UTC).
 * - **Paid** is the payment status Paid (OrderStatus::TYPE_PAYMENT_PAID); revenue is the total of
 *   an order (with VAT, shipping and surcharges), the sales of a format, an event or an image are
 *   the prices of their line items.
 * - **The events** with sales are a list: sorted by revenue, date or name, then paged.
 */
final class SalesStatistics
{
    public const PERIODS = ['year', 'lastyear', '12m', 'all', 'range'];

    public const DEFAULT_PERIOD = 'year';

    /** The columns the event list may sort by; anything else falls back to the revenue. */
    public const SORT_COLUMNS = ['revenue', 'date', 'name'];

    public const FILTERS = ['period', 'from', 'to'];

    /** A trend of more months than this counts per year. */
    public const MONTHS_PER_MONTH_TREND = 24;

    /** The width the page asks for; the cells show the thumbnails at 64 x 48 and 48 x 36. */
    public const THUMB_WIDTH = 104;

    public const TOP_FILES = 10;

    /** The best sellers shown at once; the others behind "Show places 6 to 10". */
    public const TOP_FILES_OPEN = 5;

    public const RECENT_ORDERS = 5;

    private readonly string $period;

    /**
     * @param object|null $db     the database; null for the one of the container
     * @param string      $period one of PERIODS; anything else is this year
     * @param string      $from   the first day of the period "range", Y-m-d
     * @param string      $to     the last day of the period "range", Y-m-d
     * @param int|null    $now    for tests: the moment "now" is
     */
    public function __construct(
        private readonly ?object $db,
        string $period,
        private readonly string $from = '',
        private readonly string $to = '',
        private readonly ?int $now = null
    ) {
        $this->period = \in_array($period, self::PERIODS, true) ? $period : self::DEFAULT_PERIOD;
    }

    /**
     * What the list of the events says about itself: the period, its days and the sort - by
     * revenue, the highest first, without a choice.
     */
    public static function definition(): ListDefinition
    {
        return new ListDefinition('salesstatistics', self::FILTERS, self::SORT_COLUMNS, 'revenue', 'DESC');
    }

    public function period(): string
    {
        return $this->period;
    }

    /**
     * The period in the time zone of the user; "all time" has no bounds.
     *
     * @return array{0: \DateTimeImmutable|null, 1: \DateTimeImmutable|null}
     */
    public function periodRange(): array
    {
        return Period::range($this->period === 'all' ? '' : $this->period, [
            'from' => $this->from,
            'to' => $this->to,
        ], $this->now());
    }

    /**
     * The words of the period, as the dialog "Sold images" asks the platform for the images of an
     * event: the period, and its days for "range".
     *
     * @return array<string, string>
     */
    public function words(): array
    {
        return $this->period === 'range' ? ['period' => $this->period, 'from' => $this->from, 'to' => $this->to] : ['period' => $this->period];
    }

    private function now(): int
    {
        return $this->now ?: time();
    }

    private function database(): object
    {
        return $this->db ?? Container::get(DatabaseInterface::class);
    }

    /**
     * Restricts the query to the orders of the period (the column holds UTC).
     */
    private function inPeriod(QueryInterface $query, string $column = 'o.created'): QueryInterface
    {
        $db = $this->database();
        [$from, $to] = $this->periodRange();
        if ($from !== null) {
            $query->where($db->quoteName($column) . ' >= ' . $db->quote(Period::utc($from)));
        }
        if ($to !== null) {
            $query->where($db->quoteName($column) . ' < ' . $db->quote(Period::utc($to)));
        }

        return $query;
    }

    private function paid(QueryInterface $query): QueryInterface
    {
        return $query->where($this->database()->quoteName('o.paymentstatusid') . ' = ' . (int)OrderStatus::TYPE_PAYMENT_PAID);
    }

    /**
     * The line items of the paid orders of the period.
     */
    private function soldLineItems(): QueryInterface
    {
        $db = $this->database();
        $query = $db->getQuery(true)
            ->from($db->quoteName('#__eventgallery_imagelineitem', 'ili'))
            ->join('INNER', $db->quoteName('#__eventgallery_order', 'o'), $db->quoteName('o.id') . ' = ' . $db->quoteName('ili.lineitemcontainerid'));

        return $this->inPeriod($this->paid($query));
    }

    /**
     * The events with sales in the period: folder, folderid and folderdate while the event
     * exists, orderCount, quantitySold, totalRevenue. Sorted by the date or the revenue; by the
     * name in events().
     *
     * @param string $ordering  revenue, date or name; anything else is the revenue
     * @param string $direction ASC; anything else is DESC
     */
    public function eventsQuery(string $ordering, string $direction): QueryInterface
    {
        $db = $this->database();
        $query = $this->soldLineItems()
            ->select($db->quoteName('ili.folder'))
            ->select($db->quoteName('f.id', 'folderid'))
            ->select($db->quoteName('f.date', 'folderdate'))
            ->select('COUNT(DISTINCT ' . $db->quoteName('o.id') . ') AS ' . $db->quoteName('orderCount'))
            ->select('SUM(' . $db->quoteName('ili.quantity') . ') AS ' . $db->quoteName('quantitySold'))
            ->select('COALESCE(SUM(' . $db->quoteName('ili.price') . '), 0) AS ' . $db->quoteName('totalRevenue'))
            ->join('LEFT', $db->quoteName('#__eventgallery_folder', 'f'), $db->quoteName('f.folder') . ' = ' . $db->quoteName('ili.folder'))
            ->group([$db->quoteName('ili.folder'), $db->quoteName('f.id'), $db->quoteName('f.date')]);

        $direction = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';
        switch ($ordering) {
            case 'date':
                $query->order($db->quoteName('f.date') . ' ' . $direction);
                break;
            case 'name':
                // sorted by the title in events()
                break;
            default:
                $query->order($db->quoteName('totalRevenue') . ' ' . $direction);
        }

        return $query->order($db->quoteName('ili.folder') . ' ASC');
    }

    /**
     * A page of the events with sales. Every event gets its title in the language of the backend
     * (the folder name while the event is gone); sorted by name, the list sorts by that title and
     * pages afterwards.
     *
     * @param string $ordering  as eventsQuery()
     * @param string $direction as eventsQuery(); by name DESC reverses, anything else is ASC
     * @param int    $start     the first row, counted from 0
     * @param int    $limit     the page size; 0 is every row
     *
     * @return object[]
     */
    public function events(string $ordering, string $direction, int $start = 0, int $limit = 0): array
    {
        $byName = $ordering === 'name';
        $rows = $this->database()->setQuery($this->eventsQuery($ordering, $direction), $byName ? 0 : $start, $byName ? 0 : $limit)->loadObjectList();

        foreach ($rows as $row) {
            $row->title = !empty($row->folderid) ? EventListData::titleOf((string)$row->folder) : (string)$row->folder;
        }

        if ($byName) {
            usort($rows, static fn($a, $b) => strnatcasecmp($a->title, $b->title) ?: strcmp($a->folder, $b->folder));
            if (strtoupper($direction) === 'DESC') {
                $rows = array_reverse($rows);
            }
            $rows = array_slice($rows, $start, $limit > 0 ? $limit : null);
        }

        return $rows;
    }

    /** The number of the events with sales in the period: the rows of every page of events(). */
    public function eventCount(): int
    {
        $db = $this->database();

        return (int)$db->setQuery($this->soldLineItems()->select('COUNT(DISTINCT ' . $db->quoteName('ili.folder') . ')'))->loadResult();
    }

    /**
     * The key metrics of the period: paidOrders, revenue, average, items; unpaidOrders and
     * unpaidValue - not paid yet, refused and canceled orders left out -; allOrders and allValue.
     */
    public function summary(): object
    {
        $db = $this->database();
        $paid = $db->quoteName('o.paymentstatusid') . ' = ' . (int)OrderStatus::TYPE_PAYMENT_PAID;
        $unpaid = 'COALESCE(' . $db->quoteName('o.paymentstatusid') . ', 0) <> ' . (int)OrderStatus::TYPE_PAYMENT_PAID
            . ' AND COALESCE(' . $db->quoteName('o.orderstatusid') . ', 0) NOT IN (' . (int)OrderStatus::TYPE_ORDER_REFUSED . ', ' . (int)OrderStatus::TYPE_ORDER_CANCELED . ')';
        $total = $db->quoteName('o.total');

        $query = $this->inPeriod($db->getQuery(true)
            ->select('COUNT(1) AS ' . $db->quoteName('allOrders'))
            ->select('COALESCE(SUM(' . $total . '), 0) AS ' . $db->quoteName('allValue'))
            ->select('COALESCE(SUM(CASE WHEN ' . $paid . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName('paidOrders'))
            ->select('COALESCE(SUM(CASE WHEN ' . $paid . ' THEN ' . $total . ' ELSE 0 END), 0) AS ' . $db->quoteName('revenue'))
            ->select('COALESCE(SUM(CASE WHEN ' . $unpaid . ' THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName('unpaidOrders'))
            ->select('COALESCE(SUM(CASE WHEN ' . $unpaid . ' THEN ' . $total . ' ELSE 0 END), 0) AS ' . $db->quoteName('unpaidValue'))
            ->from($db->quoteName('#__eventgallery_order', 'o')));
        $summary = $db->setQuery($query)->loadObject();

        $items = $this->soldLineItems()->select('COALESCE(SUM(' . $db->quoteName('ili.quantity') . '), 0)');

        return (object)[
            'paidOrders' => (int)$summary->paidOrders,
            'revenue' => (float)$summary->revenue,
            'average' => (int)$summary->paidOrders > 0 ? (float)$summary->revenue / (int)$summary->paidOrders : 0.0,
            'items' => (int)$db->setQuery($items)->loadResult(),
            'unpaidOrders' => (int)$summary->unpaidOrders,
            'unpaidValue' => (float)$summary->unpaidValue,
            'allOrders' => (int)$summary->allOrders,
            'allValue' => (float)$summary->allValue,
        ];
    }

    /**
     * The creation date of the first order (UTC), for "since" of all time; null without orders.
     */
    public function firstOrderDate(): ?string
    {
        $db = $this->database();
        $first = $db->setQuery($db->getQuery(true)
            ->select('MIN(' . $db->quoteName('created') . ')')
            ->from($db->quoteName('#__eventgallery_order')))->loadResult();

        return $first ? (string)$first : null;
    }

    /**
     * The paid orders of the period per month, or per year for all time and for periods of more
     * than MONTHS_PER_MONTH_TREND months, in the time zone of the user. Every month or year of
     * the period is a row, also one without sales - from the start of the period (or the first
     * paid order) to its end or the current one, oldest first. The width of the bar of a row is
     * its revenue in percent of the best row, to one decimal; 0 while nothing was sold.
     *
     * @return array{unit: string, rows: array<int, object{start: \DateTimeImmutable, orders: int, revenue: float, width: float|int}>}
     */
    public function trend(): array
    {
        $db = $this->database();
        $zone = Period::zone();
        [$from, $to] = $this->periodRange();

        $query = $this->inPeriod($this->paid($db->getQuery(true)
            ->select([$db->quoteName('o.created'), $db->quoteName('o.total')])
            ->from($db->quoteName('#__eventgallery_order', 'o'))
            ->order($db->quoteName('o.created') . ' ASC')));
        $orders = $db->setQuery($query)->loadObjectList();

        $now = (new \DateTimeImmutable('@' . $this->now()))->setTimezone($zone);
        $first = null;
        foreach ($orders as $order) {
            if (!empty($order->created)) {
                $first = (new \DateTimeImmutable((string)$order->created, new \DateTimeZone('UTC')))->setTimezone($zone);
                break;
            }
        }

        $start = $from ?? $first;
        if ($start === null) {
            return ['unit' => 'month', 'rows' => []];
        }
        $end = $to !== null && $to <= $now ? $to->modify('-1 second') : $now;

        $months = ((int)$end->format('Y') - (int)$start->format('Y')) * 12 + (int)$end->format('n') - (int)$start->format('n') + 1;
        $unit = $this->period === 'all' || $months > self::MONTHS_PER_MONTH_TREND ? 'year' : 'month';
        $format = $unit === 'year' ? 'Y' : 'Y-m';
        $step = $unit === 'year' ? '+1 year' : '+1 month';

        $rows = [];
        $bucket = $unit === 'year' ? $start->setDate((int)$start->format('Y'), 1, 1)->setTime(0, 0) : $start->modify('first day of this month')->setTime(0, 0);
        while ($bucket <= $end && count($rows) < 1000) {
            $rows[$bucket->format($format)] = (object)['start' => $bucket, 'orders' => 0, 'revenue' => 0.0];
            $bucket = $bucket->modify($step);
        }

        foreach ($orders as $order) {
            if (empty($order->created)) {
                continue;
            }
            $key = (new \DateTimeImmutable((string)$order->created, new \DateTimeZone('UTC')))->setTimezone($zone)->format($format);
            if (isset($rows[$key])) {
                $rows[$key]->orders++;
                $rows[$key]->revenue += (float)$order->total;
            }
        }

        $best = 0.0;
        foreach ($rows as $row) {
            $best = max($best, $row->revenue);
        }
        foreach ($rows as $row) {
            $row->width = $best > 0 ? round($row->revenue / $best * 100, 1) : 0;
        }

        return ['unit' => $unit, 'rows' => array_values($rows)];
    }

    /**
     * The formats sold in the period, by revenue: formatid (null while the format is gone),
     * imagetypeid, name (the display name in the language of the backend), internalName,
     * groupName, isdigital, quantitySold, totalRevenue.
     */
    public function salesByFormat(): array
    {
        $db = $this->database();
        $query = $this->soldLineItems()
            ->select($db->quoteName('ili.imagetypeid'))
            ->select($db->quoteName('it.id', 'formatid'))
            ->select($db->quoteName('it.name', 'internalName'))
            ->select($db->quoteName('it.displayname'))
            ->select($db->quoteName('it.isdigital'))
            ->select($db->quoteName('itg.name', 'groupInternalName'))
            ->select($db->quoteName('itg.displayname', 'groupDisplayname'))
            ->select('SUM(' . $db->quoteName('ili.quantity') . ') AS ' . $db->quoteName('quantitySold'))
            ->select('COALESCE(SUM(' . $db->quoteName('ili.price') . '), 0) AS ' . $db->quoteName('totalRevenue'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetype', 'it'), $db->quoteName('it.id') . ' = ' . $db->quoteName('ili.imagetypeid'))
            ->join('LEFT', $db->quoteName('#__eventgallery_imagetypegroup', 'itg'), $db->quoteName('itg.id') . ' = ' . $db->quoteName('it.imagetypegroupid'))
            ->group([$db->quoteName('ili.imagetypeid'), $db->quoteName('it.id'), $db->quoteName('it.name'), $db->quoteName('it.displayname'),
                $db->quoteName('it.isdigital'), $db->quoteName('itg.name'), $db->quoteName('itg.displayname')])
            ->order($db->quoteName('totalRevenue') . ' DESC')
            ->order($db->quoteName('quantitySold') . ' DESC');

        $rows = $db->setQuery($query)->loadObjectList();
        foreach ($rows as $row) {
            $row->name = $this->localized($row->displayname) ?: (string)$row->internalName;
            $row->groupName = $this->localized($row->groupDisplayname) ?: (string)$row->groupInternalName;
            $row->quantitySold = (int)$row->quantitySold;
            $row->totalRevenue = (float)$row->totalRevenue;
            unset($row->displayname, $row->groupDisplayname, $row->groupInternalName);
        }

        return $rows;
    }

    /** A localizable text in the language of the backend, without its markup (the text filter of the platform). */
    private function localized(?string $value): string
    {
        return $value === null || $value === '' ? '' : trim(Container::textFilter()->withoutTags((string)(new Localizablestring($value))->get()));
    }

    /**
     * The orders of the period, paid or not, per status of each type - order, payment, shipping -
     * in the order of the order statuses, each with its OrderStatus, the number of orders and
     * their value.
     *
     * @return array<int, array<int, object{status: OrderStatus, orders: int, value: float}>> by type
     */
    public function statusCards(): array
    {
        $db = $this->database();
        $cards = [];
        foreach ([OrderStatus::TYPE_ORDER => 'orderstatusid', OrderStatus::TYPE_PAYMENT => 'paymentstatusid', OrderStatus::TYPE_SHIPPING => 'shippingstatusid'] as $type => $column) {
            $counts = $db->setQuery($this->inPeriod($db->getQuery(true)
                ->select($db->quoteName('o.' . $column, 'statusid'))
                ->select('COUNT(1) AS ' . $db->quoteName('orders'))
                ->select('COALESCE(SUM(' . $db->quoteName('o.total') . '), 0) AS ' . $db->quoteName('value'))
                ->from($db->quoteName('#__eventgallery_order', 'o'))
                ->group($db->quoteName('o.' . $column))))->loadObjectList('statusid');

            $cards[$type] = [];
            foreach (OrderStatusFactory::getInstance()->getOrderStatuses($type) ?? [] as $status) {
                /** @var OrderStatus $status */
                $count = $counts[$status->getId()] ?? null;
                $cards[$type][] = (object)[
                    'status' => $status,
                    'orders' => $count !== null ? (int)$count->orders : 0,
                    'value' => $count !== null ? (float)$count->value : 0.0,
                ];
            }
        }

        return $cards;
    }

    /**
     * The images sold most in the period, by quantity and then revenue: folder, file,
     * original_filename, fileid (null while the image is gone), orderCount, quantitySold,
     * totalRevenue.
     */
    public function topFiles(int $limit = self::TOP_FILES): array
    {
        return $this->fileSales(null, $limit, 'quantity');
    }

    /**
     * The images of an event sold in the period, by revenue - the dialog "Sold images".
     */
    public function fileSalesForFolder(string $folder): array
    {
        return $this->fileSales($folder, 0, 'revenue');
    }

    private function fileSales(?string $folder, int $limit, string $by): array
    {
        $db = $this->database();
        $quantity = 'SUM(' . $db->quoteName('ili.quantity') . ')';
        $revenue = 'COALESCE(SUM(' . $db->quoteName('ili.price') . '), 0)';
        $query = $this->soldLineItems()
            ->select([$db->quoteName('ili.folder'), $db->quoteName('ili.file')])
            ->select('MAX(' . $db->quoteName('ili.original_filename') . ') AS ' . $db->quoteName('original_filename'))
            ->select('MAX(' . $db->quoteName('fi.id') . ') AS ' . $db->quoteName('fileid'))
            ->select('COUNT(DISTINCT ' . $db->quoteName('o.id') . ') AS ' . $db->quoteName('orderCount'))
            ->select($quantity . ' AS ' . $db->quoteName('quantitySold'))
            ->select($revenue . ' AS ' . $db->quoteName('totalRevenue'))
            ->join('LEFT', $db->quoteName('#__eventgallery_file', 'fi'),
                $db->quoteName('fi.folder') . ' = ' . $db->quoteName('ili.folder') . ' AND ' . $db->quoteName('fi.file') . ' = ' . $db->quoteName('ili.file'))
            ->group([$db->quoteName('ili.folder'), $db->quoteName('ili.file')]);

        if ($folder !== null) {
            $query->where($db->quoteName('ili.folder') . ' = :folder')->bind(':folder', $folder);
        }

        if ($by === 'quantity') {
            $query->order($quantity . ' DESC')->order($revenue . ' DESC');
        } else {
            $query->order($revenue . ' DESC')->order($quantity . ' DESC');
        }
        $query->order($db->quoteName('ili.folder') . ' ASC')->order($db->quoteName('ili.file') . ' ASC');

        $rows = $db->setQuery($query, 0, $limit)->loadObjectList();
        foreach ($rows as $row) {
            $row->fileid = $row->fileid !== null ? (int)$row->fileid : null;
            $row->orderCount = (int)$row->orderCount;
            $row->quantitySold = (int)$row->quantitySold;
            $row->totalRevenue = (float)$row->totalRevenue;
        }

        return $rows;
    }

    /**
     * The newest orders of the period, paid or not.
     *
     * @return Order[]
     */
    public function recentOrders(int $limit = self::RECENT_ORDERS): array
    {
        $db = $this->database();
        $ids = $db->setQuery($this->inPeriod($db->getQuery(true)
            ->select($db->quoteName('o.id'))
            ->from($db->quoteName('#__eventgallery_order', 'o'))
            ->order($db->quoteName('o.created') . ' DESC')
            ->order($db->quoteName('o.id') . ' DESC')), 0, $limit)->loadColumn();

        $orders = [];
        foreach ($ids as $id) {
            // the id of an order is text, also one which looks like a number
            $order = OrderFactory::getInstance()->getOrderById((string)$id);
            if ($order !== null) {
                $orders[] = $order;
            }
        }

        return $orders;
    }

    /**
     * The period in words: its first and last day, or "since" the first order for all time - in
     * the language and the time zone of the user (the dates port).
     */
    public function periodText(): string
    {
        [$from, $to] = $this->periodRange();
        $translator = Container::translator();
        $dates = Container::dates();
        $day = static fn(\DateTimeImmutable $moment) => $dates->format((string)Period::utc($moment), 'DATE_FORMAT_LC3');

        if ($from === null) {
            $first = $this->firstOrderDate();
            if ($to === null) {
                return $first !== null ? $translator->t('COM_EVENTGALLERY_SALESSTATISTICS_PERIOD_SINCE', $dates->format($first, 'DATE_FORMAT_LC3'))
                    : $translator->t('COM_EVENTGALLERY_SALESSTATISTICS_PERIOD_ALL');
            }

            return $translator->t('COM_EVENTGALLERY_SALESSTATISTICS_PERIOD_UNTIL', $day($to->modify('-1 day')));
        }

        $now = (new \DateTimeImmutable('@' . $this->now()))->setTimezone(Period::zone());
        $last = $to !== null && $to <= $now ? $to->modify('-1 day') : $now;

        return $translator->t('COM_EVENTGALLERY_SALESSTATISTICS_PERIOD_FROM_TO', $day($from), $day($last));
    }

    /** An amount as the page shows it: in the currency of the shop, as plain text. */
    public static function money(float $amount): string
    {
        return (string)new Money($amount, '');
    }

    /**
     * The event of a row of the list, of a best seller or of the dialog: its title, the number of
     * its images and its date while it exists.
     */
    public static function eventOf(string $folder): ?Folder
    {
        try {
            return FolderFactory::getInstance()->getFolder($folder);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * The name of a sold image: the name it had when it was ordered (the Google Photos file name
     * of such an image), else its file name.
     */
    public static function imageName(object $row): string
    {
        return trim((string)($row->original_filename ?? '')) !== '' ? (string)$row->original_filename : (string)$row->file;
    }

    /**
     * The answer of the dialog "Sold images" of an event: {images: [{name, thumb, link, orders,
     * quantity, revenue}]}, the revenue in words, the link the form of the image while it exists.
     *
     * @return array{images: array<int, array<string, int|string>>}
     */
    public function dialogAnswer(string $folder): array
    {
        $images = [];
        foreach ($this->fileSalesForFolder($folder) as $row) {
            $images[] = [
                'name' => self::imageName($row),
                'thumb' => FileListData::thumbnail((string)$row->folder, (string)$row->file, self::THUMB_WIDTH),
                'link' => $row->fileid !== null ? Container::urlBuilder()->url('index.php?option=com_eventgallery&task=file.edit&id=' . (int)$row->fileid, false) : '',
                'orders' => $row->orderCount,
                'quantity' => $row->quantitySold,
                'revenue' => self::money($row->totalRevenue),
            ];
        }

        return ['images' => $images];
    }
}
