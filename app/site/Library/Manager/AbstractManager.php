<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Manager;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The base class of the managers. A manager is a service of the application's
 * container (Services::register() lists them): one instance per request, created on
 * first use. Code asks Container::get(CartManager::class); getInstance() stays as a
 * shim over that for the call sites which still use it.
 *
 * Class AbstractManager
 */
class AbstractManager
{
    /**
     * The instance of this manager for the request, from the container. A supported
     * API; new code may ask Container::get(static::class) directly.
     *
     * @return static
     */
    final public static function getInstance() {
        if (!Container::has(static::class)) {
            // A manager which Services::classes() does not list yet: register it
            // the same way, so it stays one instance per request.
            Container::set(static::class, static fn () => new static());
        }

        return Container::get(static::class);
    }

    /**
     * Drops the instances of all managers, so that their caches start empty again.
     * The factories, the configuration and the services of the platform stay; tests
     * which want a clean slate use Container::reset().
     */
    final public static function clear() {
        Container::refreshInstancesOf(self::class);
    }
}
