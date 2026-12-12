<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Manager;
use Svenbluege\Component\Eventgallery\Site\Library\Common\GeoObjects;
use Svenbluege\Component\Eventgallery\Site\Library\Common\OrderLog;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\EmailTemplateFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\MailTextConverter;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Port\MailerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\OrderMailImages;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Address;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Attachment;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\MailNotSentException;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Message;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Template\Engine;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Template\Folders;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\Template\TemplateException;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;

defined('ABSPATH') || exit;

class EmailTemplateManager extends  AbstractManager
{
    /**
     * @var string|null why the copy to the admins of the last mail to a buyer could not be sent;
     *                  null when it went out or none was asked for. See sendMailBySubjectAndBody().
     */
    private $adminCopyFailure = null;

    /**
     * @var string|null why the last mail of sendMail() went out as the standard mail instead of
     *                  the template of the site: what the template engine said about that
     *                  template. null when the template of the site was sent, or there is none.
     */
    private $standardMailReason = null;

    /**
     * @var bool true while the standard mail is sent in place of a template of the site which
     *           cannot be rendered: then only the files Event Gallery ships are read, because an
     *           override of the frame in the template of the site may be what cannot be rendered.
     */
    private $shippedTemplatesOnly = false;

    /** Holds the available keys for now*/
    private $_values = array(
            // mail for new order events
            'new_order'     => 'COM_EVENTGALLERY_EMAILTEMPLATE_EMAIL_NEW_ORDER',
            // mail for paid order events.
            'paid_order'    => 'COM_EVENTGALLERY_EMAILTEMPLATE_EMAIL_PAID_ORDER',
            // mail for shipped order events.
            'shipped_order'  => 'COM_EVENTGALLERY_EMAILTEMPLATE_EMAIL_SHIPPED_ORDER',
            // mail a visitor sends to share an image with someone else.
            'share_image'   => 'COM_EVENTGALLERY_EMAILTEMPLATE_EMAIL_SHARE_IMAGE',
            // mail to the administrators about an image a visitor reported.
            'report_image'  => 'COM_EVENTGALLERY_EMAILTEMPLATE_EMAIL_REPORT_IMAGE'
        );

    /**
    * return a hash which contains the key and the translation key for an email template key.
    */
    public function getEmailtemplateKeys() {
        return $this->_values;
    }


    /**
     * returns the display name as a localization key for a given key.
     * @param $key
     * @return string
     */
    public function getEmailtemplateKeyDisplayName($key) {

        if (isset($this->_values[$key])) {
            return $this->_values[$key];
        }

        return "";
    }

    /**
     * Sends one of the order mails - `new_order`, `paid_order`, `shipped_order` - to the buyer of the
     * order, in the language of the order, with the copy to the admins. The order confirmation at
     * the submit, the mails of a status change and *Resend Order Mail* all send through here.
     *
     * It never throws. The mailer of the platform throws when a mail cannot go out
     * (MailNotSentException) - on Joomla for *Send Mail: No*, a PHP without mail() and an SMTP
     * error - and a broken template throws as well. By the time an
     * order mail is sent the order is written, so a failure must not stop what comes after it: the
     * redirect to the payment provider, the automatic shipping, the answer to the payment provider.
     * The failure is written to the order log - a mail the site switched off as a warning, anything
     * else as an error, the buyer's address taken out of the mailer's text - and returned, so that
     * the caller can tell the admin or the buyer.
     *
     * The answer is about the mail to the buyer. When only the copy to the admins fails, the buyer
     * got the mail: the answer is true, and the order log has a warning.
     *
     * @param string $key the mail purpose
     * @param Order $order
     * @param bool $showVat
     * @return true|string true, or what went wrong
     */
    public function sendOrderMail(string $key, $order, bool $showVat)
    {
        $priority = LoggerInterface::ERROR;
        $this->adminCopyFailure = null;

        try {
            // The thumbnails travel inside the mail, the buyer's and the copy to the admins: the
            // data names their content ids, and the pictures the rendered mail shows are fetched
            // when it is sent (sendMailBySubjectAndBody()).
            $images = $this->createOrderMailImages($order);
            $data = $this->createOrderMailData($order, $showVat, $images);

            $billingAddress = $order->getBillingAddress();
            $to = [$order->getEMail(), $billingAddress == null ? '' : $billingAddress->getFirstName() . ' ' . $billingAddress->getLastName()];

            $result = $this->sendMail($key, $order->getLanguage(), true, $data, $to, true, $images);
        } catch (MailNotSentException $e) {
            $result = $e->getMessage();
            // switched off by the site is a decision, mail() missing on the host is not
            if ($e->switchedOffBySite()) {
                $priority = LoggerInterface::WARNING;
            }
        } catch (\Throwable $e) {
            $result = get_class($e) . ': ' . $e->getMessage();
        }

        if ($result === true) {
            if ($this->standardMailReason !== null) {
                OrderLog::add(
                    OrderLog::describe($order) . ': the mail ' . $key . ' went out as the standard mail, because the email template of the site cannot be rendered: '
                    . $this->standardMailReason,
                    LoggerInterface::WARNING
                );
            }

            if ($this->adminCopyFailure !== null) {
                OrderLog::add(
                    OrderLog::describe($order) . ': the mail ' . $key . ' went to the buyer, but the copy to the admins could not be sent: '
                    . $this->withoutTheBuyer($this->adminCopyFailure, $order),
                    LoggerInterface::WARNING
                );
            }

            return true;
        }

        $reason = is_string($result) && trim($result) !== '' ? $result : 'the mailer gave no reason';
        $reason = $this->withoutTheBuyer($reason, $order);
        OrderLog::add(OrderLog::describe($order) . ': the mail ' . $key . ' could not be sent: ' . $reason, $priority);

        return $reason;
    }

