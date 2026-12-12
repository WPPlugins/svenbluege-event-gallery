<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;

use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\PromotionCode;

defined('ABSPATH') || exit;

/**
 * @extends AbstractFactory<PromotionFactory>
 */
class PromotionFactory extends AbstractFactory
{
    /**
     * name of the sql table
     */
    protected $_tablename = '#__eventgallery_promotion';

    /**
     * name of the sql table holding the codes
     */
    protected $_codetablename = '#__eventgallery_promotion_code';

    /**
     * @var Promotion[]
     */
    protected $_promotions = null;

    /**
     * @var Promotion[]
     */
    protected $_promotions_published = null;

    /**
     * A lookup map from the lowercased code to the PromotionCode object.
     *
     * @var PromotionCode[]
     */
    protected $_codes = null;

    /**
     * Loads all promotions together with their codes.
     *
     * In contrast to the other methods a promotion is not backed by a plugin, so
     * there is a single built in class. The classname column is still honoured so
     * a plugin can provide its own promotion behaviour later on.
     *
     * @param bool $publishedOnly
     *
     * @return Promotion[] indexed by promotion id
     */
    public function getPromotions($publishedOnly = true)
    {
        if ($this->_promotions === null) {
            $db = $this->db;
            $query = $db->getQuery(true);
            $query->select('*');
            $query->from($db->qn($this->_tablename));
            $query->order('priority DESC, ordering ASC, id ASC');
            $db->setQuery($query);
            $items = $db->loadObjectList();

            $this->_promotions = array();
            $this->_promotions_published = array();
            $this->_codes = array();

            foreach ($items as $item) {
                $classname = Promotion::class;
                if (isset($item->classname) && trim((string)$item->classname) !== '' && class_exists($item->classname)) {
                    $classname = $item->classname;
                }

                /** @var Promotion $promotion */
                $promotion = new $classname($item);

                $this->_promotions[$promotion->getId()] = $promotion;

                if ($item->published == 1) {
                    $this->_promotions_published[$promotion->getId()] = $promotion;
                }
            }

            $this->_loadCodes();
        }

        return $publishedOnly ? $this->_promotions_published : $this->_promotions;
    }

    /**
     * Attaches the codes to the already loaded promotions. A single query keeps
     * this cheap even for a campaign with thousands of personalized codes.
     */
    protected function _loadCodes()
    {
        $db = $this->db;
        $query = $db->getQuery(true);
        $query->select('*');
        $query->from($db->qn($this->_codetablename));
        $query->order('id ASC');
        $db->setQuery($query);
        $rows = $db->loadObjectList();

        $codesByPromotion = array();

        foreach ($rows as $row) {
            $code = new PromotionCode($row);

            $promotionId = $code->getPromotionId();

            // a code whose promotion is gone is dead weight
            if (!isset($this->_promotions[$promotionId])) {
                continue;
            }

            $code->setPromotion($this->_promotions[$promotionId]);

            if (!isset($codesByPromotion[$promotionId])) {
                $codesByPromotion[$promotionId] = array();
            }
            $codesByPromotion[$promotionId][] = $code;

            $this->_codes[strtolower($code->getCode())] = $code;
        }

        foreach ($this->_promotions as $id => $promotion) {
            $promotion->setCodes(isset($codesByPromotion[$id]) ? $codesByPromotion[$id] : array());
        }
    }

    /**
     * @param int  $id
     * @param bool $publishedOnly
     *
     * @return Promotion|null
     */
    public function getPromotionById($id, $publishedOnly = true)
    {
        $promotions = $this->getPromotions($publishedOnly);

        if (isset($promotions[$id])) {
            return $promotions[$id];
        }

        return null;
    }

    /**
     * Looks a code up across all promotions. The comparison is case insensitive
     * so a customer typing SUMMER25 finds the code stored as summer25.
     *
     * @param string $code
     *
     * @return PromotionCode|null
     */
    public function findPromotionCode($code)
    {
        $code = trim((string)$code);

        if ($code === '') {
            return null;
        }

        // makes sure the promotions and their codes are loaded
        $this->getPromotions(false);

        $key = strtolower($code);

        return isset($this->_codes[$key]) ? $this->_codes[$key] : null;
    }

    /**
     * The promotion a code belongs to.
     *
     * @param string $code
     * @param bool   $publishedOnly
     *
     * @return Promotion|null
     */
    public function getPromotionByCode($code, $publishedOnly = true)
    {
        $promotionCode = $this->findPromotionCode($code);

        if ($promotionCode == null) {
            return null;
        }

        $promotion = $promotionCode->getPromotion();

        if ($publishedOnly && ($promotion == null || !$promotion->isPublished())) {
            return null;
        }

        return $promotion;
    }

    /**
     * All promotions which apply without a code.
     *
     * @return Promotion[]
     */
    public function getAutomaticPromotions()
    {
        $result = array();

        foreach ($this->getPromotions(true) as $promotion) {
            if ($promotion->isAutomatic()) {
                $result[] = $promotion;
            }
        }

        return $result;
    }

    /**
     * Counts how often a customer already redeemed a promotion.
     *
     * @param int    $promotionid
     * @param string $userid
     *
     * @return int
     */
    public function getRedemptionCountForUser($promotionid, $userid)
    {
        return $this->_countRedemptionsForUser('promotionid', $promotionid, $userid);
    }

    /**
     * Counts how often a customer already redeemed one specific code.
     *
     * @param int    $promotioncodeid
     * @param string $userid
     *
     * @return int
     */
    public function getCodeRedemptionCountForUser($promotioncodeid, $userid)
    {
        return $this->_countRedemptionsForUser('promotioncodeid', $promotioncodeid, $userid);
    }

