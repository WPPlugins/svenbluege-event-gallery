<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Mail;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\EmailTemplateFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\MailTextConverter;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;

defined('ABSPATH') || exit;

/**
 * The preview and the test mail of the form of an email template, on every platform. Who asks
 * checks the token and the permission first and filters the posted subject and body with the text
 * filter of the form: the preview never renders what could not be saved. See
 * documentation_internal/concepts/mails.md, "The back end".
 */
final class EmailTemplatePreview
{
    /**
     * The answer of the preview: the mail of the purpose rendered against the demo data of the
     * purpose and the real shop data. An empty subject or body is the shipped default of the
     * language, exactly as for a real mail. What the template engine says about a template is the
     * error of a 200 answer, not a failed request: it is what the site owner needs to read.
     *
     * @param string $key      the mail purpose; a purpose the installed version does not know is a 400
     * @param string $language the language of the shipped default
     * @param string $subject  the filtered subject of the form
     * @param string $body     the filtered body of the form
     *
     * @return array{0: int, 1: array<string, mixed>} the status of the answer and its JSON:
     *         subject, html, text, frame (the body extends the frame) and error
     */
    public static function render(string $key, string $language, string $subject, string $body): array
    {
        $manager = EmailTemplateManager::getInstance();

        if (!\array_key_exists($key, $manager->getEmailtemplateKeys())) {
            return [400, ['error' => Container::translator()->t('COM_EVENTGALLERY_EMAILTEMPLATE_PREVIEW_NO_PURPOSE')]];
        }

        if (trim($subject) === '') {
            $subject = $manager->getDefaultSubject($key, $language);
        }
        if (trim($body) === '') {
            $body = $manager->getDefaultBody($key, $language);
        }

        $data = $manager->addShopData($manager->getDemoData($key), $language);

        try {
            $renderedSubject = $manager->populate($subject, $data);
            $renderedBody = $manager->populate($body, $data);
            // an image the mail embeds (cid:) is nothing a browser can load
            $renderedBody = $manager->replaceDemoInlineImages($renderedBody, $data);
        } catch (\Throwable $e) {
            return [200, ['error' => $e->getMessage()]];
        }

        return [200, [
            'subject' => trim($renderedSubject),
            'html' => $renderedBody,
            'text' => MailTextConverter::toText($renderedBody),
            'frame' => $manager->usesFrame($body),
            'error' => null,
        ]];
    }

    /**
     * Sends the saved template with the demo data of its purpose to one address, without the copy
     * for the shop. The mailer throws when the mail cannot go out (no mail function, an SMTP
     * error); the reason is the answer then.
     *
     * @return bool|string|null true when it went out, else the reason; null for an id no template has
     */
    public static function sendTest(int $id, string $to): bool|string|null
    {
        $manager = EmailTemplateManager::getInstance();

        // the template can be gone: deleted in a second tab, or an id which was never there. The
        // factory builds its object from the row, so it throws instead of returning null.
        try {
            $template = EmailTemplateFactory::getInstance()->getEmailtemplateById($id);
        } catch (\InvalidArgumentException $e) {
            return null;
        }

        try {
            $result = $manager->sendMailById($id, $manager->getDemoData($template->getKey()), [$to], false);
        } catch (\Throwable $e) {
            $result = $e->getMessage();
        }

        return $result === true ? true : trim((string) $result);
    }
}
