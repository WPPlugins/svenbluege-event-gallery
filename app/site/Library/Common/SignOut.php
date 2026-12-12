<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;

defined('ABSPATH') || exit;

/**
 * What the sign-out of a user on the site does on both platforms: the browser forgets the
 * state of the visitor - the unlocked events, the chooser and the owner of the cart - and loses
 * the cookie (Port\VisitorStateInterface::forget()). The next person at the browser gets no
 * cart, address or event of the user. The cart stays in the database; nobody finds it again
 * (decisions/visitor-state.md). Joomla calls it from plg_user_eventgallery, WordPress on
 * wp_logout.
 */
final class SignOut
{
    public static function forgetTheVisitor(): void
    {
        Container::visitorState()->forget();
        // the rest of this request finds no cart of the user either
        CartManager::getInstance()->forgetCarts();
    }
}
