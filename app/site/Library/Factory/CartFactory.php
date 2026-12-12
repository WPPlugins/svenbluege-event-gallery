<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Identifier;

defined('ABSPATH') || exit;
/**
 * @extends AbstractFactory<CartFactory>
 */
class CartFactory extends AbstractFactory
{

    /**
     * Trys to find a cart for the given user.
     *
     * @param $userId
     * @return Cart()
     */
    public function getCartByUserId($userId) {
        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('c.*');
        $query->from('#__eventgallery_cart as c');
        $query->where('c.statusid is null');
        $query->where('c.userid = :userid')
            ->bind(':userid', $userId);
        $db->setQuery($query);

        $object = $db->loadObject();
        if (null == $object) {
            return null;
        }
        return new Cart($object);
    }

    /**
     * @param $id
     * @return Cart()|null
     */
    public function getCartById($id) {
        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('c.*');
        $query->from('#__eventgallery_cart as c');
        $query->where('c.id = :id')
            ->bind(':id', $id);
        $db->setQuery($query);

        $object = $db->loadObject();
        if (null == $object) {
            return null;
        }
        return new Cart($object);
    }

    /**
     * The columns of a cart row. A new cart goes to the records of the platform with every
     * column empty but its id and its owner, as the empty table record handed them in before:
     * the cart the factory returns knows no value the database filled in.
     */
    private const COLUMNS = [
        'id', 'documentno', 'userid', 'email', 'phone', 'firstname', 'lastname', 'statusid',
        'subtotal', 'subtotalcurrency', 'total', 'totalcurrency', 'billingaddressid',
        'shippingaddressid', 'message', 'modified', 'created', 'newsletter_optin', 'promotioncodes',
    ];

    /**
     * creates a cart for the given user.
     *
     * @param string $userId the owner of the cart (Port\VisitorStateInterface::cartOwner())
     * @return Cart
     * @throws \Exception
     */
    public function createCart($userId) {
        $db = $this->db;
        $uuid = Identifier::create(Identifier::CART);

        // The row is inserted with its id first: the id is no number the database counts, and
        // a record without a row of its id would be stored as an update of nothing.
        $query = $db->getQuery(true);
        $query->insert("#__eventgallery_cart");
        $query->columns(array("id, userid, email, phone, subtotalcurrency, totalcurrency"));
        $query->values(':uuid, :userid, \'\', \'\', 0, \'\'')
            ->bind(':uuid', $uuid)
            ->bind(':userid', $userId);
        $db->setQuery($query);
        $db->execute();

        $data = array_fill_keys(self::COLUMNS, null);
        $data['id'] = $uuid;
        $data['userid'] = $userId;

        return new Cart($this->store($data, 'Cart'));

    }

    /**
     * @param $email
     * @return array
     */
    public function getCartsByEmail($email) {
        $db = $this->db;
        $query = $db->getQuery(true);

        $query->select('id');
        $query->from('#__eventgallery_cart');
        $query->where('email = :email')
            ->bind(':email', $email);
        $db->setQuery($query);

        $cartIds = $db->loadColumn(0);

        $carts = [];
        foreach($cartIds as $cartId) {
            array_push($carts, $this->getCartById($cartId));
        }

        return $carts;

    }


}
