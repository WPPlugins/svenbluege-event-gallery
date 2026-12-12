<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;

defined('ABSPATH') || exit;

/**
 * The cart page: the lines of the cart of the visitor with their totals, the empty cart and
 * the page of a shop which is switched off. It is the data preparation of
 * Site\View\Cart\HtmlView of the Joomla component as a class which names no platform
 * (PageResult says what a page assembler is).
 *
 * | The request                                  | Layout     |
 * |----------------------------------------------|------------|
 * | the shop is switched off (option *use_cart*) | `disabled` |
 * | otherwise, a cart without lines or no cart   | `empty`    |
 * | otherwise                                    | `default`  |
 *
 * The switched-off shop wins over the empty cart. The answer is always a Render and never
 * cached: the page is this visitor's (ApplicationInterface::doNotCache()).
 *
 * The cart comes from where the shell says: on Joomla the cart of the session, which a visit
 * makes; shared code reads the cart the visitor already has and makes none
 * (CartManager::cartOfTheVisitor()), so a guest who only looks leaves no row and no cookie. A
 * visitor without a cart sees the empty cart.
 *
 * The head: the title of the placement, then " - " and the name of the page (the platform adds
 * the name of the site), and a step in the breadcrumbs, unless the placement is the cart
 * itself. The properties are what `tmpl/cart/*.php` reads:
 *
 * - `config`: the configuration of the placement;
 * - `cart`: the cart; none for a visitor who has none.
 */
final class CartPage
{
    /** @var callable(): ?Cart */
    private $cart;

    /**
     * @param null|callable(): ?Cart $cart the cart of the visitor, null when there is none;
     *                                     without it the cart a visitor already has
     */
    public function __construct(?callable $cart = null)
    {
        $this->cart = $cart ?? static fn (): ?Cart => CartManager::getInstance()->cartOfTheVisitor();
    }

    public function assemble(Placement $placement): PageResult
    {
        $config = $placement->configuration();
        $cart = ($this->cart)();

        Container::application()->doNotCache();

        $layout = 'default';
        if ($cart === null || $cart->getLineItemsCount() == 0) {
            $layout = 'empty';
        }
        // a shop which is switched off says that, whatever the cart holds
        if (!$config->getCart()->doUseCart()) {
            $layout = 'disabled';
        }

        $head = new Head();
        $name = Container::translator()->t('COM_EVENTGALLERY_CART_PATH');
        if (!($placement->isOwn() && $placement->view() === 'cart')) {
            $head->addBreadcrumb($name);
        }
        $head->setTitle($config->getMenuItem()->getPageTitle() . ' - ' . $name);

        return new Render($layout, ['config' => $config, 'cart' => $cart], $head);
    }
}
