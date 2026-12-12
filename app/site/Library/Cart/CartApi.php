<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Cart;

use Svenbluege\Component\Eventgallery\Site\Library\Access\Decision;
use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\CartManager;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\PromotionManager;
use Svenbluege\Component\Eventgallery\Site\Library\Pricing\ScalePriceState;
use Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface;

defined('ABSPATH') || exit;

/**
 * The cart as the scripts reach it: one service with an explicit list of actions, which every
 * shell calls - the cart controller of Joomla, the REST routes of WordPress (slice 3).
 *
 * On Joomla every public method of a controller is a task; a shell which maps addresses to
 * actions needs a list it can trust, and ACTIONS is that list. An action takes its input as an
 * array of the values the request named, read and filtered by the shell (a text with the
 * filter of a text, the items of a bulk add decoded), and answers a value (CartAnswer): the
 * data of the JSON answer, an error with its status, or the fragment of a dialog.
 *
 * What is not here is the shell's: the form token (a refused token is answered before an
 * action runs), how the answer is encoded and sent, and where a page goes afterwards. The
 * fragments - the rows of the cart page, its summary, the scale prices of a format, the format
 * dialogs - are rendered with the view context the shell hands in, whose configuration is the
 * one of the page, so a fragment looks like the page.
 *
 * Every action works on the cart of the visitor (CartManager::getCart()): a line item is
 * looked up inside it, so no request reaches another visitor's cart, and the prices are the
 * ones the cart calculates, never one the request names. What only reads makes no cart
 * (CartManager::cartOfTheVisitor()): the cart JSON and the format dialogs of a visitor without
 * one answer the empty cart and leave no owner, no cookie and no row. A change is refused with
 * 403 while the shop is switched off, and an image the visitor may not buy is refused before a
 * cart is made for him.
 */
final class CartApi
{
    /** The actions, by the names the shells map their addresses to. */
    public const ACTIONS = [
        'get',
        'add',
        'addBulk',
        'remove',
        'updateLine',
        'clear',
        'copyLine',
        'dialog',
        'dialogMulti',
        'applyCode',
        'removeCode',
    ];

    /**
     * The actions which only read. Every other action changes the cart, and a shell runs it only
     * for a POST which carries the form token of the visitor (on Joomla checkJsonToken() and
     * checkFormToken()) - removeCode included, which was a link with the token in its address
     * until 7.0.0. A read needs no token; the format dialog of several images is opened with a
     * POST only because a long selection does not fit into an address.
     */
    public const READS = ['get', 'dialog', 'dialogMulti'];

    /**
     * Whether an action changes the cart: the shell answers it only for a POST with the token.
     */
    public static function changesTheCart(string $action): bool
    {
        return in_array($action, self::ACTIONS, true) && !in_array($action, self::READS, true);
    }

    /**
     * @param ViewContextInterface|null $view what renders the fragments; an action which renders
     *                                        one without it is a mistake of the shell
     */
    public function __construct(private readonly ?ViewContextInterface $view = null)
    {
    }

    /**
     * Runs one action.
     *
     * @param string               $action one of ACTIONS
     * @param array<string, mixed> $input  the values of the request the action reads
     *
     * @throws \InvalidArgumentException for an action which is not in ACTIONS
     */
    public function handle(string $action, array $input = []): CartAnswer
    {
        if (!in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('The cart has no action ' . json_encode($action, Quoted::FLAGS) . '.');
        }

        // the shop switched off changes no cart, also not one the visitor had before
        if (self::changesTheCart($action) && !Main::getInstance()->getCart()->doUseCart()) {
            return CartAnswer::error(403, Container::translator()->t('COM_EVENTGALLERY_CART_DISABLED'));
        }

        return $this->$action($input);
    }

    /** The cart JSON: of the cart the visitor has, the empty one without - and no cart is made. */
    private function get(array $input): CartAnswer
    {
        return CartAnswer::data(self::cartData(CartManager::getInstance()->cartOfTheVisitor()));
    }

