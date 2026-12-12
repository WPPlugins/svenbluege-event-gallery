<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;

defined('ABSPATH') || exit;

/**
 * Rate limit for the forms a visitor may use without a login and which can be guessed or used up: the event
 * passwords, the order tracking form, the promotion codes of the cart (PromotionManager::applyCode())
 * and the mails of the image by mail (Share\ShareMail). Every one of them hands out something worth
 * having, and none of them can ask the visitor to log in first.
 *
 * We count the failed attempts per IP address in the database, which holds whatever the visitor
 * brings back: a bot throws away its cookies, so nothing the visitor carries could count them
 * (decisions/visitor-state.md).
 *
 * The IP address itself is never stored, and this class never sees it: the visitor state port
 * hands out a keyed hash of it (originKey()), so the table tells us that somebody tried too
 * often without telling us who that was.
 *
 * Every caller passes a context. The context separates the budgets - somebody guessing order
 * numbers must not lock the visitor of a protected gallery out of it - and it goes into the hash,
 * so the rows of one context cannot even be told apart from the rows of another. That keeps the
 * table as uninformative as it was when it only held password attempts.
 *
 * A request counts in up to two scopes, each with a budget and a row of its own: its origin
 * (originKey(): the IP address, an IPv6 address by its /64) and the /48 of an IPv6 address
 * (networkKey(), NETWORK_FACTOR times the budget of an origin). One scope at its limit refuses
 * the attempt. There is no budget of the whole site: many addresses together would lock every
 * visitor out (concepts/attempt-limits.md).
 *
 * A caller reserves an attempt before it compares anything and gives it back when the guess turned
 * out to be right:
 *
 *     if (!AttemptLimit::reserveAttempt($context, $max)) {
 *         return false;
 *     }
 *     if (hash_equals($secret, $guess)) {
 *         AttemptLimit::releaseAttempt($context);
 *         return true;
 *     }
 *     return false;
 *
 * Reserving first is what makes the limit hold. Counting the attempt afterwards looks equivalent
 * but is not: between reading the counter and writing the failure there is a window, and requests
 * which arrive together all read a counter below the limit and all get a comparison. Somebody
 * sending two hundred requests at once would get two hundred guesses out of a budget of ten. By
 * writing the row first, every one of those requests counts the rows of the others and all but the
 * first few are refused.
 *
 * @see PasswordAttemptLimit for the event passwords
 */
class AttemptLimit
{
    /**
     * How many times the budget of an origin the /48 network of an IPv6 address gets: room for a
     * few people of one customer, and no fresh budget for each of his 65536 networks of 64 bits.
     */
    public const NETWORK_FACTOR = 4;

    /**
     * The rows reserveAttempt() wrote for this request, per context (one per scope, none when it
     * wrote none), so releaseAttempt() can take them back again. A request reserves at most once
     * per context.
     *
     * @var array<string, int[]>
     */
    private static $reservations = array();

    /**
     * @param string $context the name of the form which is being protected, for example 'password'
     * @param int $maxAttemptsPerHour the budget of one origin
     * @param bool $refuseWithoutTable true: a table which cannot be read counts as a used up budget
     * @return bool true if the visitor used up the allowed attempts and has to wait
     */
    public static function isBlocked($context, $maxAttemptsPerHour, $refuseWithoutTable = false)
    {
        $scopes = self::scopes($context, $maxAttemptsPerHour);

        try {
            return self::reached($scopes, 0);
        } catch (\Exception $e) {
            self::warn('AttemptLimit: could not read the failed attempts: ' . $e->getMessage());

            return (bool) $refuseWithoutTable;
        }
    }

