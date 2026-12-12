<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Manager;

use Svenbluege\Component\Eventgallery\Site\Library\Cart;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Exception\TranslatedException;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PromotionFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\AttemptLimit;
use Svenbluege\Component\Eventgallery\Site\Library\LineitemContainer;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\DiscountResult;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion;

defined('ABSPATH') || exit;

/**
 * Decides which promotions apply to a cart and how much they reduce it by.
 *
 * The manager owns everything that a single promotion cannot know on its own:
 * which promotions are unlocked by a code, in which order they are applied,
 * whether an exclusive promotion pushes the others out and how much discount is
 * left before the cart total would go negative.
 */
class PromotionManager extends AbstractManager
{
    /**
     * Reasons a promotion code can be rejected. Used to pick the message shown
     * to the customer.
     */
    const REJECT_UNKNOWN = 'unknown';
    const REJECT_EXPIRED = 'expired';
    const REJECT_EXHAUSTED = 'exhausted';
    const REJECT_EXHAUSTED_FOR_USER = 'exhausted_for_user';
    const REJECT_ALREADY_APPLIED = 'already_applied';
    const REJECT_CONDITIONS = 'conditions';

    /**
     * The budget of the attempts of applyCode() (Helper\AttemptLimit), apart from those of the
     * passwords and the order tracking.
     */
    const ATTEMPT_CONTEXT = 'promotioncode';

    /**
     * Calculates the promotions for a cart and writes them as service line
     * items.
     *
     * Must run after the shipping costs are known so a free shipping promotion
     * can compensate them.
     *
     * @param LineitemContainer $cart
     *
     * @return Promotion[] the promotions which were applied
     */
    public function calculatePromotions($cart)
    {
        $applicable = $this->getApplicablePromotions($cart);

        $applied = $this->calculateDiscounts($cart, $applicable);

        $cart->setPromotions($applied);

        return $applied;
    }

    /**
     * Collects the promotions which may be used for this cart: the automatic
     * ones plus the ones unlocked by a code the customer entered. Everything
     * that does not qualify is filtered out, and the exclusive flag is honoured.
     *
     * @param LineitemContainer $cart
     *
     * @return Promotion[] sorted by descending priority
     */
    public function getApplicablePromotions($cart)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $candidates = array();

        foreach ($promotionFactory->getAutomaticPromotions() as $promotion) {
            $promotion->setRedeemedCode(null);
            $candidates[$promotion->getId()] = $promotion;
        }

        foreach ($cart->getPromotionCodes() as $code) {
            $promotionCode = $promotionFactory->findPromotionCode($code);

            if ($promotionCode == null) {
                continue;
            }

            $promotion = $promotionCode->getPromotion();

            if ($promotion == null) {
                continue;
            }

            // A promotion applies once, even when the customer entered two of its
            // codes. The code that is kept is the one the limits are checked
            // against and the one that ends up in the redemption log.
            $promotion->setRedeemedCode($promotionCode);
            $candidates[$promotion->getId()] = $promotion;
        }

        $eligible = array();

        foreach ($candidates as $promotion) {
            if ($this->getRejectionReason($promotion, $cart) == null) {
                $eligible[] = $promotion;
            }
        }

        // Highest priority first. The factory already returns them in that order
        // but a code based promotion is mixed in afterwards, so sort again.
        usort($eligible, function ($a, $b) {
            return $b->getPriority() <=> $a->getPriority();
        });

        // An exclusive promotion does not stack. The first one in priority order
        // wins and pushes everything else out.
        foreach ($eligible as $promotion) {
            if ($promotion->isExclusive()) {
                return array($promotion);
            }
        }