    /**
     * The thumbnails of the first line items, which an order mail carries inside it
     * (OrderMailImages). Whatever goes wrong with them, the mail goes out - without the pictures
     * it could not get.
     *
     * @param Order $order
     */
    protected function createOrderMailImages($order): OrderMailImages
    {
        try {
            return OrderMailImages::of($order);
        } catch (\Throwable $e) {
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::WARNING, 'The order mail goes out without thumbnails: ' . $e->getMessage());

            return OrderMailImages::none();
        }
    }

    /**
     * The mailer names the recipient in its most common errors ("The following recipients failed:
     * <address>"). The order log names orders, not buyers, so the address of the buyer is taken out.
     */
    private function withoutTheBuyer(string $text, $order): string
    {
        $email = trim((string)$order->getEMail());

        return $email === '' ? $text : str_ireplace($email, '<buyer>', $text);
    }

    /**
     * The addresses of the admins who get the copy of a mail, and the mails which are for the
     * admins only: the shop admins of the platform (the identity port).
     *
     * @return string[]
     */
    protected function getAdminRecipients(): array
    {
        return Container::identity()->mailAdmins();
    }

    /**
     * Send out a mail based on aa email template. Will replace the placeholders in the template as well based on the given data.
     *
     * @param $key
     * @param $language
     * @param $publishedOnly
     * @param $data array Array which holds the data structure
     * @param $to array|string the receiver of this mail, array is email, name
     * @param $sendCopyToAdmins boolean defines if we send the same mail to the admin
     * @param $inlineImages array|OrderMailImages list of images to embed into the mail, each an array with
     *                            the keys cid, name, mime and path (a file) or data (the bytes); or
     *                            the thumbnails of an order mail, fetched for what the mail shows.
     * @param $replyTo array|null the reply-to address, array is email, name
     * @return true
     * @throws MailNotSentException when the mail cannot go out (sendMailBySubjectAndBody())
     */
    public function sendMail($key, $language, $publishedOnly, $data, $to, $sendCopyToAdmins, $inlineImages = array(), $replyTo = null) {
        /**
         * @var EmailTemplateFactory $emailtemplateFactory
         */
        $emailtemplateFactory = EmailTemplateFactory::getInstance();
        $emailtemplate = $emailtemplateFactory->getEmailtemplateByKey($key, $language, $publishedOnly);

        if (null == $emailtemplate) {

            $subject = '';
            $body = '';
            $attachments = Array();

        } else {
            $subject = $emailtemplate->getSubject();
            $body = $emailtemplate->getBody();
            $attachments = $emailtemplate->getAttachments();
        }

        // The language of the mail decides, not the language of the row: a row for all languages
        // with an empty body still gets the German default for a German order.
        if (empty(trim($subject))) {
            $subject = $this->getDefaultSubject($key, $language);
        }

        if (empty(trim($body))) {
            $body = $this->getDefaultBody($key, $language);
        }

        $data = $this->addShopData($data, $language);

        // A template of the site which the template engine cannot render - one written for Smarty
        // with something the engine does not know, a mistake nobody noticed - must not cost the
        // buyer the mail: the standard mail goes out in its place, read from the files Event
        // Gallery ships only. The log says why, and so does the overview of the email templates.
        $this->standardMailReason = null;
        $this->shippedTemplatesOnly = false;
        try {
            $this->populate($subject, $data);
            $this->populate($body, $data);
        } catch (TemplateException $problem) {
            $this->standardMailReason = $problem->getMessage();
            $this->shippedTemplatesOnly = true;
            $subject = $this->getDefaultSubject($key, $language);
            $body = $this->getDefaultBody($key, $language);
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::WARNING,
                'The mail ' . $key . ' went out as the standard mail, because the email template of the site cannot be rendered: ' . $this->standardMailReason
            );
        }

        try {
            return $this->sendMailBySubjectAndBody($subject, $body, $data, $attachments, $to, $sendCopyToAdmins, $inlineImages, $replyTo);
        } finally {
            $this->shippedTemplatesOnly = false;
        }
    }

    /**
     * Why the standard mail was sent by the last sendMail() in place of the template of the site,
     * or null when the template of the site went out.
     */
    public function getStandardMailReason(): ?string
    {
        return $this->standardMailReason;
    }

    /**
     * Sends a mail which is for the administrators only, like the report about an image: to every
     * user of the admin group of the component who receives system mails.
     *
     * @param $key string the mail template key
     * @param $language string the language of the mail
     * @param $data array|\stdClass the data structure
     * @param $replyTo array|string|null whom an administrator answers when replying, array is email, name
     * @return true
     * @throws MailNotSentException when the mail cannot go out
     */
    public function sendMailToAdmins($key, $language, $data, $replyTo = null, $inlineImages = array()) {
        return $this->sendMail($key, $language, true, $data, null, true, $inlineImages, $replyTo);
    }

    /**
     * Send out a mail based on aa email template. Will replace the placeholders in the template as well based on the given data.
     *
     * @param int $id
     * @param $data array Array which holds the data structure
     * @param $to array|string the receiver of this mail, array is email, name
     * @param $sendCopyToAdmins boolean defines if we send the same mail to the admin
     * @internal param int $id ID of the email template
     * @return true
     * @throws MailNotSentException when the mail cannot go out
     */
    public function sendMailById($id, $data, $to, $sendCopyToAdmins = true)
    {
        /**
         * @var EmailTemplateFactory $emailtemplateFactory
         */
        $emailtemplateFactory = EmailTemplateFactory::getInstance();
        $emailtemplate = $emailtemplateFactory->getEmailtemplateById($id);

        $subject = $emailtemplate->getSubject();
        $body = $emailtemplate->getBody();
        $attachments = $emailtemplate->getAttachments();

        if (empty(trim($subject))) {
            $subject = $this->getDefaultSubject($emailtemplate->getKey(), $emailtemplate->getLanguage());
        }

        if (empty(trim($body))) {
            $body = $this->getDefaultBody($emailtemplate->getKey(), $emailtemplate->getLanguage());
        }

        $data = $this->addShopData($data, $emailtemplate->getLanguage());

        // This is the test mail of the back end, and $data is demo data: an image a template embeds
        // with cid: has to travel along, or the test mail shows a broken image where a real mail
        // shows the picture.
        return $this->sendMailBySubjectAndBody($subject, $body, $data, $attachments, $to, $sendCopyToAdmins, $this->getDemoInlineImages($data));
    }

    /**
     * sends a mail using the given data.
     *
     * The mail to $to goes out first; a mail which cannot go out throws, and then no copy is
     * sent. The copy to the admins is the same mail, answered to the recipient. A copy which
     * cannot go out does not make the mail fail: the recipient has it, and the reason is kept for
     * the caller (sendOrderMail() writes it to the order log). With $to null the mail is for the
     * admins only, and its send is the mail.
     *
     * @param $subject
     * @param $body
     * @param $data
     * @param $to
     * @param $sendCopyToAdmins
     * @param $inlineImages array|OrderMailImages list of images to embed into the mail, each an array with
     *                            the keys cid, name, mime and path (a file) or data (the bytes); or
     *                            the thumbnails of an order mail, fetched for what the mail shows.
     * @param $replyTo array|null the reply-to address, array is email, name
     * @return true
     * @throws MailNotSentException when the mail - not the copy - cannot go out
     */
    public function sendMailBySubjectAndBody($subject, $body, $data, $attachments, $to, $sendCopyToAdmins, $inlineImages = array(), $replyTo = null) {
        $subject = $this->populate($subject, $data);
        $template = $body;
        $body = $this->populate($template, $data);

        // The thumbnails of an order mail are fetched for what the rendered mail shows. A picture
        // it cannot have leaves its row without one: the mail is rendered again without it.
        if ($inlineImages instanceof OrderMailImages) {
            if ($inlineImages->fetchFor($body)) {
                $body = $this->populate($template, $inlineImages->withPictures($data));
            }
            $inlineImages = $inlineImages->inlineImages();
        }

        $files = [];
        foreach($attachments as $attachment) {
            $filepath = Container::paths()->mailAttachment((string)$attachment);
            if ($filepath !== null && file_exists($filepath)) {
                $files[] = Attachment::file($filepath);
            }
        }

        // images which are embedded into the body using cid: references: a file (path), or bytes
        // which were fetched for the mail (data). They stay for the copy to the admins. An image
        // the mail does not show is not attached - the mails about a payment or a shipping show
        // no line items, a template of a site owner may leave a picture out.
        foreach($inlineImages as $inlineImage) {
            if (!$this->shows($body, (string)$inlineImage['cid'])) {
                continue;
            }

            if (isset($inlineImage['data'])) {
                $files[] = Attachment::bytes($inlineImage['data'], $inlineImage['name'], $inlineImage['mime'], $inlineImage['cid']);
            } elseif (isset($inlineImage['path']) && file_exists($inlineImage['path'])) {
                $files[] = Attachment::file($inlineImage['path'], $inlineImage['name'], $inlineImage['mime'], $inlineImage['cid']);
            }
        }

        // The sender is the one the site configured for its mails; the message names none.
        $message = new Message(
            subject: $subject,
            html: $body,
            text: MailTextConverter::toText($body),
            replyTo: $replyTo != null ? [Address::of($replyTo)] : [],
            attachments: $files
        );
        $mailer = $this->getMailer();

        // $to is null for a mail which is for the administrators only. Every mail keeps the
        // reply-to it was given (the sender of a shared image); the copy of a mail to a buyer is
        // answered to the buyer as well.
        if ($to !== null) {
            $recipient = Address::of($to);
            $mailer->send($message->to([$recipient], $message->replyTo));

            if (!$sendCopyToAdmins) {
                return true;
            }

            $message = $message->to([], [...$message->replyTo, $recipient]);
        }

        $adminRecipients = array_map(static fn ($address) => new Address($address), $this->getAdminRecipients());

        // Nobody in the admin group wants system mails. That is a decision of the site, not an
        // error of the mail.
        if (count($adminRecipients) == 0) {
            return true;
        }

        // A mail for the admins only: this send is the mail.
        if ($to === null) {
            $mailer->send($message->to($adminRecipients, $message->replyTo));

            return true;
        }

        // The copy of a mail to a buyer. The buyer has the mail already, so a copy which cannot go
        // out - an admin address the mail server refuses - does not make the mail fail.
        try {
            $mailer->send($message->to($adminRecipients, $message->replyTo));
        } catch (MailNotSentException $e) {
            $this->adminCopyFailure = $e->getMessage();
        }

        return true;
    }

    /**
     * The mailer of the platform. A test hands out one which records.
     */
    protected function getMailer(): MailerInterface
    {
        return Container::mailer();
    }

    /**
     * Renders a template - a subject, a body - with the data of a mail.
     *
     * Mail templates live in the database and are edited in the back end, so whoever may edit them
     * decides what is rendered here, and that is a lower bar than a Joomla Super User: the
     * component only asks for core.edit. Until 7.0.0 Smarty rendered them, fenced in by a security
     * policy. The engine of our own (Library\Mail\Template\Engine) needs no fence: it prints
     * values of the data it is given and can do nothing else - it calls no method and no function,
     * and writes no file, not even a compiled template. The only files it reads are the frame and
     * the building blocks a template extends or includes, by their name below the override folder
     * of the site's template or the folder we ship (getTemplateDirectories(), Folders).
     *
     * @param $text string the template
     * @param $data \stdClass|array the data of the mail, which the template sees as $data
     * @return string
     * @throws TemplateException for a template which cannot be rendered, with what is wrong
     */
    public function populate($text, $data) {
        $engine = new Engine(new Folders($this->getTemplateDirectories()));

        return $engine->render((string)$text, ['data' => $data]);
    }

    /**
     * Why an email template of the site cannot be rendered, or null when it can: its subject and
     * its body are rendered with the example data of their mail. The overview of the email
     * templates warns with it, because sendMail() sends the standard mail in place of such a
     * template.
     *
     * @param string $key the mail the template is for
     * @param string|null $language
     * @param string|null $subject
     * @param string|null $body
     */
    public function getTemplateProblem($key, $language, $subject, $body): ?string
    {
        if (!isset($this->_values[$key])) {
            return null;
        }

        try {
            $data = $this->addShopData($this->getDemoData($key), $language);

            foreach ([$subject, $body] as $text) {
                if (trim((string)$text) !== '') {
                    $this->populate($text, $data);
                }
            }
        } catch (TemplateException $problem) {
            return $problem->getMessage();
        }

        return null;
    }

    /**
     * What a template of a mail purpose can print, as a list of placeholder and example. It is the
     * demo data and the shop data laid out flat, because that is the structure a real mail gets.
     * Of a list - the images of an order, the promotions - the first entry stands for all.
     *
     * @param string $key the mail template key
     * @return array[] each entry with 'placeholder' and 'example'
     */
    public function getPlaceholders($key) {
        $data = $this->getDemoData($key);

        if (!is_object($data)) {
            return Array();
        }

        $data = $this->addShopData($data, null);
        $placeholders = Array();
        $this->collectPlaceholders($data, '$data', $placeholders);

        return $placeholders;
    }

    private function collectPlaceholders($value, $path, &$placeholders) {
        if (is_object($value)) {
            foreach (get_object_vars($value) as $name => $child) {
                $this->collectPlaceholders($child, $path . '->' . $name, $placeholders);
            }

            return;
        }

        if (is_array($value)) {
            if (count($value) > 0) {
                $this->collectPlaceholders(reset($value), $path . '[0]', $placeholders);
            }

            return;
        }

        $example = trim(preg_replace('/\s+/', ' ', Container::textFilter()->withoutTags((string)$value)));

        if (mb_strlen($example) > 60) {
            $example = mb_substr($example, 0, 60) . '...';
        }

        $placeholders[] = Array('placeholder' => '{' . $path . '}', 'example' => $example);
    }

    /**
     * Does a body use the frame we ship? One which does not - a template from before 6.5 - is a
     * fragment with its own styles and is not responsive. The back end tells the site owner.
     *
     * @param string $body
     * @return bool
     */
    public function usesFrame($body) {
        return preg_match('/\{\s*extends\s[^}]*_layout\.tpl/i', (string)$body) === 1;
    }

    /**
     * The language the shipped templates always exist in.
     */
    const DEFAULT_TEMPLATE_LANGUAGE = 'en-GB';

    /**
     * @param $key string the mail template key
     * @param $language string|null the language of the mail, see getDefaultTemplateLanguages()
     * @returns string the subject template
     */
    public function getDefaultSubject($key, $language = null) {
        return $this->getDefaultTemplate($key, 'subject', $language);
    }

    /**
     * @param $key string the mail template key
     * @param $language string|null the language of the mail, see getDefaultTemplateLanguages()
     * @returns string the body template
     */
    public function getDefaultBody($key, $language = null) {
        return $this->getDefaultTemplate($key, 'body', $language);
    }

    /**
     * The image we ship which stands in for a real one wherever demo data is shown, below the
     * media folder of the package (the paths port, assetFile() and assetUrl()).
     */
    const DEMO_IMAGE_ASSET = 'backend/img/watermark-small-landscape.jpg';

    /**
     * The demo image below the root of a Joomla site, where the tests of Joomla read it.
     */
    const DEMO_IMAGE = 'media/com_eventgallery/' . self::DEMO_IMAGE_ASSET;

    /**
     * The mails which share or report an image embed it, and the mails about an order embed the
     * thumbnails of their line items: the template says src="cid:...", and the image travels
     * inside the mail under that content id. Demo data names the content ids but has no image, so
     * the test mail gets the demo image under each of them.
     *
     * @param \stdClass $data demo data
     * @return array inline images as sendMail() takes them
     */
    public function getDemoInlineImages($data) {
        if (!is_object($data)) {
            return Array();
        }

        $images = Array();

        // the mail which shares an image, and the mail which reports one
        $cid = !empty($data->image->cid) ? (string)$data->image->cid : (!empty($data->report->cid) ? (string)$data->report->cid : '');

        if ($cid !== '') {
            $images[] = Array(
                'path' => Container::paths()->assetFile(self::DEMO_IMAGE_ASSET),
                'cid' => $cid,
                'name' => !empty($data->image->filename) ? (string)$data->image->filename : basename(self::DEMO_IMAGE_ASSET),
                'mime' => 'image/jpeg'
            );
        }

        // the mails about an order, whose line items getDemoData() gave a content id each
        foreach ((isset($data->order->imagelineitems) && is_array($data->order->imagelineitems)) ? $data->order->imagelineitems : Array() as $lineitem) {
            $address = isset($lineitem->thumburl) ? (string)$lineitem->thumburl : '';

            if (strpos($address, 'cid:') === 0) {
                $images[] = Array(
                    'path' => Container::paths()->assetFile(self::DEMO_IMAGE_ASSET),
                    'cid' => substr($address, 4),
                    'name' => basename(self::DEMO_IMAGE_ASSET),
                    'mime' => 'image/jpeg'
                );
            }
        }

        return $images;
    }

    /**
     * Does the rendered mail show the image with this content id? cid:eg_item_1, not the start of
     * cid:eg_item_10.
     *
     * @param string $html
     * @param string $cid
     * @return bool
     */
    private function shows($html, $cid) {
        return $cid !== '' && preg_match($this->cidPattern($cid), (string)$html) === 1;
    }

    private function cidPattern($cid) {
        return '/cid:' . preg_quote($cid, '/') . '(?![A-Za-z0-9_.@-])/';
    }

    /**
     * A browser cannot load cid: - that address only means something inside a mail. For the preview
     * of the back end the embedded demo image is addressed the normal way instead.
     *
     * @param string $html the rendered body
     * @param \stdClass $data demo data
     * @return string
     */
    public function replaceDemoInlineImages($html, $data) {
        foreach ($this->getDemoInlineImages($data) as $image) {
            $html = preg_replace($this->cidPattern($image['cid']), Container::paths()->assetUrl(self::DEMO_IMAGE_ASSET), $html);
        }

        return $html;
    }

    /**
     * The demo data is the same for every language.
     *
     * @param $key string the mail template key
     * @return array the demo data array
     */
    public function getDemoData($key) {
        $demoData = json_decode($this->getTemplateFile($key . '_demodata.json'));

        // Online payment and delivered downloads are methods of Extended (concepts/editions.md):
        // without Extended the demo order names a method of the free edition and shows no pay
        // button and no download links.
        if (isset($demoData->order) && is_object($demoData->order) && !Container::features()->extended()) {
            if (isset($demoData->order->payment)) {
                $demoData->order->payment->name = 'Cash on Pickup';
                $demoData->order->payment->content = '';
            }
            if (isset($demoData->order->shipping)) {
                $demoData->order->shipping->content = '';
            }
        }

        // The reported picture travels inside the mail like the shared one, so the demo data
        // names a content id and getDemoInlineImages() puts the demo picture under it.
        if (isset($demoData->report) && empty($demoData->report->cid)) {
            $demoData->report->cid = \Svenbluege\Component\Eventgallery\Site\Library\Report\ImageReport::MAIL_IMAGE_CID;
        }

        // A real order mail links the tracking page of the site with its number, so the demo order
        // does too: the preview and the test mail show the link "View your order" of the site.
        if (isset($demoData->order) && is_object($demoData->order) && empty($demoData->order->trackorderurl)) {
            $demoData->order->trackorderurl = $this->trackOrderUrl($demoData->order->documentnumber ?? '');
        }

        // A real order mail carries the thumbnails of its line items inside it (OrderMailImages),
        // so every line item of the demo data gets the content id a real one would get, and
        // getDemoInlineImages() puts the demo picture under it.
        if (isset($demoData->order->imagelineitems) && is_array($demoData->order->imagelineitems)) {
            foreach (array_values($demoData->order->imagelineitems) as $position => $lineitem) {
                if (empty($lineitem->thumburl)) {
                    $lineitem->thumburl = 'cid:' . OrderMailImages::CID_PREFIX . ($position + 1);
                }

                if (empty($lineitem->thumburl_large)) {
                    $lineitem->thumburl_large = $lineitem->thumburl;
                }

                if (empty($lineitem->imageurl)) {
                    $lineitem->imageurl = $lineitem->thumburl;
                }
            }
        }

        return $demoData;
    }

    /**
     * The folders below tmpl/mail in which the default for a mail is looked for, in this order.
     *
     * The shipped templates live in one folder per language. A language we ship nothing for - and
     * "*", the language of an email template for all languages, or no language at all - starts
     * with the default language of the site and ends, like everything, with en-GB.
     *
     * @param $language string|null
     * @return string[]
     */
    public function getDefaultTemplateLanguages($language = null) {
        $languages = Array();

        if ($this->getLanguageTagOrNull($language) !== null) {
            $languages[] = $language;
        }

        $siteLanguage = Container::translator()->defaultTag();

        if ($this->getLanguageTagOrNull($siteLanguage) !== null) {
            $languages[] = $siteLanguage;
        }

        $languages[] = self::DEFAULT_TEMPLATE_LANGUAGE;

        return array_values(array_unique($languages));
    }

    /**
     * Which of the language folders answers when the body of a mail in this language is asked for.
     *
     * @param $key string the mail template key
     * @param $language string|null the language of the mail
     * @return string|null the language tag of the folder, null if we ship nothing for the key
     */
    public function getDefaultBodyLanguage($key, $language = null) {
        foreach ($this->getDefaultTemplateLanguages($language) as $folder) {
            if ($this->getTemplateFile($folder . '/' . $key . '_body.tpl', $key) !== '') {
                return $folder;
            }
        }

        return null;
    }

    /**
     * @param $key string the mail template key
     * @param $type string the type of the template: subject|body
     * @param $language string|null
     * @return string
     */
    private function getDefaultTemplate($key, $type, $language) {
        foreach ($this->getDefaultTemplateLanguages($language) as $folder) {
            $template = $this->getTemplateFile($folder . '/' . $key . '_' . $type . '.tpl', $key);

            if ($template !== '') {
                return $template;
            }
        }

        return "";
    }

    /**
     * @param $file string path below tmpl/mail. Its parts are a language tag which passed
     *                     getLanguageTagOrNull() and a key which is checked here, because the key
     *                     of an email template comes out of a form.
     * @param $key string|null the mail template key the file belongs to
     * @return string
     */
    private function getTemplateFile($file, $key = null) {
        if ($key === null) {
            $key = substr($file, 0, -strlen('_demodata.json'));
        }

        if (!isset($this->_values[$key])) {
            return "";
        }

        foreach ($this->getTemplateDirectories() as $directory) {
            $path = $directory . '/' . $file;

            if (file_exists($path)) {
                return file_get_contents($path);
            }
        }

        return "";
    }

    /**
     * @var string[]|null
     */
    private $templateDirectories = null;

    /**
     * Where the files of the mails are looked for, first to last (the paths port): on Joomla the
     * override folder in the default template of the site, then the folder we ship. A file of the
     * override folder replaces the shipped file of the same name - _layout.tpl, _lineitems.tpl,
     * de-DE/new_order_body.tpl - and a new language folder there adds a language. The shipped
     * folder is always the last one, and the only one while the standard mail is sent in place
     * of a template of the site.
     *
     * @return string[]
     */
    public function getTemplateDirectories() {
        if ($this->shippedTemplatesOnly) {
            $directories = $this->templateDirectories ?? Container::paths()->mailTemplateFolders();

            return [end($directories)];
        }

        return $this->templateDirectories ??= Container::paths()->mailTemplateFolders();
    }

    /**
     * Forgets the folders, for a test which creates the override folder.
     */
    public function resetTemplateDirectories() {
        $this->templateDirectories = null;
    }

    /**
     * What every mail may know about the shop it comes from, as $data->shop: the name and the
     * address of the site, the logo and the accent colour for the mails and the merchant address.
     * It is for the frame of a mail, so it is the same for every mail purpose.
     *
     * @param string|null $languageTag the language of the mail, picks the merchant address
     * @return array
     */
    public function createShopData($languageTag) {
        $config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();
        $checkout = $config->getCheckout();

        $address = new Localizablestring($checkout->getCheckoutMerchantAddress());

        $shopData = Array(
            "name" => Container::document()->siteName(),
            // root(), not base(): a mail about a paid order is sent from /administrator
            "url" => Container::urlBuilder()->root(),
            "logo" => "",
            "logowidth" => "",
            "logoheight" => "",
            "accentcolor" => $checkout->getMailAccentColor(),
            "address" => trim((string)$address->get($this->getLanguageTagOrNull($languageTag)))
        );

        $logo = trim((string)$checkout->getMailLogo());

        if ($logo !== '') {
            // what the option stores is the platform's to read (the media field of Joomla)
            $image = Container::paths()->mediaImage($logo);

            if ($image['url'] !== '') {
                $shopData['logo'] = $image['url'];
                $shopData['logowidth'] = $image['width'] ?: "";
                $shopData['logoheight'] = $image['height'] ?: "";
            }
        }

        return $shopData;
    }

    /**
     * Puts the shop into the data of a mail unless whoever built the data already did.
     *
     * @param \stdClass|array $data
     * @param string|null $languageTag
     * @return \stdClass|array
     */
    public function addShopData($data, $languageTag) {
        $shopData = json_decode(json_encode($this->createShopData($languageTag)), false);

        if (is_object($data) && !isset($data->shop)) {
            $data->shop = $shopData;
        } elseif (is_array($data) && !isset($data['shop'])) {
            $data['shop'] = $shopData;
        }

        return $data;
    }

    /**
     * Everything a mail about an order gets as $data: the order and the disclaimer.
     *
     * The disclaimer is read in the language of the order. A mail about a paid or shipped order is
     * triggered in the back end, where the current language is the one of the administrator - not
     * the one the buyer ordered in and gets the rest of the mail in.
     *
     * @param Order $order
     * @param bool $show_vat
     * @param OrderMailImages|null $images the thumbnails the mail carries; without them no line
     *                                     item has a picture
     * @return \stdClass
     */
    public function createOrderMailData($order, $show_vat, ?OrderMailImages $images = null) {
        $config = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance();

        $disclaimerObject = new Localizablestring($config->getCheckout()->getCheckoutDisclaimer());
        $disclaimer = $disclaimerObject->get($this->getLanguageTagOrNull($order->getLanguage()));

        if (empty($disclaimer)) {
            // a language key, so it has to be asked for in the language of the order as well
            $disclaimer = $this->runInLanguage($order->getLanguage(), function () {
                return Container::translator()->t('COM_EVENTGALLERY_CART_CHECKOUT_ORDER_MAIL_CONFIRMATION_DISCLAIMER');
            });
        }

        // Much of the data is text which is translated while it is put together: the names of the
        // methods, what their plugins contribute (pay now, the downloads), the names of countries.
        $orderData = $this->runInLanguage($order->getLanguage(), function () use ($order, $show_vat, $images) {
            return $this->createOrderData($order, $show_vat, $images);
        });

        $data = Array();
        $data['disclaimer'] = $disclaimer;
        $data['order'] = $orderData;

        return json_decode(json_encode($data), false);
    }

    /**
     * Runs something with the texts of the site in another language, and puts the previous one
     * back whatever happens (the translator port, inLanguage()).
     *
     * The words of a mail are in its template, but a part of its data is translated on the way: a
     * payment plugin says "Pay now", a method has a display name per language, a country has a
     * name. A mail about a paid or shipped order is put together in the back end, in the language
     * of the administrator; a German buyer got a German mail with an English button in it.
     *
     * @param string|null $languageTag
     * @param callable $callback
     * @return mixed what the callback returns
     */
    public function runInLanguage($languageTag, callable $callback) {
        return Container::translator()->inLanguage(is_string($languageTag) ? $languageTag : null, $callback);
    }

    /**
     * What a method plugin contributes to a mail is markup with classes: the pay now button is
     * <a class="eg-btn eg-btn--primary eventgallery-button-pay">, the downloads are <a class="download-file">
     * and <a class="download-zip">. Classes need a style block, and Gmail and Outlook cannot be
     * relied on to keep one. So the styles are written into the tags here - in one place for every
     * plugin, also for the ones we do not ship, and without a plugin having to know how a mail
     * looks.
     *
     * Only a, h2 and p are touched, and only if they bring no style of their own.
     *
     * @param string|null $html
     * @return string
     */
    public function styleMethodContent($html) {
        if (empty($html)) {
            return "";
        }

        $accentColor = \Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main::getInstance()->getCheckout()->getMailAccentColor();

        $styles = Array(
            'button' => 'display:inline-block; margin:0 0 12px 0; padding:10px 20px; border-radius:6px; background-color:' . $accentColor . '; color:#ffffff; font-weight:bold; text-decoration:none;',
            'a' => 'color:' . $accentColor . '; text-decoration:underline;',
            'h2' => 'margin:0 0 8px 0; font-size:16px; line-height:24px;',
            'p' => 'margin:0 0 12px 0;'
        );

        // The attributes are read up to the first ">" which is not inside a quoted value: the
        // content comes from a payment or shipping method, where a site owner may well write
        // title="delivery > 5 days".
        return preg_replace_callback('/<(a|h2|p)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>/i', function ($match) use ($styles) {
            $tag = strtolower($match[1]);
            $attributes = $match[2];

            if (preg_match('/\bstyle\s*=/i', $attributes)) {
                return $match[0];
            }

            $style = $styles[$tag];

            if ($tag == 'a' && preg_match('/\bclass\s*=\s*["\'][^"\']*\b(eventgallery-button-pay|download-zip)\b/i', $attributes)) {
                $style = $styles['button'];
            }

            return '<' . $match[1] . $attributes . ' style="' . $style . '">';
        }, $html);
    }

    /**
     * The name of "no country" is "----", the entry of the select box. That is nothing to print
     * below an address, and the page of an order does not print it either.
     *
     * @param string|null $countryCode
     * @return string
     */
    private function getCountryNameOrEmpty($countryCode) {
        if (empty($countryCode)) {
            return "";
        }

        return GeoObjects::getCountryName($countryCode);
    }

    /**
     * An order carries the language it was placed in, but old orders may carry nothing or "*".
     * Those fall back to the current language, which is what null stands for.
     *
     * @param string|null $languageTag
     * @return string|null
     */
    private function getLanguageTagOrNull($languageTag) {
        if (is_string($languageTag) && preg_match('/^[a-z]{2,3}-[A-Z]{2}$/', $languageTag)) {
            return $languageTag;
        }

        return null;
    }

    /**
     * The address of the tracking page of the site with the number of the order filled in: the
     * link "View your order" of the order mails ($data->order->trackorderurl). It carries the order
     * number and nothing else - never the email address or anything else of the buyer, which would
     * end up in the history of a browser and the logs of every server on the way; the buyer types
     * the email address on the page (TrackorderModel::loadFormData() fills in the number). The
     * router of the site takes the menu item of the tracking page if the site has one, also when
     * the backend sends the mail (a status change, Resend Order Mail).
     *
     * @param string|null $documentNumber
     * @return string
     */
    public function trackOrderUrl($documentNumber) {
        return Container::urlBuilder()->siteUrl(
            Route::createTrackOrderRoute($documentNumber),
            false
        );
    }

    /**
     * Transforms the order object into an array holding data we can use in a email template
     *
     * @param $order Order
     * @param $images OrderMailImages|null the thumbnails the mail carries
     * @return array an array containing the order data
     * @throws Exception
     */
    public function createOrderData($order, $show_vat, ?OrderMailImages $images = null) {
        $images = $images ?? OrderMailImages::none();

        $orderData = Array(
            "firstname" => $order->getFirstname(),
            "lastname" => $order->getLastname(),
            "message" => $order->getMessage(),
            "phone" => $order->getPhone(),
            "email" => $order->getEMail(),
            "documentnumber" => $order->getDocumentNumber(),
            "date" => $order->getCreationDate(),
            "lineitemscount" => $order->getLineItemsCount(),
            "lineitemstotalcount" => $order->getLineItemsTotalCount(),
            "subtotal" => (string)$order->getSubTotal(),
            "total" => (string)$order->getTotal(),
            "newsletter_optin" => $order->isNewsletterOptIn() ? 1 : 0,
            // the tracking page with the number filled in, "View your order" of the shipped mails
            "trackorderurl" => $this->trackOrderUrl($order->getDocumentNumber())
        );

        if ($show_vat) {
            $orderData['tax'] = (string)$order->getTax();
        }

        if ($order->getBillingAddress() != null) {
            $orderData['billingaddress'] = Array(
                "firstname" => $order->getBillingAddress()->getFirstName(),
                "lastname" => $order->getBillingAddress()->getLastName(),
                "companyname" => $order->getBillingAddress()->getCompanyName(),
                "taxid" => $order->getBillingAddress()->getTaxId(),
                "address1" => $order->getBillingAddress()->getAddress1(),
                "address2" => $order->getBillingAddress()->getAddress2(),
                "address3" => $order->getBillingAddress()->getAddress3(),
                "zip" => $order->getBillingAddress()->getZip(),
                "city" => $order->getBillingAddress()->getCity(),
                "state" => GeoObjects::getStateName($order->getBillingAddress()->getState()),
                "stateid" => GeoObjects::getStateID($order->getBillingAddress()->getState()),
                "country" => $this->getCountryNameOrEmpty($order->getBillingAddress()->getCountry())
            );
        }

        if ($order->getShippingAddress() != null) {
            $orderData['shippingaddress'] = array(
                "firstname" => $order->getShippingAddress()->getFirstName(),
                "lastname" => $order->getShippingAddress()->getLastName(),
                "companyname" => $order->getShippingAddress()->getCompanyName(),
                "taxid" => $order->getShippingAddress()->getTaxId(),
                "address1" => $order->getShippingAddress()->getAddress1(),
                "address2" => $order->getShippingAddress()->getAddress2(),
                "address3" => $order->getShippingAddress()->getAddress3(),
                "zip" => $order->getShippingAddress()->getZip(),
                "city" => $order->getShippingAddress()->getCity(),
                "state" => GeoObjects::getStateName($order->getShippingAddress()->getState()),
                "stateid" => GeoObjects::getStateID($order->getShippingAddress()->getState()),
                "country" => $this->getCountryNameOrEmpty($order->getShippingAddress()->getCountry())
            );
        }


        // A discount has to show up in the mail, otherwise the total would not
        // add up against the listed items. There can be more than one because
        // promotions may stack.
        $promotions = Array();
        foreach ($order->getPromotionServiceLineItems() as $promotionlineitem) {
            array_push($promotions, Array(
                "name" => $promotionlineitem->getDisplayName(),
                "description" => $promotionlineitem->getDescription(),
                "price" => (string)$promotionlineitem->getPrice(),
                "code" => (string)$order->getRedeemedPromotionCode($promotionlineitem->getMethod())
            ));
        }
        $orderData['promotions'] = $promotions;

        if (null != $order->getSurchargeServiceLineItem()) {
            $orderData['surcharge'] = Array(
                "name" => $order->getSurchargeServiceLineItem()->getDisplayName(),
                "description" => $order->getSurchargeServiceLineItem()->getDescription(),
                "price" => (string)$order->getSurchargeServiceLineItem()->getPrice(),
                "content" => $this->styleMethodContent($order->getSurchargeServiceLineItem()->getMethod()->getMethodConfirmContent($order, true))
            );
        }

        if (null != $order->getShippingMethodServiceLineItem()) {
            $orderData['shipping'] = Array(
                "name" => $order->getShippingMethodServiceLineItem()->getDisplayName(),
                "description" => $order->getShippingMethodServiceLineItem()->getDescription(),
                "price" => (string)$order->getShippingMethodServiceLineItem()->getPrice(),
                "content" => $this->styleMethodContent($order->getShippingMethodServiceLineItem()->getMethod()->getMethodConfirmContent($order, true))
            );
        }

        if (null != $order->getPaymentMethod()) {
            $orderData['payment'] = Array(
                "name" => $order->getPaymentMethodServiceLineItem()->getDisplayName(),
                "description" => $order->getPaymentMethodServiceLineItem()->getDescription(),
                "price" => (string)$order->getPaymentMethodServiceLineItem()->getPrice(),
                "content" => $this->styleMethodContent($order->getPaymentMethodServiceLineItem()->getMethod()->getMethodConfirmContent($order, true))
            );
        }

        $lineitems = Array();
        $position = 0;
        /**
         * @var ImageLineitem $lineitem
         */
        foreach($order->getLineItems() as $lineitem) {
            // The picture travels inside the mail: its cid: address, or "" for a line item which
            // has none in the mail (after the first 50, or when its thumbnail could not be had).
            // thumburl, thumburl_large and imageurl name the same picture, 160 pixels wide: a
            // template of a site owner prints thumburl without a width, the shipped mails print
            // thumburl_large 96 pixels wide. Until 7.0.0 they were addresses of the mail thumbnail
            // route (thumburl_large the double size, imageurl until then the large image).
            $picture = $images->addressAt($position++);
            $lineitemData = Array(
                "quantity"  => $lineitem->getQuantity(),
                "price" => (string)$lineitem->getPrice(),
                "priceincluded" => (string)$lineitem->isPriceIncluded()?1:0,
                // the price per item which applied; "" when the items cost different amounts
                // (packages, free items) - until 7.0.0 the price of the format, also where the
                // scale prices had lowered the price of the line
                "singleprice" => (string) ($lineitem->getPricePerItem() ?? ''),
                "foldername" => $lineitem->getFolderName(),
                "filename" => $lineitem->getFileName(),
                "original_filename" => $lineitem->getOriginalFilename(),
                "original_filetitle" => $lineitem->getFileTitle(),
                "original_filecaption" => $lineitem->getFileCaption(),
                "buyernote" => $lineitem->getBuyerNote(),
                "imagetype" => $lineitem->getImageType()==null?'' : Array("name"  => $lineitem->getImageType()->getDisplayName()),
                "thumburl" => $picture,
                "thumburl_large" => $picture,
                "imageurl" => $picture
            );
            array_push($lineitems, $lineitemData);
        }

        $orderData['imagelineitems'] = $lineitems;

        // 1 when every line item is of a digital format: nothing is shipped, the buyer downloads
        // the files, and the shipped mails say so instead of talking about shipping (#1986). A line
        // item whose format is gone counts as a print, so such an order keeps the shipping text.
        $orderData['digitalonly'] = $this->isDigitalOnly($order) ? 1 : 0;

        return $orderData;
    }

    /**
     * Does the order hold digital items only? An order without line items does not.
     *
     * @param $order Order
     */
    private function isDigitalOnly($order): bool {
        $lineitems = $order->getLineItems();
        if (empty($lineitems)) {
            return false;
        }

        foreach ($lineitems as $lineitem) {
            $format = $lineitem->getImageType();
            if ($format === null || !$format->isDigital()) {
                return false;
            }
        }

        return true;
    }

}