    /**
     * Takes one attempt off the budget of the current visitor. Call this before comparing the
     * password, the order number or whatever else is being guessed, and call releaseAttempt() when
     * the comparison says the visitor got it right.
     *
     * @param string $context
     * @param int $maxAttemptsPerHour the budget of one origin
     * @param bool $refuseWithoutTable true: refuse when the table cannot be read or written. A
     *                                 form which guards a secret refuses; a form of the shop lets
     *                                 the buyer pass (concepts/attempt-limits.md)
     * @return bool false if the visitor has no attempts left and nothing should be compared
     */
    public static function reserveAttempt($context, $maxAttemptsPerHour, $refuseWithoutTable = false)
    {
        $scopes = self::scopes($context, $maxAttemptsPerHour);

        if ($scopes === []) {
            // a state which counts nothing: nothing to reserve, and nothing to refuse
            return true;
        }

        /**
         * A visitor who is already out of attempts is turned away without writing anything.
         * Without this a bot would add a row for every single request it sends. The count after
         * the insert below is what the limit actually rests on - this one only keeps the table
         * from growing.
         */
        try {
            $full = self::reached($scopes, 0);
        } catch (\Exception $e) {
            self::warn('AttemptLimit: could not read the failed attempts: ' . $e->getMessage());
            if ($refuseWithoutTable) {
                return false;
            }
            $full = false;
        }
        if ($full) {
            return false;
        }

        self::$reservations[$context] = [];

        try {
            $db = Container::get(DatabaseInterface::class);
            $now = self::sqlDate($db, 'now');

            foreach (array_keys($scopes) as $key) {
                self::$reservations[$context][] = self::insertRow($db, $key, $now);
            }

            self::deleteExpiredAttempts($db);

            // Our own rows are part of this count, which is why a scope is full above its maximum
            // rather than at it. Requests which arrive at the same time see each other here.
            if (!self::reached($scopes, 1)) {
                return true;
            }

            /**
             * Requests which arrived together pushed us past the limit. Nothing was compared, so the
             * attempt is handed back: keeping it would let a burst of refused requests lock the
             * address out for an hour with attempts nobody ever got to use, which would be rough on
             * everybody sharing one address behind a company gateway.
             */
            self::releaseAttempt($context);

            return false;
        } catch (\Exception $e) {
            self::warn('AttemptLimit: could not store an attempt: ' . $e->getMessage());
            if (!$refuseWithoutTable) {
                // A buyer must not fail at our table: the log says what happened.
                return true;
            }
            // the rows written before the fault
            self::releaseAttempt($context);

            return false;
        }
    }

    /**
     * Gives back the attempt reserveAttempt() took, because the visitor got it right after all.
     * Only the attempt of this request is returned - earlier failures stay where they are.
     *
     * @param string $context
     */
    public static function releaseAttempt($context)
    {
        if (!array_key_exists($context, self::$reservations)) {
            return;
        }

        $attemptIds = self::$reservations[$context];
        unset(self::$reservations[$context]);

        try {
            $db = Container::get(DatabaseInterface::class);

            foreach ($attemptIds as $attemptId) {
                self::deleteRow($db, $attemptId);
            }
        } catch (\Exception $e) {
            // Not being able to give the attempt back only costs this visitor one of theirs.
            self::warn('AttemptLimit: could not release an attempt: ' . $e->getMessage());
        }
    }

    /**
     * Whether the origin of the request does this for the first time within the hour - a view of
     * one image -, and writes it down when it does. For a counter, not a guard: no network, the
     * row is never given back, and a table which fails answers true (the log says so).
     *
     * @param string $context what is counted once, for example 'view:' and the id of the image
     * @return bool true when it counts
     */
    public static function countOnce($context)
    {
        $key = Container::visitorState()->originKey((string) $context);
        if ($key === null) {
            return true;
        }

        try {
            if (self::countAttempts($key) > 0) {
                return false;
            }

            $db = Container::get(DatabaseInterface::class);
            self::insertRow($db, $key, self::sqlDate($db, 'now'));
            self::deleteExpiredAttempts($db);
        } catch (\Exception $e) {
            self::warn('AttemptLimit: could not count once: ' . $e->getMessage());
        }

        return true;
    }