    /**
     * Sets the quantity of an image in a format (the format dialog of one image): folder, file,
     * quantity (1 without one), imagetypeid. An entry without a folder or a file changes
     * nothing. For a format with scale prices the answer carries them rendered anew for that
     * image, `scaleprice: {imagetypeid, price, html}`, so the dialog shows the tier the new
     * quantity is in. Cart::addItem() checks that the image may be bought in that format.
     *
     * An image the visitor may not buy (ImageAccess::canBuyNamed(), the event asked first) is a
     * 403 before a cart is made for him; a format the image is not sold in, or a file the event
     * does not have, a 400 which changes nothing.
     */
    private function add(array $input): CartAnswer
    {
        $folder = self::text($input, 'folder');
        $file = self::text($input, 'file');
        $quantity = $input['quantity'] ?? 1;
        $imagetypeid = $input['imagetypeid'] ?? null;

        // the names are texts: an event or a file named `0` is one
        $named = $folder !== null && $folder !== '' && $file !== null && $file !== '';
        if ($named) {
            $refused = self::refusal(ImageAccess::getInstance()->canBuyNamed($folder, $file));
            if ($refused !== null) {
                return $refused;
            }
        }

        $cartMgr = CartManager::getInstance();
        if (!$named) {
            // nothing to add: nothing makes a cart
            return CartAnswer::data(self::cartData($cartMgr->cartOfTheVisitor()));
        }
        // also before the cart is made: no number below 0, no text, no number above the maximum
        // (0 takes the image out of the cart, like in updateLine())
        if (!is_scalar($quantity) || !ctype_digit((string) $quantity) || (int) $quantity > Cart::MAX_QUANTITY) {
            return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR'), self::cartData($cartMgr->cartOfTheVisitor()));
        }
        try {
            // before the cart is made: a format the image is not sold in, or a file the event
            // does not have, must not leave an empty cart and a cookie behind
            Cart::checkItem($folder, $file, $imagetypeid);
        } catch (\Exception $notAdded) {
            return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR'), self::cartData($cartMgr->cartOfTheVisitor()));
        }

        $cart = $cartMgr->getCart();
        $added = false;
        try {
            $cart->addItem($folder, $file, $quantity, $imagetypeid, true, false);
        } catch (\Exception $notAdded) {
            return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR'), self::cartData($cart));
        }
        $added = true;
        $cartMgr->calculateCart();

        $data = self::cartData($cart);
        if ($added && !empty($imagetypeid)) {
            $scalePrice = $this->scalePrice($cart, $folder, $file, (int) $imagetypeid);
            if ($scalePrice !== null) {
                $data['scaleprice'] = $scalePrice;
            }
        }

        return CartAnswer::data($data);
    }

    /**
     * Adds several images with one request: items, a list of entries with folder, file,
     * imagetypeid and quantity (anything else than a list is refused with 400). The quantities
     * are added to what is in the cart. The answer is the cart JSON plus `bulk`: how many
     * entries went in and how many images could not be added.
     */
    private function addBulk(array $input): CartAnswer
    {
        $items = $input['items'] ?? null;
        if (!is_array($items)) {
            return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR'));
        }

        $cartMgr = CartManager::getInstance();

        // Nothing which may be bought, nothing which makes a cart: a wrong format, an event
        // outside the shop or closed to the visitor, an image which is not there leave no empty
        // cart and no cookie behind. The counts are those addItems() would have answered.
        $entries = Cart::aggregateItems($items);
        $buyable = false;
        foreach ($entries as $entry) {
            if ($entry['quantity'] > Cart::MAX_QUANTITY) {
                continue;
            }
            try {
                Cart::checkItem($entry['folder'], $entry['file'], $entry['imagetypeid']);
                $buyable = true;
                break;
            } catch (\Exception $notBuyable) {
                // the next entry
            }
        }
        if (!$buyable) {
            $images = [];
            foreach ($entries as $entry) {
                $images[$entry['folder'] . '|' . $entry['file']] = true;
            }
            $data = self::cartData($cartMgr->cartOfTheVisitor());
            $data['bulk'] = ['added' => 0, 'failed' => count($images)];

            return CartAnswer::data($data);
        }

        $cart = $cartMgr->getCart();
        $result = $cart->addItems($items);
        $cartMgr->calculateCart();

        $data = self::cartData($cart);
        $data['bulk'] = ['added' => $result['added'], 'failed' => count($result['failed'])];

        return CartAnswer::data($data);
    }

