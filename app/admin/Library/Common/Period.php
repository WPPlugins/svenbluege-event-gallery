<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The period of a backend filter - the download log, the sales statistics - as bounds of a UTC
 * column, the end excluded. Days, months and years begin at midnight in the time zone of the user
 * as the visitor port names it (Joomla: the user's *Time Zone*, else the site's; WordPress: the
 * time zone of the site), so "today" in Berlin begins at 23:00 or 22:00 UTC of
 * the day before, and a month which crosses the change to summer time ends an hour earlier in UTC.
 *
 * The periods:
 * - '' or 'all': no bounds
 * - 'today', '7d', '30d': today, the last 7 or 30 days including today
 * - '12m': the current month and the eleven before, whole months
 * - 'month': a month of a year (the current ones by default)
 * - 'year': a year (the current one by default), 'lastyear': the year before the current one
 * - 'range': from a day to a day, both included; a day which does not exist is no bound
 *
 * See documentation_internal/concepts/download-log.md, "The period".
 */
class Period
{
    /**
     * The time zone of the visitor port (Joomla: the user's, else the site's; WordPress: the
     * site's), else UTC.
     */
    public static function zone(): \DateTimeZone
    {
        try {
            return Container::identity()->current()->timezone();
        } catch (\Exception $e) {
            return new \DateTimeZone('UTC');
        }
    }

    /**
     * @param string $period one of the periods above
     * @param array{year?: int|string, month?: int|string, from?: string, to?: string} $choice
     * @param int|null $now for tests: the moment "now" is
     * @param \DateTimeZone|null $zone for tests: the time zone of the user
     *
     * @return array{0: \DateTimeImmutable|null, 1: \DateTimeImmutable|null} the bounds in the time zone of the user
     */
    public static function range(string $period, array $choice = [], ?int $now = null, ?\DateTimeZone $zone = null): array
    {
        $zone = $zone ?? self::zone();
        $today = (new \DateTimeImmutable('@' . ($now ?? time())))->setTimezone($zone)->setTime(0, 0);
        $year = (int)($choice['year'] ?? 0) ?: (int)$today->format('Y');

        switch ($period) {
            case 'today':
                return [$today, null];
            case '7d':
                return [$today->modify('-6 days'), null];
            case '30d':
                return [$today->modify('-29 days'), null];
            case '12m':
                return [$today->modify('first day of this month')->modify('-11 months'), null];
            case 'month':
                $month = min(12, max(1, (int)($choice['month'] ?? 0) ?: (int)$today->format('n')));
                $start = $today->setDate($year, $month, 1);
                return [$start, $start->modify('+1 month')];
            case 'year':
                $start = $today->setDate($year, 1, 1);
                return [$start, $start->modify('+1 year')];
            case 'lastyear':
                $start = $today->setDate((int)$today->format('Y') - 1, 1, 1);
                return [$start, $start->modify('+1 year')];
            case 'range':
                $from = self::day((string)($choice['from'] ?? ''), $zone);
                $to = self::day((string)($choice['to'] ?? ''), $zone);
                return [$from, $to !== null ? $to->modify('+1 day') : null];
        }

        return [null, null];
    }

    /**
     * The bounds of range() as UTC strings for a query.
     *
     * @return array{0: string|null, 1: string|null}
     */
    public static function bounds(string $period, array $choice = [], ?int $now = null, ?\DateTimeZone $zone = null): array
    {
        [$from, $to] = self::range($period, $choice, $now, $zone);

        return [self::utc($from), self::utc($to)];
    }

    public static function utc(?\DateTimeImmutable $moment): ?string
    {
        return $moment !== null ? $moment->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s') : null;
    }

    private static function day(string $value, \DateTimeZone $zone): ?\DateTimeImmutable
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim($value), $match) || !checkdate((int)$match[2], (int)$match[3], (int)$match[1])) {
            return null;
        }

        return new \DateTimeImmutable($match[1] . '-' . $match[2] . '-' . $match[3] . ' 00:00:00', $zone);
    }
}
