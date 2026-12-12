<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Methods;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\ServiceLineitem;

defined('ABSPATH') || exit;

abstract class ShippingMethod extends AbstractMethod
{
    protected $_methodtable = 'Shippingmethod';


    public function getTypeCode() {
        return ServiceLineitem::TYPE_SHIPINGMETHOD;
    }

    /**
     * Defines if the shipping method would like to send a mail if the shipping status has changed.
     *
     * @param $lineitemcontainer LineitemContainer
     * @return bool
     * @since 3.6.6
     */
    public function sendMailOnShippingStatusChange($lineitemcontainer) {
        return true;
    }

    public function doSendMail() {
        return $this->_object->sendmail == 1;
    }

    /**
     * determines if an order can be shipped automatically if it is paid. This is useful for download shipping methods where we actually don't need to do anything.
     *
     * @param $lineitemcontainer
     * @return bool
     * @since 3.6.6
     */
    public function isAutomaticallyShippableIfPaid($lineitemcontainer) {
        return false;
    }

    /**
     * @return boolean
     * @since 3.7.12
     */
    public function needsAddressData() {
        return $this->_object->needsaddressdata == 1;
    }

    /**
     * Returns if this method can be used with the current cart.
     *
     * @param LineitemContainer $cart
     *
     * @return bool
     */
    public function isEligible($cart)
    {
        $type = $cart->getType();
        return in_array($type, $this->getSupportedBasketTypes());
    }

    abstract function getSupportedBasketTypes();

    /**
     * The downloads of an order for its page and its mails: the headline, a link per digital
     * line and the ZIP of the order, each with the token of the order. The caller decides first
     * whether the order may download. No ZIP without a digital line. The options
     * `use_singledownloadlinks` and `use_zip_creation` hide the links of the files or the ZIP;
     * a platform without options shows both.
     */
    protected function downloadLinks(Order $order): string
    {
        $digital = array_filter($order->getLineItems(), static fn ($lineitem): bool => $lineitem instanceof ImageLineitem && (bool) $lineitem->getImageType()?->isDigital());
        $content = '<h2>' . $this->text('COM_EVENTGALLERY_ORDER_DOWNLOAD_HEADLINE') . '</h2>';

        if ($this->option('use_singledownloadlinks', 1)) {
            foreach ($digital as $lineitem) {
                $content .= '<div class="download-file-container">';
                $content .= '<a class="download-file" href="' . $this->downloadUrl(Route::createOrderDownloadRoute($order->getId(), $order->getToken(), $lineitem->getId())) . '">';
                $content .= $this->text('COM_EVENTGALLERY_ORDER_DOWNLOAD_LINK_LABEL', htmlspecialchars((string) $lineitem->getFile()?->getFileName(), ENT_QUOTES, 'UTF-8'), htmlspecialchars((string) $lineitem->getImageType()->getDisplayName(), ENT_QUOTES, 'UTF-8'));
                $content .= '</a>';
                $content .= '</div>';
            }
            $content .= '<br>';
        }

        if ($digital !== [] && $this->option('use_zip_creation', 1)) {
            $content .= '<div class="download-zip-container">';
            $content .= '<a class="download-zip" href="' . $this->downloadUrl(Route::createOrderDownloadRoute($order->getId(), $order->getToken())) . '">';
            $content .= $this->text('COM_EVENTGALLERY_ORDER_DOWNLOAD_ZIP_LINK_LABEL');
            $content .= '</a>';
            $content .= '</div>';
        }

        return $content;
    }

    /** The plain URL of an internal address of the downloads, escaped for an attribute. */
    private function downloadUrl(string $internal): string
    {
        return htmlspecialchars(Container::urlBuilder()->plainUrl($internal), ENT_QUOTES, 'UTF-8');
    }
}
