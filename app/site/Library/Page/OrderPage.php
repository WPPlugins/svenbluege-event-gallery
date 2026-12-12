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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Order;

defined('ABSPATH') || exit;

/**
 * One order of a member, from the list of *My orders* (OrdersPage). It is the data preparation of
 * Site\Controller\OrderController, Site\Model\OrderModel and Site\View\Order\HtmlView of the
 * Joomla component as a class which names no platform (PageResult says what a page assembler is).
 * It is security code: the order page shows the address, the phone number and the download links.
 *
 * | The request                                          | Answer                          |
 * |------------------------------------------------------|---------------------------------|
 * | the visitor is a guest                               | Redirect to the tracking page   |
 * | no such order, or an order of somebody else          | NotFound                        |
 * | the order of the member                              | the layout `default`            |
 *
 * **Only the owner sees an order**: its `userid` is the id of the member. A guest never gets
 * here - he finds an order again on the tracking page, by its number and his email address
 * (TrackOrderPage), which is limited -, and the order of somebody else answers like an order which
 * does not exist, so a number says nothing. Every answer is kept out of every cache, the
 * redirect and the refusal included (ApplicationInterface::doNotCache()).
 *
 * The properties are `config` and `item` (the order). The head holds the title of the placement,
 * " - " and the name of the tracking page (as it always did), the step *My orders* with its link
 * unless the placement is the list itself, and the order number.
 */
final class OrderPage
{
    /** @var callable(string): ?Order */
    private $orders;

    /**
     * @param null|callable(string): ?Order $orders the order with an id, null when there is none; without it the factory
     */
    public function __construct(?callable $orders = null)
    {
        $this->orders = $orders ?? static fn (string $id): ?Order => OrderFactory::getInstance()->getOrderById($id);
    }

    /**
     * @param string $id the id of the order, as the address of the list carries it
     */
    public function assemble(Placement $placement, string $id): PageResult
    {
        Container::application()->doNotCache();

        $visitor = Container::identity()->current();
        if ($visitor->isGuest()) {
            return Redirect::to(Route::createTrackOrderRoute());
        }

        $order = ($this->orders)($id);
        if ($order === null || $visitor->id() != $order->getUserId()) {
            return new NotFound(Container::translator()->t('COM_EVENTGALLERY_TRACKORDER_NOTFOUND'));
        }

        $config = $placement->configuration();
        if ($placement->hasPage()) {
            $config->set('page_heading', $config->getMenuItem()->getPageTitle());
        }

        $translator = Container::translator();
        $head = new Head();
        if (!($placement->isOwn() && $placement->view() === 'orders')) {
            $head->addBreadcrumb($translator->t('COM_EVENTGALLERY_ORDERS_PATH'), Container::urlBuilder()->url(Route::createOrdersRoute()));
        }
        $head->addBreadcrumb($translator->t('COM_EVENTGALLERY_ORDER_HEADLINE', $order->getDocumentNumber()));
        $head->setTitle($config->getMenuItem()->getPageTitle() . ' - ' . $translator->t('COM_EVENTGALLERY_TRACKORDER_PATH'));

        return new Render('default', ['config' => $config, 'item' => $order], $head);
    }
}
