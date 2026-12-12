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
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\OrderManager;

defined('ABSPATH') || exit;

/**
 * *My orders*: the orders of a member, newest first. It is the data preparation of
 * Site\Controller\OrdersController and Site\View\Orders\HtmlView of the Joomla component as a
 * class which names no platform (PageResult says what a page assembler is).
 *
 * | The request                | Answer                                   |
 * |----------------------------|------------------------------------------|
 * | the visitor is a guest     | Redirect to the tracking page            |
 * | a member without an order  | the layout `empty`                       |
 * | a member                   | the layout `default`, with the orders    |
 *
 * The page is for members: a guest finds an order again on the tracking page (TrackOrderPage),
 * by its number and the email address. Every answer is kept out of every cache, the redirect
 * included (ApplicationInterface::doNotCache()). The properties are `config` and `items` (the
 * orders, as objects of the kind Order). The head holds the title of the placement, " - " and the
 * name of the page, and a step in the breadcrumbs unless the placement is the page itself.
 *
 * The orders come from where the shell says: Joomla hands in the page of its list model, which
 * is the one with a paging; the default is every order of the visitor (OrderManager::getOrders()).
 * The paging is the shell's property beside the answer.
 */
final class OrdersPage
{
    /** @var callable(): array */
    private $orders;

    /**
     * @param null|callable(): array $orders the orders to show, as objects of the kind Order; without it all of the visitor
     */
    public function __construct(?callable $orders = null)
    {
        $this->orders = $orders ?? static fn (): array => OrderManager::getInstance()->getOrders();
    }

    public function assemble(Placement $placement): PageResult
    {
        Container::application()->doNotCache();

        if (Container::identity()->current()->isGuest()) {
            return Redirect::to(Route::createTrackOrderRoute());
        }

        $config = $placement->configuration();
        $items = array_values(($this->orders)());

        if ($placement->hasPage()) {
            $config->set('page_heading', $config->getMenuItem()->getPageTitle());
        }

        $head = new Head();
        $name = Container::translator()->t('COM_EVENTGALLERY_ORDERS_PATH');
        if (!($placement->isOwn() && $placement->view() === 'orders')) {
            $head->addBreadcrumb($name);
        }
        $head->setTitle($config->getMenuItem()->getPageTitle() . ' - ' . $name);

        return new Render(count($items) == 0 ? 'empty' : 'default', ['config' => $config, 'items' => $items], $head);
    }
}