    /** Takes a line item (lineitemid) out of the cart; an unknown one changes nothing. */
    private function remove(array $input): CartAnswer
    {
        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->getCart();
        $cart->deleteLineItem(self::text($input, 'lineitemid'));
        $cartMgr->calculateCart();

        return CartAnswer::data(self::cartData($cart));
    }

    /**
     * Changes one line item of the cart page: lineitemid and any of quantity (0 removes the
     * item), imagetypeid and comment (a text the shell filtered: markup is stripped). The answer
     * is the one of the cart page (pageData()). A format the file may not be ordered in is not
     * taken (ImageLineitem::setImageType()); the answer then carries `notice`. An unknown line
     * item is a 404.
     */
    private function updateLine(array $input): CartAnswer
    {
        $lineitemid = self::text($input, 'lineitemid') ?? '';

        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->getCart();

        /* @var ImageLineitem $lineitem */
        $lineitem = $cart->getLineItem($lineitemid);
        if ($lineitem == null) {
            return CartAnswer::error(404, Container::translator()->t('COM_EVENTGALLERY_CART_LINEITEM_NOT_FOUND'));
        }

        $quantity = $input['quantity'] ?? null;
        $removed = false;
        $notice = null;
        if ($quantity !== null) {
            $quantity = max(0, (int) $quantity);
            if ($quantity > Cart::MAX_QUANTITY) {
                // nothing of the request is taken
                return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PRODUCT_BUY_IMAGES_CART_ERROR'), $this->pageData($cart));
            }
            if ($quantity == 0) {
                $cart->deleteLineItem($lineitemid);
                $removed = true;
            } else {
                $lineitem->setQuantity($quantity);
            }
        }

        if (!$removed) {
            // the id of a format is a number of the database
            $imagetypeid = (int) ($input['imagetypeid'] ?? 0);
            if ($imagetypeid > 0 && !$lineitem->setImageType($imagetypeid)) {
                $notice = Container::translator()->t('COM_EVENTGALLERY_CART_FORMAT_NOT_AVAILABLE');
            }

            $comment = self::text($input, 'comment');
            if ($comment !== null) {
                $lineitem->setBuyerNote($comment);
            }
        }

        $cart->_updateLineItemContainer();
        $cartMgr->calculateCart();

        return CartAnswer::data($this->pageData($cart, $notice));
    }

    /** Empties the cart. Answers like updateLine(). */
    private function clear(array $input): CartAnswer
    {
        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->getCart();

        $ids = [];
        foreach ($cart->getLineItems() as $lineitem) {
            $ids[] = $lineitem->getId();
        }
        $cart->deleteLineItems($ids);
        $cartMgr->calculateCart();

        return CartAnswer::data($this->pageData($cart));
    }

    /**
     * Copies one line item (lineitemid): a second row of the same image with the quantity 1, so
     * the buyer can order it in another format too. An unknown line item copies nothing.
     * Answers like updateLine(), the copy among the rows.
     */
    private function copyLine(array $input): CartAnswer
    {
        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->getCart();
        $cart->cloneLineItem(self::text($input, 'lineitemid') ?? '');
        $cartMgr->calculateCart();

        return CartAnswer::data($this->pageData($cart));
    }

