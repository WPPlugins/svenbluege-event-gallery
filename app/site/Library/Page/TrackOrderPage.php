<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteForms;
use Svenbluege\Component\Eventgallery\Site\Library\Form\SiteFormsInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * The tracking page: the form which asks for an order number and the email address of the order,
 * and the order it finds. It is what Site\Model\TrackorderModel, Site\Controller\TrackorderController
 * and Site\View\Trackorder\HtmlView of the Joomla component did, as a class which names no
 * platform (PageResult says what a page assembler is). It is security code: the order page shows
 * the address, the phone number and the download links of the order.
 *
 * **The lookup** (lookup()) is the only way to an order here, and it is limited. The numbers of
 * the orders are handed out one after the other, so the email address is all a visitor has to
 * guess; a lookup which names both costs an attempt (AttemptLimit, context `trackorder`, per
 * origin) which is taken before anything is compared and given back when the address is right.
 * A visitor who used up the budget gets no order, whatever he sends. Nothing entered is nothing
 * looked up: the empty form costs no attempt. The same lookup - the same number and address - is
 * only counted once per page object, because the form is checked and the order is then shown by
 * the same request. The addresses are compared with `hash_equals()`.
 *
 * **There is no form token** on purpose: the links of the mails of PayPal and Stripe carry the
 * number and the address and are opened from a mail client, which has no token; the limit guards
 * the lookup instead. The link of an order mail ("View your order") carries the number only.
 *
 * **The form was sent** (search()): a visitor who is blocked, and one whose data matches no order,
 * is sent back to the form with the sentence which says so (a FormAnswer); one whose data matches
 * the order gets no answer here - the shell shows the page (assemble()) with the layout `order`. What
 * he typed is the shell's to remember for the form it shows again (assemble() takes it).
 *
 * **The page**: the layout `order` for a found order if the request asked for it, else `default`
 * (the forms: the lookup, and the login of the platform, which is the shell's). It never goes into
 * a cache. The properties are `config`, `item` (the order, or null) and `form` (the lookup form,
 * filled with what the visitor typed when no order was found, else with the number of the
 * address). The head holds the title of the placement, " - " and the name of the page, a step in the breadcrumbs unless
 * the placement is the tracking page itself, and the order number for a found order.
 */
final class TrackOrderPage
{
    /** The name under which the failed lookups of this form are counted. */
    public const ATTEMPT_CONTEXT = 'trackorder';

    /** @var callable(string): ?Order */
    private $orders;

    private SiteFormsInterface $forms;

    /** @var array<string, ?Order> the lookups of this page object, by what was asked */
    private array $found = [];

    /**
     * @param null|callable(string): ?Order $orders the order with a document number, null when there is none; without it OrderManager
     * @param SiteFormsInterface|null       $forms  where the form comes from; without it the engine
     */
    public function __construct(?callable $orders = null, ?SiteFormsInterface $forms = null)
    {
        $this->orders = $orders ?? static fn (string $number): ?Order => OrderManager::getInstance()->getOrderByDocumentNo($number);
        $this->forms = $forms ?? new SiteForms();
    }

    /** Whether the visitor used up his attempts. */
    public static function isBlocked(): bool
    {
        return AttemptLimit::isBlocked(self::ATTEMPT_CONTEXT, COM_EVENTGALLERY_MAX_TRACKORDER_ATTEMPTS_PER_HOUR);
    }

    /**
     * @return Order|null the order, or null if the credentials do not match one
     */
    public function lookup(string $number, string $email): ?Order
    {
        $key = $number . "\0" . $email;

        if (!array_key_exists($key, $this->found)) {
            $this->found[$key] = $this->find($number, $email);
        }

        return $this->found[$key];
    }

    private function find(string $number, string $email): ?Order
    {
        // The tracking page renders without any input, so an empty form must not count.
        if ($number === '' || $email === '') {
            return null;
        }

        // The attempt is taken before the lookup, so a burst of parallel requests counts itself
        // instead of every one of them passing the same counter.
        if (!AttemptLimit::reserveAttempt(self::ATTEMPT_CONTEXT, COM_EVENTGALLERY_MAX_TRACKORDER_ATTEMPTS_PER_HOUR)) {
            return null;
        }

        $order = ($this->orders)($number);

        // hash_equals because the address is the part an attacker has to guess: a comparison which
        // stops at the first differing character tells them how far they got.
        if (null == $order || !hash_equals((string) $order->getEMail(), $email)) {
            // the attempt stays used up
            return null;
        }

        AttemptLimit::releaseAttempt(self::ATTEMPT_CONTEXT);

        return $order;
    }

    /**
     * The form was sent.
     *
     * @return FormAnswer|null the visitor goes back to the form with a sentence; null when the data
     *                         matches an order and the shell shows it
     */
    public function search(string $number, string $email): ?FormAnswer
    {
        $back = Redirect::to(Route::createTrackOrderRoute());

        if (self::isBlocked()) {
            return FormAnswer::refused($back, Container::translator()->t('COM_EVENTGALLERY_TRACKORDER_TOO_MANY_ATTEMPTS'));
        }

        if (empty($number) || empty($email) || $this->lookup($number, $email) === null) {
            return FormAnswer::refused($back, Container::translator()->t('COM_EVENTGALLERY_TRACKORDER_NOTFOUND'));
        }

        return null;
    }

    /**
     * What the form shows: what the visitor typed when no order was found, else the number the
     * address carries - the link of an order mail names nothing else, so the buyer only types the
     * email address.
     *
     * @param array<string, mixed> $remembered what the shell kept of the last form
     * @return array<string, mixed>
     */
    public static function formData(array $remembered, string $numberOfTheAddress): array
    {
        if (!empty($remembered)) {
            return $remembered;
        }

        $number = trim($numberOfTheAddress);

        return $number !== '' ? ['orderid' => $number] : [];
    }

    /**
     * @param string               $layout     the layout of the request (`order` after the form was sent)
     * @param string               $number     the order number of the request: what was typed, or the address carries
     * @param string               $email      the email address of the request
     * @param array<string, mixed> $remembered what the shell kept of the last form, shown once
     */
    public function assemble(Placement $placement, string $layout, string $number, string $email, array $remembered = []): PageResult
    {
        Container::application()->doNotCache();

        $config = $placement->configuration();
        $item = $this->lookup($number, $email);

        $form = $this->forms->form('trackorder');
        $form->bind(self::formData($remembered, $number));

        $translator = Container::translator();
        $name = $translator->t('COM_EVENTGALLERY_TRACKORDER_PATH');

        if ($placement->hasPage()) {
            $config->set('page_heading', $config->getMenuItem()->getPageTitle());
        }

        $head = new Head();
        if (!($placement->isOwn() && $placement->view() === 'trackorder')) {
            $head->addBreadcrumb($name);
        }
        if ($item) {
            $head->addBreadcrumb($translator->t('COM_EVENTGALLERY_ORDER_HEADLINE', $item->getDocumentNumber()));
        }
        $head->setTitle($config->getMenuItem()->getPageTitle() . ' - ' . $name);

        return new Render($item ? $layout : 'default', ['config' => $config, 'item' => $item, 'form' => $form], $head);
    }
}
