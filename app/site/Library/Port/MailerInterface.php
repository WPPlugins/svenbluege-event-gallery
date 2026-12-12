<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

use Svenbluege\Component\Eventgallery\Site\Library\Mail\MailNotSentException;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Message;

defined('ABSPATH') || exit;

/**
 * Sends a mail the application rendered, the way the site sends its mails: on Joomla the mailer
 * of the global configuration (Platform\Joomla\JoomlaMailer), on WordPress wp_mail(), and with it
 * whatever an SMTP plugin of the site does (Platform\WordPressMailer).
 *
 * The application decides what a mail says and to whom it goes (Manager\EmailTemplateManager);
 * the platform decides how it leaves the server and who it comes from when the message names
 * no sender.
 */
interface MailerInterface
{
    /**
     * Sends the mail as one mail to all its recipients.
     *
     * @throws MailNotSentException whatever kept the mail from going out, with the reason of the
     *                              mailer. A platform throws nothing else
     */
    public function send(Message $message): void;
}
