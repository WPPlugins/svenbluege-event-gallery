<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Mail;

defined('ABSPATH') || exit;

/**
 * A mail the mailer of the platform could not send. The message is the mailer's reason, which
 * may name a recipient; whoever logs it takes the addresses out.
 */
final class MailNotSentException extends \RuntimeException
{
    public function __construct(string $reason, private readonly bool $switchedOffBySite = false, ?\Throwable $previous = null)
    {
        parent::__construct(trim($reason) === '' ? 'the mailer gave no reason' : $reason, 0, $previous);
    }

    /**
     * True when the site decided to send no mail (Joomla: *Send Mail: No*). That is no error of
     * the mail, and the order log keeps it as a warning.
     */
    public function switchedOffBySite(): bool
    {
        return $this->switchedOffBySite;
    }
}
