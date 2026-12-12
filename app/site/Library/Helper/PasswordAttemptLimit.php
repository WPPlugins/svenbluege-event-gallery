<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Helper;

defined('ABSPATH') || exit;

/**
 * Rate limit for every place a visitor may enter an event password: the password page of a single
 * event and the Event Access landing page, which compares the password against every event at once.
 * Both share one budget, so an attacker does not get a fresh set of attempts per entry point.
 *
 * Without a table of the attempts which can be read and written no password is compared: a
 * broken table must not open the events to unlimited guessing. Who unlocked an event keeps it.
 *
 * The counting itself lives in AttemptLimit, which the order tracking form uses as well. This class
 * only pins the context and the configured limit, so the callers do not have to repeat either.
 *
 * @see AttemptLimit for how the attempts are counted and why the IP address is hashed
 */
class PasswordAttemptLimit
{
    /**
     * The name under which the attempts of the password forms are counted.
     */
    const CONTEXT = 'password';

    /**
     * Only meant for telling the visitor what is going on. Use reserveAttempt() to decide whether a
     * password may be compared.
     *
     * @return bool true if the visitor used up the allowed attempts and has to wait
     */
    public static function isBlocked()
    {
        return AttemptLimit::isBlocked(self::CONTEXT, COM_EVENTGALLERY_MAX_PASSWORD_ATTEMPTS_PER_HOUR, true);
    }

    /**
     * Takes one attempt off the budget. Call this before comparing a password.
     *
     * @return bool false if the visitor has no attempts left
     */
    public static function reserveAttempt()
    {
        return AttemptLimit::reserveAttempt(self::CONTEXT, COM_EVENTGALLERY_MAX_PASSWORD_ATTEMPTS_PER_HOUR, true);
    }

    /**
     * Gives the attempt back, because the password was right.
     */
    public static function releaseAttempt()
    {
        AttemptLimit::releaseAttempt(self::CONTEXT);
    }
}