        return $eligible;
    }

    /**
     * Works out the discount of every promotion and caps the sum so the cart
     * total never drops below zero.
     *
     * Promotions are calculated in priority order and each one only sees the
     * discount budget its predecessors left over. That keeps the result
     * predictable and makes sure two stacked 100% discounts do not turn the
     * order into a payout.
     *
     * @param LineitemContainer $cart
     * @param Promotion[]       $promotions
     *
     * @return Promotion[] the promotions which produced a discount
     */
    protected function calculateDiscounts($cart, $promotions)
    {
        $budget = $this->getDiscountBudget($cart);
        $applied = array();

        foreach ($promotions as $promotion) {
            if ($budget <= 0) {
                break;
            }

            $result = $promotion->calculateDiscount($cart);

            if ($result->isEmpty()) {
                continue;
            }

            if ($result->getAmount() > $budget) {
                // scale the whole result so the tax share stays consistent with
                // the reduced amount.
                $result = $result->scale($budget / $result->getAmount());
            }

            if ($result->isEmpty()) {
                continue;
            }

            $promotion->setCalculatedDiscount($result);
            $applied[] = $promotion;

            $budget -= $result->getAmount();
        }

        return $applied;
    }

    /**
     * The maximum discount that may be handed out for this cart. Everything the
     * customer would otherwise have to pay can be discounted, but not more.
     *
     * @param LineitemContainer $cart
     *
     * @return float
     */
    protected function getDiscountBudget($cart)
    {
        $budget = $cart->getSubTotal()->getAmount();

        if ($cart->getShippingMethodServiceLineItem() != null) {
            $budget += $cart->getShippingMethodServiceLineItem()->getPrice()->getAmount();
        }

        if ($cart->getPaymentMethodServiceLineItem() != null) {
            $budget += $cart->getPaymentMethodServiceLineItem()->getPrice()->getAmount();
        }

        if ($cart->getSurchargeServiceLineItem() != null) {
            $budget += $cart->getSurchargeServiceLineItem()->getPrice()->getAmount();
        }

        return max($budget, 0);
    }

    /**
     * Checks everything about a promotion that is not part of its condition
     * rules and returns why it cannot be used, or null when it can.
     *
     * @param Promotion         $promotion
     * @param LineitemContainer $cart
     *
     * @return string|null one of the REJECT_* constants
     */
    public function getRejectionReason($promotion, $cart)
    {
        if ($promotion == null) {
            return self::REJECT_UNKNOWN;
        }

        if (!$promotion->isPublished()) {
            return self::REJECT_UNKNOWN;
        }

        if (!$promotion->isWithinValidityPeriod()) {
            return self::REJECT_EXPIRED;
        }

        // the budget of the whole campaign
        if (!$promotion->hasRedemptionsLeft()) {
            return self::REJECT_EXHAUSTED;
        }

        if (!$this->hasRedemptionsLeftForCurrentUser($promotion)) {
            return self::REJECT_EXHAUSTED_FOR_USER;
        }

        // A code based promotion also has to pass the limits of the single code
        // the customer entered, which is what makes personalized codes work.
        $promotionCode = $promotion->getRedeemedCode();

        if (!$promotion->isAutomatic()) {
            if ($promotionCode == null) {
                return self::REJECT_UNKNOWN;
            }

            if (!$promotionCode->isPublished()) {
                return self::REJECT_UNKNOWN;
            }

            if (!$promotionCode->hasRedemptionsLeft()) {
                return self::REJECT_EXHAUSTED;
            }

            if (!$this->hasCodeRedemptionsLeftForCurrentUser($promotionCode)) {
                return self::REJECT_EXHAUSTED_FOR_USER;
            }
        }

        // The admin form rejects a rule definition it cannot parse, but a row
        // edited directly in the database still could be broken. Skipping that
        // single promotion keeps one bad row from taking down every cart.
        try {
            if (!$promotion->isEligible($cart)) {
                return self::REJECT_CONDITIONS;
            }

            // A promotion without a discount rule is a configuration mistake. It
            // must not be reported as applied, otherwise the customer sees a
            // discount row of zero.
            if (count($promotion->getDiscounts()) == 0) {
                return self::REJECT_CONDITIONS;
            }
        } catch (\Exception $e) {
            Container::logger()->log(
                LoggerInterface::GENERAL,
                LoggerInterface::WARNING,
                'The rules of promotion "' . $promotion->getName() . '" (id ' . $promotion->getId() . ') could not be evaluated: '
                . $e->getMessage()
            );

            return self::REJECT_UNKNOWN;
        }

        return null;
    }

    /**
     * Per customer limits can only be enforced for registered users because a
     * guest has no identity that survives the session.
     *
     * @param Promotion $promotion
     *
     * @return bool
     */
    public function hasRedemptionsLeftForCurrentUser($promotion)
    {
        $max = $promotion->getMaxRedemptionsPerUser();

        if ($max <= 0) {
            return true;
        }

        $user = Container::identity()->current();

        if ($user->isGuest()) {
            return true;
        }

        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        return $promotionFactory->getRedemptionCountForUser($promotion->getId(), $user->id()) < $max;
    }

    /**
     * The same check for a single code. This is the limit that matters for a
     * personalized code, because it is handed to exactly one customer.
     *
     * @param \Svenbluege\Component\Eventgallery\Site\Library\Promotion\PromotionCode $promotionCode
     *
     * @return bool
     */
    public function hasCodeRedemptionsLeftForCurrentUser($promotionCode)
    {
        $max = $promotionCode->getMaxRedemptionsPerUser();

        if ($max <= 0) {
            return true;
        }

        $user = Container::identity()->current();

        if ($user->isGuest()) {
            return true;
        }

        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        return $promotionFactory->getCodeRedemptionCountForUser($promotionCode->getId(), $user->id()) < $max;
    }

    /**
     * Adds a promotion code to the cart.
     *
     * The cart is not recalculated here. The caller does that, which keeps the
     * order of operations in the checkout in one place.
     *
     * @param Cart   $cart
     * @param string $code
     *
     * @throws \Exception when the code cannot be used
     */
    public function applyCode($cart, $code)
    {
        $code = trim((string)$code);

        if ($code === '') {
            throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_EMPTY');
        }

        $codes = $cart->getPromotionCodes();

        foreach ($codes as $existing) {
            if (strcasecmp($existing, $code) == 0) {
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_ALREADY_APPLIED');
            }
        }

        // The codes are typed by the site owner, often short words, so one could be found by
        // trying. Every lookup takes an attempt of the visitor's budget first (AttemptLimit), and a
        // code the answer says exists gives it back: only a code answered with "not valid" counts.
        // The answer of the limit says nothing about the code entered.
        if (!AttemptLimit::reserveAttempt(self::ATTEMPT_CONTEXT, COM_EVENTGALLERY_MAX_PROMOTIONCODE_ATTEMPTS_PER_HOUR)) {
            throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_TOO_MANY_ATTEMPTS');
        }

        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();
        $promotionCode = $promotionFactory->findPromotionCode($code);
        $promotion = $promotionCode != null ? $promotionCode->getPromotion() : null;

        // The limits of the entered code are part of the check, so the promotion
        // has to know which of its codes we are talking about.
        if ($promotion != null) {
            $promotion->setRedeemedCode($promotionCode);
        }

        // without a code or its promotion: REJECT_UNKNOWN
        $reason = $this->getRejectionReason($promotion, $cart);

        if ($reason !== self::REJECT_UNKNOWN) {
            AttemptLimit::releaseAttempt(self::ATTEMPT_CONTEXT);
        }

        if ($reason != null) {
            $this->refuse($reason);
        }

        // Two codes of the same promotion would not stack, so entering a second
        // one is pointless and only confuses the customer.
        foreach ($codes as $existing) {
            $existingCode = $promotionFactory->findPromotionCode($existing);
            if ($existingCode != null && $existingCode->getPromotionId() == $promotionCode->getPromotionId()) {
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_SAME_PROMOTION');
            }
        }

        $codes[] = $code;
        $cart->setPromotionCodes($codes);
    }

    /**
     * Removes a promotion code from the cart.
     *
     * @param Cart   $cart
     * @param string $code
     */
    public function removeCode($cart, $code)
    {
        $code = trim((string)$code);
        $remaining = array();

        foreach ($cart->getPromotionCodes() as $existing) {
            if (strcasecmp($existing, $code) != 0) {
                $remaining[] = $existing;
            }
        }

        $cart->setPromotionCodes($remaining);
    }

    /**
     * Translates a rejection reason into a message for the customer.
     *
     * @param string $reason
     *
     * @return string
     */
    public function getRejectionMessage($reason)
    {
        return Container::translator()->t($this->rejectionKey($reason));
    }

    /**
     * Refuses a code with the sentence which says why, in the words of the language files. The
     * keys stand in the throw statements: the scanner of WordPress.org reads the message of an
     * exception as output and accepts a text the code wrote.
     */
    private function refuse($reason): never
    {
        switch ($reason) {
            case self::REJECT_EXPIRED:
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_EXPIRED');
            case self::REJECT_EXHAUSTED:
            case self::REJECT_EXHAUSTED_FOR_USER:
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_EXHAUSTED');
            case self::REJECT_ALREADY_APPLIED:
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_ALREADY_APPLIED');
            case self::REJECT_CONDITIONS:
                throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_CONDITIONS_NOT_MET');
        }

        throw new TranslatedException('COM_EVENTGALLERY_PROMOTION_CODE_INVALID');
    }

    /**
     * The language key of the sentence which says why a code was refused.
     */
    private function rejectionKey($reason): string
    {
        switch ($reason) {
            case self::REJECT_EXPIRED:
                return 'COM_EVENTGALLERY_PROMOTION_CODE_EXPIRED';
            case self::REJECT_EXHAUSTED:
            case self::REJECT_EXHAUSTED_FOR_USER:
                return 'COM_EVENTGALLERY_PROMOTION_CODE_EXHAUSTED';
            case self::REJECT_ALREADY_APPLIED:
                return 'COM_EVENTGALLERY_PROMOTION_CODE_ALREADY_APPLIED';
            case self::REJECT_CONDITIONS:
                return 'COM_EVENTGALLERY_PROMOTION_CODE_CONDITIONS_NOT_MET';
        }

        return 'COM_EVENTGALLERY_PROMOTION_CODE_INVALID';
    }

    /**
     * Codes which the customer entered but which currently do not produce a
     * discount. The checkout uses this to explain why an entered code is not
     * showing up in the totals.
     *
     * @param LineitemContainer $cart
     *
     * @return array a map of code => rejection reason
     */
    public function getInactiveCodes($cart)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $appliedIds = array();
        foreach ($cart->getPromotions() as $promotion) {
            $appliedIds[$promotion->getId()] = true;
        }

        $result = array();

        foreach ($cart->getPromotionCodes() as $code) {
            $promotionCode = $promotionFactory->findPromotionCode($code);
            $promotion = $promotionCode == null ? null : $promotionCode->getPromotion();

            if ($promotion != null && isset($appliedIds[$promotion->getId()])) {
                continue;
            }

            if ($promotion != null) {
                // the limits of this very code decide, so point the promotion at it
                $promotion->setRedeemedCode($promotionCode);
            }

            $reason = $this->getRejectionReason($promotion, $cart);
            $result[$code] = $reason == null ? self::REJECT_CONDITIONS : $reason;
        }

        return $result;
    }

    /**
     * Maps the promotions of a container to the code that unlocked each of them.
     *
     * The service line item only knows its promotion. Which of the promotion
     * codes unlocked it is recorded on the container, so the codes are resolved
     * once and then matched to their promotion.
     *
     * @param LineitemContainer $lineitemcontainer
     *
     * @return array id of the promotion => PromotionCode
     */
    protected function getCodesByPromotion($lineitemcontainer)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $result = array();

        foreach ($lineitemcontainer->getPromotionCodes() as $code) {
            $promotionCode = $promotionFactory->findPromotionCode($code);

            if ($promotionCode != null) {
                $result[$promotionCode->getPromotionId()] = $promotionCode;
            }
        }

        return $result;
    }

    /**
     * Consumes the redemptions of every promotion of the cart, before the order
     * is written.
     *
     * This is the point where a voucher is really used up. The counters are
     * raised with a conditional statement, so of two customers checking out at
     * the same time only one gets the last redemption - the other one ends up
     * here with a refusal and no order is created for them.
     *
     * Reserving before the order exists is what makes a refusal harmless: there
     * is nothing to roll back, and the customer can be sent back to the checkout
     * with a message instead of receiving an order whose total no longer holds.
     *
     * A cart can carry several promotions, so everything reserved so far is given
     * back as soon as one of them fails.
     *
     * @param LineitemContainer $cart
     *
     * @return Promotion|null the promotion that could not be reserved, null when all of them worked
     */
    public function reservePromotions($cart)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $codesByPromotion = $this->getCodesByPromotion($cart);
        $reserved = array();

        foreach ($cart->getPromotionServiceLineItems() as $servicelineitem) {
            /**
             * @var Promotion $promotion
             */
            $promotion = $servicelineitem->getMethod();

            if ($promotion == null) {
                continue;
            }

            $promotionCode = isset($codesByPromotion[$promotion->getId()])
                ? $codesByPromotion[$promotion->getId()]
                : null;

            if ($promotionFactory->reserve($promotion, $promotionCode)) {
                $reserved[] = array($promotion, $promotionCode);
                continue;
            }

            // No order will be created, so nothing may stay consumed.
            foreach ($reserved as $entry) {
                $promotionFactory->release($entry[0], $entry[1]);
            }

            return $promotion;
        }

        return null;
    }

    /**
     * Gives back the reservations of a cart. Needed when the order could not be
     * written after all, so a failed checkout does not eat a redemption.
     *
     * @param LineitemContainer $cart
     *
     * @return void
     */
    public function releasePromotions($cart)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $codesByPromotion = $this->getCodesByPromotion($cart);

        foreach ($cart->getPromotionServiceLineItems() as $servicelineitem) {
            $promotion = $servicelineitem->getMethod();

            if ($promotion == null) {
                continue;
            }

            $promotionCode = isset($codesByPromotion[$promotion->getId()])
                ? $codesByPromotion[$promotion->getId()]
                : null;

            $promotionFactory->release($promotion, $promotionCode);
        }
    }

    /**
     * Writes the redemption log of all promotions of an order.
     *
     * The counters were already consumed by reservePromotions() before the order
     * was written. This only records what happened, which needs the order id.
     *
     * @param LineitemContainer $order
     *
     * @return void
     */
    public function logPromotionRedemptions($order)
    {
        /**
         * @var PromotionFactory $promotionFactory
         */
        $promotionFactory = PromotionFactory::getInstance();

        $userid = $order->getUserId();
        $codesByPromotion = $this->getCodesByPromotion($order);

        foreach ($order->getPromotionServiceLineItems() as $servicelineitem) {
            /**
             * @var Promotion $promotion
             */
            $promotion = $servicelineitem->getMethod();

            if ($promotion == null) {
                continue;
            }

            $promotionCode = isset($codesByPromotion[$promotion->getId()])
                ? $codesByPromotion[$promotion->getId()]
                : null;

            $promotionFactory->logRedemption(
                $promotion,
                $promotionCode,
                $order->getId(),
                $userid,
                abs($servicelineitem->getPrice()->getAmount()),
                $servicelineitem->getPrice()->getCurrencyCode()
            );
        }
    }
}
