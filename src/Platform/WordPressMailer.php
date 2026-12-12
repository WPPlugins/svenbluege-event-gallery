<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Mail\Address;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\MailNotSentException;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Message;
use Svenbluege\Component\Eventgallery\Site\Library\Port\MailerInterface;

defined('ABSPATH') || exit;

/**
 * The mails on WordPress: wp_mail(), so that a mail goes out the way the site sends its mails -
 * through the SMTP plugin it uses, from the sender it or the site set (wp_mail_from) when the
 * message names none.
 *
 * Everything a mail of the application needs and the arguments of wp_mail() cannot say is set
 * for this one mail only: the content type is a header of the mail (and no filter, which would
 * change every mail of the site), and the text part, the pictures inside the mail and the bytes
 * of an attachment are handed to PHPMailer in `phpmailer_init` while this mail is sent. A file
 * attachment is a path, as wp_mail() takes it, under the name the recipient sees. The reason of a
 * failure is escaped: it may be printed, and it names what a visitor typed.
 */
final class WordPressMailer implements MailerInterface
{
    public function send(Message $message): void
    {
        $headers = ['Content-Type: text/html; charset=UTF-8'];
        if ($message->from !== null) {
            $headers[] = 'From: ' . self::header($message->from);
        }
        foreach (['Reply-To' => $message->replyTo, 'Cc' => $message->cc, 'Bcc' => $message->bcc] as $name => $addresses) {
            foreach ($addresses as $address) {
                $headers[] = $name . ': ' . self::header($address);
            }
        }

        $files = [];
        foreach ($message->attachments as $attachment) {
            if (!$attachment->isInline() && $attachment->path !== null) {
                // the key is the name the recipient sees
                $files[$attachment->name] = $attachment->path;
            }
        }

        $prepare = static function ($phpmailer) use ($message): void {
            $phpmailer->AltBody = $message->text;
            foreach ($message->attachments as $attachment) {
                if ($attachment->isInline() && $attachment->data !== null) {
                    $phpmailer->addStringEmbeddedImage($attachment->data, $attachment->cid, $attachment->name, 'base64', $attachment->mime);
                } elseif ($attachment->isInline()) {
                    $phpmailer->addEmbeddedImage($attachment->path, $attachment->cid, $attachment->name, 'base64', $attachment->mime);
                } elseif ($attachment->data !== null) {
                    $phpmailer->addStringAttachment($attachment->data, $attachment->name, 'base64', $attachment->mime);
                }
            }
        };

        $reason = '';
        $failed = static function ($error) use (&$reason): void {
            $reason = $error instanceof \WP_Error ? $error->get_error_message() : '';
        };

        add_action('phpmailer_init', $prepare);
        add_action('wp_mail_failed', $failed);
        try {
            $sent = wp_mail(array_map(static fn (Address $address): string => self::header($address), $message->to), $message->subject, $message->html, $headers, $files);
        } catch (\Throwable $e) {
            throw new MailNotSentException(esc_html($e->getMessage()));
        } finally {
            remove_action('phpmailer_init', $prepare);
            remove_action('wp_mail_failed', $failed);
        }

        // A plugin may stop a mail (pre_wp_mail) without a reason.
        if (!$sent) {
            throw new MailNotSentException(esc_html($reason));
        }
    }

    /**
     * An address as wp_mail() reads it from a header, `Name <address>`. wp_mail() splits a
     * header at line breaks and its addresses at commas and reads the name up to `<`, and a name
     * may come from a visitor (the sender of a shared image): what would split it is taken out.
     */
    private static function header(Address $address): string
    {
        $email = (string) preg_replace('/[\r\n,<>"\s]+/', '', $address->email);
        $name = trim((string) preg_replace('/[\r\n,<>"]+/', ' ', $address->name));

        return $name === '' ? $email : $name . ' <' . $email . '>';
    }
}
