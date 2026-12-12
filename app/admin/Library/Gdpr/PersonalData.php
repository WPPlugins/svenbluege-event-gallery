<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Address;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\CartFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\OrderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;

defined('ABSPATH') || exit;

/**
 * The personal data Event Gallery holds about one email address, on both platforms: the export
 * of the page GDPR (and of the privacy exporter of WordPress) and the two deletes of the eraser
 * of WordPress. Exact matches of the address only; the users come through the users port. The
 * caller checks the request and the permission first. See documentation_internal/concepts/gdpr.md.
 */
final class PersonalData
{
    private DatabaseInterface $db;

    public function __construct(?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Container::get(DatabaseInterface::class);
    }

    public static function isEmail(string $email): bool
    {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Everything the export holds for the address, by section, with the words of the backend as
     * the names of the sections and of the fields: carts, orders, users, image reports, downloads.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function export(string $email): array
    {
        $users = Container::users()->withEmail($email);

        return [
            self::t('COM_EVENTGALLERY_GDPR_CARTS') => array_map([self::class, 'container'], CartFactory::getInstance()->getCartsByEmail($email) ?? []),
            self::t('COM_EVENTGALLERY_GDPR_ORDERS') => array_map([self::class, 'container'], OrderFactory::getInstance()->getOrdersByEmail($email) ?? []),
            self::t('COM_EVENTGALLERY_GDPR_USERS') => array_map([self::class, 'user'], $users),
            self::t('COM_EVENTGALLERY_GDPR_IMAGE_REPORTS') => array_map(static fn ($report) => [
                self::t('COM_EVENTGALLERY_GDPR_IMAGE') => $report->folder . '/' . $report->file,
                self::t('COM_EVENTGALLERY_GDPR_MESSAGE') => (string) $report->message,
                self::t('COM_EVENTGALLERY_GDPR_EMAIL') => (string) $report->email,
                self::t('COM_EVENTGALLERY_GDPR_DATE') => (string) $report->created,
            ], $this->reports($email)),
            self::t('COM_EVENTGALLERY_GDPR_DOWNLOADS') => array_map(static fn ($download) => [
                self::t('COM_EVENTGALLERY_GDPR_IMAGE') => $download->folder . '/' . $download->file,
                self::t('COM_EVENTGALLERY_GDPR_DOWNLOAD_TYPE') => (string) $download->type,
                self::t('COM_EVENTGALLERY_GDPR_BROWSER') => (string) $download->browser,
                self::t('COM_EVENTGALLERY_GDPR_DATE') => (string) $download->created,
            ], $this->downloads(array_column($users, 'id'))),
        ];
    }

    /**
     * A user of the users port: the id, the address, the name and the username of the account,
     * and the fields its platform keeps, each under a name of its own
     * (COM_EVENTGALLERY_GDPR_USERS_USER_<field>). A field the platform lacks is left out. The
     * option for system mails stands after the address, as the export of Joomla had it.
     *
     * @param array{id: int, email: string, name: string, username: string, fields: array<string, mixed>} $user
     */
    public static function user(array $user): array
    {
        $label = static fn (string $field): string => self::t('COM_EVENTGALLERY_GDPR_USERS_USER_' . $field);
        $fields = $user['fields'] ?? [];

        $rendered = [$label('ID') => $user['id'], $label('EMAIL') => $user['email']];
        if (array_key_exists('SENDEMAIL', $fields)) {
            $rendered[$label('SENDEMAIL')] = $fields['SENDEMAIL'];
        }
        $rendered[$label('NAME')] = $user['name'];
        $rendered[$label('USERNAME')] = $user['username'];
        foreach ($fields as $field => $value) {
            if ($field !== 'SENDEMAIL') {
                $rendered[$label($field)] = $value;
            }
        }

        return $rendered;
    }

    /**
     * Deletes the carts with the address, then the image and service line items which belong
     * neither to a cart nor to an order (the statements of Overview\OverviewCleanup::removeOldCarts()).
     *
     * @return int the number of carts it deleted
     */
    public function deleteCarts(string $email): int
    {
        $this->db->setQuery($this->db->getQuery(true)
            ->delete('#__eventgallery_cart')
            ->where($this->db->quoteName('email') . ' = :email')
            ->bind(':email', $email))->execute();
        $carts = (int) $this->db->getAffectedRows();

        foreach (['#__eventgallery_imagelineitem', '#__eventgallery_servicelineitem'] as $table) {
            $this->db->setQuery($this->db->getQuery(true)
                ->delete($table)
                ->where('lineitemcontainerid not in (select id from #__eventgallery_cart)')
                ->where('lineitemcontainerid not in (select id from #__eventgallery_order)'))->execute();
        }

        return $carts;
    }

    /**
     * Empties the address of the image reports sent with it; the report itself - the image and
     * the message - stays for the site owner.
     *
     * @return int the number of reports it changed
     */
    public function removeAddressOfReports(string $email): int
    {
        $this->db->setQuery($this->db->getQuery(true)
            ->update($this->db->quoteName('#__eventgallery_message'))
            ->set($this->db->quoteName('email') . ' = ' . $this->db->quote(''))
            ->where($this->db->quoteName('email') . ' = :email')
            ->bind(':email', $email))->execute();

        return (int) $this->db->getAffectedRows();
    }

    /**
     * The image reports sent with the address: the image, the message, when.
     *
     * @return object[]
     */
    private function reports(string $email): array
    {
        return $this->db->setQuery($this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'folder', 'file', 'message', 'email', 'created']))
            ->from($this->db->quoteName('#__eventgallery_message'))
            ->where($this->db->quoteName('email') . ' = :email')
            ->bind(':email', $email)
            ->order($this->db->quoteName('created') . ' ASC'))->loadObjectList();
    }

    /**
     * The download log of the users: the image, the kind of download, the browser, when.
     *
     * @param int[] $userIds
     * @return object[]
     */
    private function downloads(array $userIds): array
    {
        $userIds = array_values(array_filter(array_map('intval', $userIds)));
        if ($userIds === []) {
            return [];
        }

        return $this->db->setQuery($this->db->getQuery(true)
            ->select($this->db->quoteName(['folder', 'file', 'type', 'browser', 'created']))
            ->from($this->db->quoteName('#__eventgallery_downloadlog'))
            ->whereIn($this->db->quoteName('userid'), array_map('strval', $userIds), ParameterType::STRING)
            ->order($this->db->quoteName('created') . ' ASC'))->loadObjectList();
    }

    /**
     * A cart or an order.
     *
     * @param LineitemContainer $container
     */
    private static function container($container): array
    {
        return [
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_ID') => $container->getId(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_FIRSTNAME') => $container->getFirstname(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_LASTNAME') => $container->getLastname(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_PHONE') => $container->getPhone(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_MESSAGE') => $container->getMessage(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_EMAIL') => $container->getEMail(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_BILLING') => self::address($container->getBillingAddress()),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_SHIPPING') => self::address($container->getShippingAddress()),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_SHIPPINGMETHOD') => self::method($container->getShippingMethodServiceLineItem()),
            self::t('COM_EVENTGALLERY_GDPR_USERS_LINEITEMCONTAINER_PAYMENTMETHOD') => self::method($container->getPaymentMethodServiceLineItem()),
        ];
    }

    private static function method($lineitem): array
    {
        if ($lineitem === null) {
            return [];
        }

        return [
            self::t('COM_EVENTGALLERY_GDPR_USERS_METHOD_NAME') => $lineitem->getName(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_METHOD_DISPLAYNAME') => $lineitem->getDisplayName(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_METHOD_DATA') => $lineitem->getData(),
        ];
    }

    /**
     * @param Address|null $address
     */
    private static function address($address): array
    {
        if ($address === null) {
            return [];
        }

        return [
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_FIRSTNAME') => $address->getFirstName(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_LASTNAME') => $address->getLastName(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_ADDRESS1') => $address->getAddress1(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_ADDRESS2') => $address->getAddress2(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_ADDRESS3') => $address->getAddress3(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_CITY') => $address->getCity(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_ZIP') => $address->getZip(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_COUNTRY') => $address->getCountry(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_STATE') => $address->getState(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_COMPANY') => $address->getCompanyName(),
            self::t('COM_EVENTGALLERY_GDPR_USERS_ADDRESS_TAX_ID') => $address->getTaxId(),
        ];
    }

    private static function t(string $key): string
    {
        return Container::translator()->t($key);
    }
}