    /**
     * The format dialog of one image: folder and file. The event is asked before the file
     * (ImageAccess::canBuyNamed()), so the answer is the same for every name of an event the
     * visitor may not buy from: 403. The fragment is `imageset/imagesetselection`, with the file
     * in the view context.
     */
    private function dialog(array $input): CartAnswer
    {
        $view = $this->view();
        $folder = self::text($input, 'folder') ?? '';
        $file = self::text($input, 'file') ?? '';

        $refused = self::refusal($view->access()->canBuyNamed($folder, $file));
        if ($refused !== null) {
            return $refused;
        }

        $view->file = FileFactory::getInstance()->getFile($folder, $file);

        return CartAnswer::fragment('imageset/imagesetselection');
    }

    /**
     * The format dialog of several images: items, the list of entries with folder and file
     * (FormatSelection::items()). The fragment is `imageset/imagesetselection_multi`, with the
     * selection in the view context: files, imagetypegroups, unavailableImageTypes,
     * commonImageTypeCount, imageset - and no single file.
     */
    private function dialogMulti(array $input): CartAnswer
    {
        $view = $this->view();
        $selection = FormatSelection::of(FormatSelection::items($input['items'] ?? null), $view->access());

        $view->files = $selection->files;
        $view->imagetypegroups = $selection->imagetypegroups;
        $view->unavailableImageTypes = $selection->unavailableImageTypes;
        $view->commonImageTypeCount = $selection->commonImageTypeCount;
        $view->imageset = $selection->imageset();
        $view->file = null;

        return CartAnswer::fragment('imageset/imagesetselection_multi');
    }

    /**
     * Applies a promotion code (promotioncode). The cart is calculated before the code is
     * checked: a condition like a minimum cart value is compared with the stored subtotal, which
     * is only right once the cart was calculated. A refused code is a 400 with the reason; the
     * answer of an applied one says so.
     */
    private function applyCode(array $input): CartAnswer
    {
        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->cartOfTheVisitor();
        if ($cart === null) {
            // a code applies to a cart: a visitor who has none gets no cart for it - and no attempt
            // of his budget is spent on a code nobody looked at
            return CartAnswer::error(400, Container::translator()->t('COM_EVENTGALLERY_PROMOTION_CODE_CONDITIONS_NOT_MET'), self::cartData(null));
        }

        $cartMgr->calculateCart();

        try {
            PromotionManager::getInstance()->applyCode($cart, self::text($input, 'promotioncode'));
            $cartMgr->calculateCart();
        } catch (\Exception $e) {
            return CartAnswer::error(400, $e->getMessage(), self::cartData($cart));
        }

        return CartAnswer::data(self::cartData($cart), Container::translator()->t('COM_EVENTGALLERY_PROMOTION_CODE_APPLIED'));
    }

    /**
     * Removes a promotion code (promotioncode) from the cart. It changes the cart: the shell
     * runs it for a POST with the token only, never for a link (changesTheCart()).
     */
    private function removeCode(array $input): CartAnswer
    {
        $cartMgr = CartManager::getInstance();
        $cart = $cartMgr->cartOfTheVisitor();
        if ($cart === null) {
            // nothing to take a code out of, and nothing which makes a cart
            return CartAnswer::data(self::cartData(null));
        }

        PromotionManager::getInstance()->removeCode($cart, self::text($input, 'promotioncode'));
        $cartMgr->calculateCart();

        return CartAnswer::data(self::cartData($cart));
    }