    /**
     * @param string $column
     * @param int    $id
     * @param string $userid
     *
     * @return int
     */
    protected function _countRedemptionsForUser($column, $id, $userid)
    {
        $userid = trim((string)$userid);

        if ($userid === '' || $id <= 0) {
            return 0;
        }

        $db = $this->db;
        $query = $db->getQuery(true);
        $query->select('COUNT(*)');
        $query->from($db->qn('#__eventgallery_promotion_redemption'));
        $query->where($db->qn($column) . ' = :id')
            ->bind(':id', $id);
        $query->where('userid = :userid')
            ->bind(':userid', $userid);
        $db->setQuery($query);

        return (int)$db->loadResult();
    }

    /**
     * Consumes one redemption of a promotion and of the code that unlocked it.
     *
     * Both the code and the promotion keep their own counter: the code counter
     * limits a single recipient of a personalized code, the promotion counter is
     * the budget of the whole campaign. Each one is raised with a single
     * conditional statement, which is what makes this the gate two customers
     * checking out at the same time cannot both pass.
     *
     * The code is the tighter limit and belongs to one recipient, so it is taken
     * first. If the campaign budget turns out to be exhausted afterwards the code
     * is given back - a refused redemption must not use up somebody's personal
     * voucher.
     *
     * Reserving happens before the order is written. Whoever calls this has to
     * release again when the order does not come about, see release().
     *
     * @param Promotion          $promotion
     * @param PromotionCode|null $promotionCode the code the customer used, null for an automatic promotion
     *
     * @return bool false if the promotion or the code was already exhausted
     */
    public function reserve($promotion, $promotionCode)
    {
        if ($promotionCode != null && !$this->_raiseCounter($this->_codetablename, (int)$promotionCode->getId())) {
            return false;
        }

        if (!$this->_raiseCounter($this->_tablename, (int)$promotion->getId())) {
            if ($promotionCode != null) {
                $this->_lowerCounter($this->_codetablename, (int)$promotionCode->getId());
            }

            // the counters were touched, so the cached objects are stale
            $this->clearCache();

            return false;
        }

        $this->clearCache();

        return true;
    }

    /**
     * Gives a reservation back, for example because another promotion of the
     * same order could not be reserved and the checkout is called off.
     *
     * Only the caller's own increment is undone. An increment somebody else made
     * in the meantime stays, so a voucher that ran out during the checkout stays
     * exhausted afterwards.
     *
     * @param Promotion          $promotion
     * @param PromotionCode|null $promotionCode
     */
    public function release($promotion, $promotionCode)
    {
        $this->_lowerCounter($this->_tablename, (int)$promotion->getId());

        if ($promotionCode != null) {
            $this->_lowerCounter($this->_codetablename, (int)$promotionCode->getId());
        }

        $this->clearCache();
    }

    /**
     * Writes the redemption log of a promotion. This needs the order, so it runs
     * after the order exists - the counters were already consumed by reserve().
     *
     * @param Promotion          $promotion
     * @param PromotionCode|null $promotionCode the code the customer used, null for an automatic promotion
     * @param string             $orderid
     * @param string             $userid
     * @param float              $amount
     * @param string             $currency
     */
    public function logRedemption($promotion, $promotionCode, $orderid, $userid, $amount, $currency)
    {
        $row = new \stdClass();
        $row->promotionid = $promotion->getId();
        $row->promotioncodeid = $promotionCode != null ? $promotionCode->getId() : null;
        $row->orderid = $orderid;
        $row->userid = $userid;
        $row->code = $promotionCode != null ? $promotionCode->getCode() : null;
        $row->amount = $amount;
        $row->currency = $currency;
        $row->created = (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $this->db->insertObject('#__eventgallery_promotion_redemption', $row);
    }

    /**
     * Raises a redemption counter but only while the row still has redemptions
     * left. Returns false when the limit was already reached.
     *
     * @param string $table
     * @param int    $id
     *
     * @return bool
     */
    protected function _raiseCounter($table, $id)
    {
        $db = $this->db;
        $id = (int)$id;

        $query = $db->getQuery(true);
        $query->update($db->qn($table));
        $query->set($db->qn('redemptioncount') . ' = ' . $db->qn('redemptioncount') . ' + 1');
        $query->where($db->qn('id') . ' = :id')
            ->bind(':id', $id);
        $query->where(
            '(' . $db->qn('maxredemptions') . ' <= 0'
            . ' OR ' . $db->qn('redemptioncount') . ' < ' . $db->qn('maxredemptions') . ')'
        );
        $db->setQuery($query);
        $db->execute();

        return $db->getAffectedRows() > 0;
    }

    /**
     * Takes a redemption counter back down, used to undo a reservation.
     *
     * Never below zero: should the row have been reset in the backend between
     * the reservation and the release, the counter must not turn negative and
     * hand out redemptions that were never configured.
     *
     * @param string $table
     * @param int    $id
     */
    protected function _lowerCounter($table, $id)
    {
        $db = $this->db;
        $id = (int)$id;

        $query = $db->getQuery(true);
        $query->update($db->qn($table));
        $query->set($db->qn('redemptioncount') . ' = ' . $db->qn('redemptioncount') . ' - 1');
        $query->where($db->qn('id') . ' = :id')
            ->bind(':id', $id);
        $query->where($db->qn('redemptioncount') . ' > 0');
        $db->setQuery($query);
        $db->execute();
    }

    public function clearCache()
    {
        $this->_promotions = null;
        $this->_promotions_published = null;
        $this->_codes = null;
    }
}