    /**
     * Whether the table of the attempts can be used, for the system check: writes a row under a
     * key no origin has, counts it and deletes it again.
     *
     * @return string|null null when all three work; else what went wrong
     */
    public static function tableFault()
    {
        $key = hash('sha256', 'system check');

        try {
            $db = Container::get(DatabaseInterface::class);
            $id = self::insertRow($db, $key, self::sqlDate($db, 'now'));
            $found = self::countAttempts($key);
            self::deleteRow($db, $id);

            return $found > 0 ? null : 'The row which was written could not be read';
        } catch (\Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * @param \Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver $db
     * @param string $key the key of a scope
     * @param string $now the moment, as sqlDate() writes it
     * @return int the id of the row
     */
    private static function insertRow($db, $key, $now)
    {
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__eventgallery_passwordattempt'))
            ->columns([$db->quoteName('iphash'), $db->quoteName('created')])
            ->values(':iphash, :created')
            ->bind(':iphash', $key)
            ->bind(':created', $now);

        $db->setQuery($query);
        $db->execute();

        return (int)$db->insertid();
    }

    /**
     * @param \Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver $db
     * @param int $id
     */
    private static function deleteRow($db, $id)
    {
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__eventgallery_passwordattempt'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $db->setQuery($query);
        $db->execute();
    }

    /**
     * The scopes a request of the visitor counts in, each key with its budget: the origin and the
     * network of 48 bits of an IPv6 address. We never
     * store the IP address, and we never get to see it: the platform hands out keyed hashes of it
     * (Port\VisitorStateInterface::originKey(), networkKey()).
     *
     * @param string $context
     * @param int $maxAttemptsPerHour
     * @return array<string, int> empty for a state which counts nothing
     */
    private static function scopes($context, $maxAttemptsPerHour)
    {
        $state = Container::visitorState();
        $origin = $state->originKey((string) $context);
        if ($origin === null) {
            return [];
        }

        $maxAttempts = self::sanitizeMaxAttempts($maxAttemptsPerHour);
        $scopes = [$origin => $maxAttempts];

        $network = $state->networkKey((string) $context);
        if ($network !== null) {
            $scopes[$network] = $maxAttempts * self::NETWORK_FACTOR;
        }

        return $scopes;
    }

    /**
     * Whether a scope holds at least its budget plus the rows of this request.
     *
     * @param array<string, int> $scopes the keys and their budgets
     * @param int $own the rows this request wrote under each key
     * @return bool
     */
    private static function reached(array $scopes, $own)
    {
        foreach ($scopes as $key => $limit) {
            if (self::countAttempts($key) >= $limit + $own) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $ipHash the key of a scope
     * @return int the number of attempts under the key within the last hour
     * @throws \Exception when the table cannot be read; the caller decides what that means
     */
    private static function countAttempts($ipHash)
    {
        $db = Container::get(DatabaseInterface::class);
        $oldest = self::getOldestRelevantDate($db);

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__eventgallery_passwordattempt'))
            ->where($db->quoteName('iphash') . ' = :iphash')
            ->where($db->quoteName('created') . ' > :oldest')
            ->bind(':iphash', $ipHash)
            ->bind(':oldest', $oldest);

        $db->setQuery($query);

        return (int)$db->loadResult();
    }

    /**
     * Drops everything which left the sliding window. The table is only ever used for the last hour,
     * so there is no reason to keep the rows any longer than that.
     *
     * @param \Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver $db
     */
    private static function deleteExpiredAttempts($db)
    {
        $oldest = self::getOldestRelevantDate($db);

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__eventgallery_passwordattempt'))
            ->where($db->quoteName('created') . ' <= :oldest')
            ->bind(':oldest', $oldest);

        $db->setQuery($query);
        $db->execute();
    }

    /**
     * @param \Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver $db
     * @return string the SQL date one hour ago, the start of our sliding window
     */
    private static function getOldestRelevantDate($db)
    {
        return self::sqlDate($db, 'now -1 hour');
    }

    /**
     * A moment as the column `created` holds it: in UTC, in the date format of the database.
     * Read from the clock every time: a process which lives long counts each attempt at its
     * own moment and moves its window (the date factory of Joomla, which this asked until
     * 2026-10-12, hands out the first "now" of the process again and again).
     *
     * @param \Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver $db
     * @param string $moment 'now', or a moment relative to it
     * @return string
     */
    private static function sqlDate($db, $moment)
    {
        return (new \DateTimeImmutable($moment, new \DateTimeZone('UTC')))->format($db->getDateFormat());
    }

    /**
     * Writes down that the table of the attempts could not be used.
     *
     * @param string $message
     */
    private static function warn($message)
    {
        Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::WARNING, $message);
    }

    /**
     * @param int $maxAttemptsPerHour
     * @return int how many attempts one visitor gets per hour
     */
    private static function sanitizeMaxAttempts($maxAttemptsPerHour)
    {
        $maxAttempts = (int)$maxAttemptsPerHour;

        // a limit of zero or less would lock out everybody, including the visitor who gets it right.
        return $maxAttempts > 0 ? $maxAttempts : 10;
    }
}
