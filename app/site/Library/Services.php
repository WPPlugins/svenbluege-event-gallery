<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Download\RemoteFetcher;
use Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\Manager;

defined('ABSPATH') || exit;

/**
 * The services of the application itself, as opposed to those of the platform
 * (Platform\Joomla\JoomlaServices): the factories, the managers, the
 * configuration, the access policy and the two seams of the downloads (the fetch
 * of a file outside the server, the answer which sends a file). This list is the
 * inventory of what the application is made of; each entry is created once per
 * request, on first use, by the container.
 *
 * A subclass of AbstractFactory or AbstractManager which is not listed here still
 * works - getInstance() registers it on the first call - but it is not the way:
 * add it here. Abstract bases (AbstractFactory, LineitemFactory, MethodFactory)
 * are not services; their concrete subclasses are.
 */
final class Services
{
    /**
     * @return class-string[] every class which is a service, in no particular order
     */
    public static function classes(): array
    {
        return [
            Factory\AddressFactory::class,
            Factory\CartFactory::class,
            Factory\EmailTemplateFactory::class,
            Factory\FileFactory::class,
            Factory\FlickrAccountFactory::class,
            Factory\FolderFactory::class,
            Factory\FolderTypeFactory::class,
            Factory\GooglePhotosAccountFactory::class,
            Factory\ImageLineitemFactory::class,
            Factory\ImageTypeFactory::class,
            Factory\ImageTypeGroupFactory::class,
            Factory\ImageTypeSetFactory::class,
            Factory\OrderFactory::class,
            Factory\OrderStatusFactory::class,
            Factory\PaymentMethodFactory::class,
            Factory\PromotionFactory::class,
            Factory\S3AccountFactory::class,
            Factory\ServiceLineitemFactory::class,
            Factory\ShippingMethodFactory::class,
            Factory\SurchargeMethodFactory::class,
            Factory\TagsFactory::class,
            Factory\WatermarkFactory::class,
            Factory\File\LocalFileFactory::class,
            Factory\File\FlickrFileFactory::class,
            Factory\File\GooglePhotosSharedPageFileFactory::class,
            Factory\File\S3FileFactory::class,
            Manager\CartManager::class,
            Manager\EmailTemplateManager::class,
            Manager\FolderManager::class,
            Manager\OrderManager::class,
            Manager\PromotionManager::class,
            Manager\SurchargeManager::class,
            Main::class,
            ImageAccess::class,
            RemoteFetcher::class,
            FileResponse::class,
        ];
    }

    public static function register(): void
    {
        foreach (self::classes() as $class) {
            Container::setIfMissing($class, static fn () => new $class());
        }
    }
}
