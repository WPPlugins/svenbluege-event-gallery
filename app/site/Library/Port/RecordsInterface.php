<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Port;

defined('ABSPATH') || exit;

/**
 * Stores and deletes a record of Event Gallery as the platform does it with its records: with
 * the checks, the defaults and the side effects a row of that kind has when the backend saves
 * or deletes it.
 *
 * The application writes most rows with the query builder. This port is for the rows which
 * are records with rules of their own: an order and a line item, which the factories of the
 * cart and the orders create (Database\DatabaseObject::store()), and an event, which the sync
 * creates for a new folder and deletes with a folder which is gone (Folder\LocalFolder). On
 * Joomla it is the table class of the record (Platform\Joomla\JoomlaRecords).
 */
interface RecordsInterface
{
    /**
     * Stores one record: a new row, or the row of the id the data names.
     *
     * @param string               $name the record by its name: Order, Imagelineitem, Servicelineitem, Folder ...
     * @param array<string, mixed> $data its columns
     *
     * @return object|false the stored row, with the id it has now; false when the platform
     *         refused the data
     * @throws \RuntimeException when Event Gallery has no record of that name
     */
    public function save(string $name, array $data): object|false;

    /**
     * Deletes one record, and with it what the platform keeps about it - on Joomla the tags
     * of an event. The rows which belong to the record in the tables of Event Gallery (the
     * images of an event) are the business of the caller.
     *
     * @param string     $name the record by its name, as for save()
     * @param int|string $id   the id of the row
     *
     * @return bool false when the platform refused to delete it
     * @throws \RuntimeException when Event Gallery has no record of that name
     */
    public function delete(string $name, int|string $id): bool;
}
