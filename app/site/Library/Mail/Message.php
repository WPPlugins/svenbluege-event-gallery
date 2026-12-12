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
 * One mail as the application writes it, which the mailer of the platform sends
 * (Port\MailerInterface): rendered already, with its HTML and the same mail as text.
 */
final class Message
{
    /**
     * @param Address[]    $to
     * @param Address[]    $cc
     * @param Address[]    $bcc
     * @param Address[]    $replyTo
     * @param Address|null $from        null: the sender the site configured for its mails
     * @param Attachment[] $attachments
     */
    public function __construct(
        public readonly string $subject,
        public readonly string $html,
        public readonly string $text,
        public readonly array $to = [],
        public readonly array $cc = [],
        public readonly array $bcc = [],
        public readonly array $replyTo = [],
        public readonly ?Address $from = null,
        public readonly array $attachments = []
    ) {
    }

    /**
     * The same mail to other people: the copy to the admins of a mail to a buyer.
     *
     * @param Address[] $to
     * @param Address[] $replyTo
     */
    public function to(array $to, array $replyTo): self
    {
        return new self($this->subject, $this->html, $this->text, $to, [], [], $replyTo, $this->from, $this->attachments);
    }
}
