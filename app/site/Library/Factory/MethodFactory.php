<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Interface\Method;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\AbstractMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRegistry;

defined('ABSPATH') || exit;


/**
 * @extends AbstractFactory<MethodFactory>
 */
abstract class MethodFactory extends AbstractFactory
{
    /**
     * name of the sql table like #__foobar
     */
    protected $_methodtablename = null;

    /**
     * The class every method of the table extends (PaymentMethod, ShippingMethod, SurchargeMethod):
     * getMethods() instantiates the class a row names only when it is one of them.
     *
     * @var class-string
     */
    protected $_methodclass = Method::class;

    /**
     * @var array
     */
    protected $_methods;

    /**
     * @var array
     */
    protected $_methods_published;

    /**
     * Determine an AbstractMethod object by a given ID.
     *
     * @param $id int the ID of an address
     * @param $publishedOnly
     * @return AbstractMethod
     */
    public function getMethodById($id, $publishedOnly) {
        $methods = $this->getMethods($publishedOnly);


        if (isset($methods[$id])) {
            return $methods[$id];
        }

        return null;
    }

    /**
     * @param bool $publishedOnly
     *
     * @return array
     */
    public function getMethods($publishedOnly = true)
    {

        if ($this->_methods == null) {

            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from($db->qn($this->_methodtablename));
            $query->order('ordering');
            $db->setQuery($query);
            $items = $db->loadObjectList();

            $this->_methods = array();
            $this->_methods_published = array();
            $registry = Container::get(MethodRegistry::class);

            foreach ($items as $item) {
                /**
                 * @var Method $itemObject
                 */
                $name = (string)$item->classname;
                $class = $registry->classOf($name) ?? $name;
                if (is_subclass_of($class, $this->_methodclass)) {
                    $registry->prepare($name);
                    $itemObject = new $class($item);
                    if ($item->published == 1) {
                        $this->_methods_published[$itemObject->getId()] = $itemObject;
                    }
                    $this->_methods[$itemObject->getId()] = $itemObject;
                } else {
                    // The plugin of this method is gone, e.g. a payment method the
                    // package no longer ships, or the row names a class which is no
                    // method of this kind. Old orders still refer to it, so a
                    // stand-in answers with its name; it is never offered for a new
                    // order because it is neither published nor eligible.
                    $itemObject = $this->createUnavailableMethod($item);
                    if ($itemObject != null) {
                        $this->_methods[$itemObject->getId()] = $itemObject;
                    }
                }
            }
        }
        if ($publishedOnly) {
            return $this->_methods_published;
        } else {
            return $this->_methods;
        }
    }


    /**
     * The stand-in for a method whose working class does not exist. Each
     * factory returns one of its own kind, so type checks keep working.
     *
     * @param \stdClass $item the database row of the method
     * @return AbstractMethod|null
     */
    protected function createUnavailableMethod($item)
    {
        return null;
    }

    /**
     * @return Method
     */
    public function getDefaultMethod()
    {
        $methods = $this->getMethods(true);
        foreach ($methods as $method) {
            /**
             * @var Method $method
             */
            if ($method->isDefault()) {
                return $method;
            }
        }

        $array_values = array_values($methods);
        if (isset($array_values[0])) {
            return $array_values[0];
        }

        return NULL;
    }

    public function clearCache() {
        $this->_methods = null;
        $this->_methods_published = null;
    }


}