    /**
     * The cart as the scripts see it: the line items plus a summary with the totals, so the mini
     * cart and the format dialog can show them without adding the prices up themselves.
     *
     * @return array{cart: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public static function cartData(?Cart $cart): array
    {
        $items = array();
        if (isset($cart)) {
            foreach ($cart->getLineItems() as $lineitem) {
                /* @var $lineitem ImageLineitem */
                $items[] = array(
                    'file' => $lineitem->getFileName(),
                    'folder' => $lineitem->getFolderName(),
                    'count' => $lineitem->getQuantity(),
                    'singleprice' => $lineitem->getSinglePrice(),
                    'price' => $lineitem->getPrice()->getAmount(),
                    'lineitemid' => $lineitem->getId(),
                    'typeid' => $lineitem->getImageType()->getId(),
                    'imagetag' => $lineitem->getMiniCartThumb()
                );
            }
        }

        $summary = array(
            'itemCount' => 0,
            'lineItemCount' => 0,
            'subtotal' => '',
            'subtotalAmount' => 0,
            'total' => '',
            'totalAmount' => 0,
            'currency' => ''
        );

        if (isset($cart)) {
            $subtotal = $cart->getSubTotal();
            $total = $cart->getTotal();
            $summary = array(
                'itemCount' => $cart->getLineItemsTotalCount(),
                'lineItemCount' => $cart->getLineItemsCount(),
                'subtotal' => (string) $subtotal,
                'subtotalAmount' => $subtotal->getAmount(),
                'total' => (string) $total,
                'totalAmount' => $total->getAmount(),
                'currency' => $subtotal->getCurrencyCode()
            );
        }

        return array('cart' => $items, 'summary' => $summary);
    }

    /**
     * The cart JSON plus the rows and the summary of the cart page, rendered with the snippets
     * the page uses, so both always look the same: `rows` by the id of the line item (an object
     * even when empty), `summaryHtml`, and `notice` when there is one.
     *
     * @return array<string, mixed>
     */
    private function pageData(Cart $cart, ?string $notice = null): array
    {
        $data = self::cartData($cart);
        $view = $this->view();

        $rows = [];
        foreach ($cart->getLineItems() as $lineitem) {
            $view->lineitem = $lineitem;
            $rows[$lineitem->getId()] = $view->snippet('cart/lineitem');
        }

        $view->lineitemcontainer = $cart;
        $view->edit = false;

        // an object even when empty; a list would come back as [] to the script
        $data['rows'] = (object) $rows;
        $data['summaryHtml'] = $view->snippet('order/total');
        if ($notice !== null) {
            $data['notice'] = $notice;
        }

        return $data;
    }

    /**
     * The scale prices of a format for an image as the format dialog shows them, rendered with
     * the snippets of the dialog; null for a format without scale prices.
     *
     * @return array{imagetypeid: int, price: string, html: string}|null
     */
    private function scalePrice(Cart $cart, string $folder, string $file, int $imagetypeid): ?array
    {
        $imageType = ImageTypeFactory::getInstance()->getImagetypeById($imagetypeid);
        if ($imageType == null || count($imageType->getScalePrices()) == 0) {
            return null;
        }

        $view = $this->view();
        $view->imagetype = $imageType;
        $view->showstar = false;
        $view->scalestate = ScalePriceState::inCart($imageType, $cart, $folder, $file);

        return [
            'imagetypeid' => (int) $imageType->getId(),
            'price' => trim($view->snippet('imageset/scaleprice/price')),
            'html' => trim($view->snippet('imageset/scaleprice/default')),
        ];
    }

    /**
     * The answer to an image the visitor may not buy: 403, with the sentence of a switched off
     * shop or of an event the visitor has no access to - the same for every name of the event.
     */
    private static function refusal(Decision $decision): ?CartAnswer
    {
        if ($decision->allowed) {
            return null;
        }

        return CartAnswer::error(403, Container::translator()->t($decision->because(Reason::CART_OFF) ? 'COM_EVENTGALLERY_CART_DISABLED' : 'COM_EVENTGALLERY_EVENT_NOACCESS'));
    }

    private function view(): ViewContextInterface
    {
        if ($this->view === null) {
            throw new \LogicException('An action of the cart which renders a fragment needs the view context of the page.');
        }

        return $this->view;
    }

    /**
     * A value of the input as a text, as the shell read it; null when it is not there.
     */
    private static function text(array $input, string $name): ?string
    {
        return isset($input[$name]) ? (string) $input[$name] : null;
    }
}
