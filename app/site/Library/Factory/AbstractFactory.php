<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseDriver;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\DatabaseObject;


defined('ABSPATH') || exit;

/**
 * The base class of the factories. A factory is a service of the application's
 * container (Services::register() lists them): one instance per request, created on
 * first use. Code asks Container::get(FolderFactory::class); getInstance() stays as
 * a shim over that for the many call sites which still use it.
 *
 * Class Factory
 *
 * @template T
 */
abstract class AbstractFactory extends DatabaseObject
{
    /**
     * @var DatabaseDriver
     */
    protected $db;

    /**
     * @param DatabaseInterface|null $db the database; taken from the container when
     *                                   not given, so subclasses with a constructor
     *                                   of their own keep calling parent::__construct()
     */
    public function __construct(?DatabaseInterface $db = null) {
        $this->db = $db ?? Container::get(DatabaseInterface::class);
        parent::__construct();
    }

    /**
     * The instance of this factory for the request, from the container. A supported
     * API - the component and payment, shipping and surcharge plugins of other
     * vendors call it; new code may ask Container::get(static::class) directly.
     *
     * @return T An instance of the specified class.
     */
    final public static function getInstance() {
        if (!Container::has(static::class)) {
            // A factory which Services::classes() does not list yet: register it
            // the same way, so it stays one instance per request.
            Container::set(static::class, static fn () => new static());
        }

        return Container::get(static::class);
    }

    /**
     * Drops the instances of all factories, so that their caches are loaded from the
     * database again. Call it after data changed behind the back of the factories -
     * FolderTable::store() and FolderManager::addNewFolder() do. It works on all
     * factories whichever subclass it is called on, as it always did. The managers,
     * the configuration and the services of the platform stay; tests which want a
     * clean slate use Container::reset().
     */
    public static function clear() {
        Container::refreshInstancesOf(self::class);
    }

}
