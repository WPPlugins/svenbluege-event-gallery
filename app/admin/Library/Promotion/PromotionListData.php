<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Administrator\Library\Promotion;

use Svenbluege\Component\Eventgallery\Administrator\Library\Method\MethodListData;
use Svenbluege\Component\Eventgallery\Site\Library\Common\Money;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeGroupFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ConditionGroup;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Condition\ConditionInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion;

defined('ABSPATH') || exit;

/**
 * What a row of the promotion list says in words, besides the name: the discount rules ("10 % off
 * the cart, at most 20.00 EUR", "Free shipping"), the condition rules ("Cart value at least 20.00
 * EUR") and how they combine, the codes, the validity now and the redemptions. The words come from
 * the rules as they are stored, so the list tells what the checkout does. Shared code: the
 * words through the translator of the platform, the dates through its dates (the time zone of the
 * visitor; on WordPress the one of the site), the user groups by the groups of the platform. See
 * documentation_internal/concepts/promotions.md, "The list".
 */
class PromotionListData
{
    public const VALIDITY_ACTIVE = 'active';
    public const VALIDITY_PENDING = 'pending';
    public const VALIDITY_EXPIRED = 'expired';

    /** The codes a row shows; the rest is a number. */
    public const SHOWN_CODES = 3;

    /** The words of the comparisons of a condition rule, as the form names them. */
    private const OPERATORS = [
        '>=' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_GTE',
        '>' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_GT',
        '<=' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_LTE',
        '<' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_LT',
        '==' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_EQ',
        '!=' => 'COM_EVENTGALLERY_PROMOTION_OPERATOR_NEQ',
    ];

    /**
     * One line per discount rule.
     *
     * @return string[]
     */
    public static function discounts(Promotion $promotion): array
    {
        $lines = [];

        foreach ($promotion->getDiscounts() as $discount) {
            $rule = method_exists($discount, 'getRule') ? $discount->getRule() : new \stdClass();
            $type = (string)($rule->type ?? '');
            $percent = MethodListData::number((float)($rule->percent ?? $rule->value ?? 0));
            $amount = (string)new Money((float)($rule->amount ?? $rule->value ?? 0), null);
            $targets = self::formatsOf($rule);

            switch ($type) {
                case 'cart.percent':
                    $line = self::t('COM_EVENTGALLERY_PROMOTIONS_DISCOUNT_CART_PERCENT', $percent);
                    break;
                case 'cart.fixed':
                    $line = self::t('COM_EVENTGALLERY_PROMOTIONS_DISCOUNT_CART_FIXED', $amount);
                    break;
                case 'imagetype.percent':
                    $line = self::t('COM_EVENTGALLERY_PROMOTIONS_DISCOUNT_FORMATS_PERCENT', $percent, $targets);
                    break;
                case 'imagetype.fixed':
                    $line = self::t('COM_EVENTGALLERY_PROMOTIONS_DISCOUNT_FORMATS_FIXED', $amount, $targets);
                    break;
                case 'shipping.free':
                    $line = self::t('COM_EVENTGALLERY_PROMOTION_DISCOUNT_FREE_SHIPPING');
                    break;
                default:
                    continue 2;
            }

            $max = (float)($rule->maxdiscount ?? 0);
            if ($max > 0 && in_array($type, ['cart.percent', 'imagetype.percent'], true)) {
                $line = self::t('COM_EVENTGALLERY_PROMOTIONS_DISCOUNT_AT_MOST', $line, (string)new Money($max, null));
            }

            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * The condition rules: one line per rule, and whether all of them or one is enough. No rule:
     * the promotion applies to every cart.
     *
     * @return array{all: bool, lines: string[]}
     */
    public static function conditions(Promotion $promotion): array
    {
        $group = $promotion->getConditions();
        $lines = [];

        foreach ($group->getChildren() as $condition) {
            $line = self::conditionLine($condition);
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return ['all' => $group->getOperator() !== ConditionGroup::OPERATOR_OR, 'lines' => $lines];
    }

    /**
     * The line above the condition rules, in the list and on the form: one rule, all of them or one
     * of them must be met; '' without a rule.
     *
     * @param array{all: bool, lines: string[]} $conditions what conditions() returns
     */
    public static function conditionsHeading(array $conditions): string
    {
        $count = count($conditions['lines']);
        if ($count === 0) {
            return '';
        }

        return self::t($count === 1 ? 'COM_EVENTGALLERY_PROMOTIONS_CONDITIONS_ONE'
            : ($conditions['all'] ? 'COM_EVENTGALLERY_PROMOTIONS_CONDITIONS_ALL' : 'COM_EVENTGALLERY_PROMOTIONS_CONDITIONS_ANY'));
    }

    private static function conditionLine(ConditionInterface $condition): string
    {
        if ($condition instanceof ConditionGroup) {
            // the form cannot show nested groups; the list names them
            return Container::translator()->plural('COM_EVENTGALLERY_PROMOTIONS_CONDITION_GROUP', count($condition->getChildren()));
        }

        $rule = method_exists($condition, 'getRule') ? $condition->getRule() : new \stdClass();
        $type = (string)($rule->type ?? '');
        $operator = self::t(self::OPERATORS[(string)($rule->operator ?? $rule->op ?? '>=')] ?? self::OPERATORS['>=']);
        $value = (float)($rule->value ?? 0);
        $count = MethodListData::number($value);
        $money = (string)new Money($value, null);

        switch ($type) {
            case 'cart.subtotal':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_CART_SUBTOTAL'), $operator, $money);
            case 'cart.itemcount':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_CART_ITEMCOUNT'), $operator, $count);
            case 'cart.lineitemcount':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_CART_LINEITEMCOUNT'), $operator, $count);
            case 'cart.containsimagetype':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_LIST', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_CONTAINS_IMAGETYPE'), self::formatsOf($rule));
            case 'cart.imagetype.quantity':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE_OF', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPE_QUANTITY'), self::formatsOf($rule), $operator, $count);
            case 'cart.imagetype.subtotal':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE_OF', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPE_SUBTOTAL'), self::formatsOf($rule), $operator, $money);
            case 'cart.imagetypegroup.quantity':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_COMPARE_OF', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_IMAGETYPEGROUP_QUANTITY'), self::formatsOf($rule), $operator, $count);
            case 'cart.baskettype':
                $types = array_map(static fn($basket) => self::t('COM_EVENTGALLERY_PROMOTION_BASKETTYPE_' . strtoupper($basket)),
                    self::listOf($rule->baskettype ?? $rule->value ?? []));
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_LIST', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_BASKETTYPE'), implode(', ', $types));
            case 'cart.folder':
                $only = strtolower((string)($rule->mode ?? 'contains')) === 'only';
                return self::t($only ? 'COM_EVENTGALLERY_PROMOTIONS_RULE_FOLDER_ONLY' : 'COM_EVENTGALLERY_PROMOTIONS_RULE_FOLDER_CONTAINS',
                    implode(', ', self::listOf($rule->folder ?? $rule->folders ?? [])));
            case 'customer.usergroup':
                return self::t('COM_EVENTGALLERY_PROMOTIONS_RULE_LIST', self::t('COM_EVENTGALLERY_PROMOTION_CONDITION_USERGROUP'),
                    implode(', ', self::userGroups(self::listOf($rule->usergroupid ?? $rule->usergroupids ?? []))));
        }

        return '';
    }

    /**
     * The codes a row shows and how many more there are; none: the promotion applies automatically.
     *
     * @return array{shown: string[], more: int, automatic: bool}
     */
    public static function codes(Promotion $promotion): array
    {
        $codes = array_map(static fn($code) => (string)$code->getCode(), $promotion->getCodes());

        return [
            'shown' => array_slice($codes, 0, self::SHOWN_CODES),
            'more' => max(0, count($codes) - self::SHOWN_CODES),
            'automatic' => $promotion->isAutomatic(),
        ];
    }

    /**
     * The validity in words and its state now: "Always", "from ...", "until ...", "... - ...". The
     * dates are stored in UTC and shown in the time zone of the user.
     *
     * @return array{text: string, state: string}
     */
    public static function validity(Promotion $promotion, ?int $now = null): array
    {
        $from = self::date($promotion->getValidFrom());
        $to = self::date($promotion->getValidTo());

        if ($from === '' && $to === '') {
            $text = self::t('COM_EVENTGALLERY_PROMOTIONS_VALID_ALWAYS');
        } elseif ($to === '') {
            $text = self::t('COM_EVENTGALLERY_PROMOTIONS_VALID_FROM', $from);
        } elseif ($from === '') {
            $text = self::t('COM_EVENTGALLERY_PROMOTIONS_VALID_UNTIL', $to);
        } else {
            $text = self::t('COM_EVENTGALLERY_PROMOTIONS_VALID_BETWEEN', $from, $to);
        }

        $now = $now ?? time();
        $state = self::VALIDITY_ACTIVE;
        if (!$promotion->isWithinValidityPeriod($now)) {
            $start = self::isOpen($promotion->getValidFrom()) ? false : strtotime((string)$promotion->getValidFrom());
            $state = $start !== false && $now < $start ? self::VALIDITY_PENDING : self::VALIDITY_EXPIRED;
        }

        return ['text' => $text, 'state' => $state];
    }

    /**
     * The badge of a validity which does not hold now, in the list and on the form: "Expired" in
     * amber, "Not yet active" neutral; none while the promotion is valid. The template prints it
     * (`<span class="badge {class}" data-eg-badge="{state}">`, the text of the key).
     *
     * @param string $state the state of validity()
     *
     * @return array{state: string, class: string, key: string}|null
     */
    public static function validityBadge(string $state): ?array
    {
        $badges = [
            self::VALIDITY_EXPIRED => ['eg-badge-warning', 'COM_EVENTGALLERY_PROMOTIONS_BADGE_EXPIRED'],
            self::VALIDITY_PENDING => ['eg-badge-neutral', 'COM_EVENTGALLERY_PROMOTIONS_BADGE_PENDING'],
        ];
        if (!isset($badges[$state])) {
            return null;
        }
        [$class, $key] = $badges[$state];

        return ['state' => $state, 'class' => $class, 'key' => $key];
    }

    /**
     * "3 / 250", "1 / unlimited" - of the whole promotion, across its codes.
     */
    public static function redemptions(Promotion $promotion): string
    {
        $max = $promotion->getMaxRedemptions();

        return self::t('COM_EVENTGALLERY_PROMOTIONS_REDEMPTIONS_OF', $promotion->getRedemptionCount(),
            $max > 0 ? (string)$max : self::t('COM_EVENTGALLERY_PROMOTION_UNLIMITED'));
    }

    private static function isOpen($value): bool
    {
        return $value === null || $value === '' || $value === '0000-00-00 00:00:00';
    }

    private static function date($value): string
    {
        return self::isOpen($value) ? '' : Container::dates()->format((string)$value, 'DATE_FORMAT_LC5');
    }

    /** A text of the language, with its arguments. */
    private static function t(string $key, mixed ...$args): string
    {
        return Container::translator()->t($key, ...$args);
    }

    /**
     * The formats and format groups a rule names, by their names, or "all formats".
     */
    private static function formatsOf(object $rule): string
    {
        $names = [];

        foreach (self::listOf($rule->imagetypeid ?? $rule->imagetypeids ?? []) as $id) {
            $format = ImageTypeFactory::getInstance()->getImagetypeById($id);
            $names[] = $format !== null ? (string)$format->getName() : '#' . $id;
        }
        foreach (self::listOf($rule->imagetypegroupid ?? $rule->imagetypegroupids ?? []) as $id) {
            $group = ImageTypeGroupFactory::getInstance()->getImagetypegroupById($id);
            $names[] = $group !== null ? (string)$group->getName() : '#' . $id;
        }

        return $names === [] ? self::t('COM_EVENTGALLERY_PROMOTIONS_ALL_FORMATS') : implode(', ', $names);
    }

    /**
     * The titles of the user groups of the platform (the groups of Joomla, the roles of WordPress),
     * in the order of the rule; "#<id>" for a group the platform does not have.
     *
     * @param string[] $ids
     * @return string[]
     */
    private static function userGroups(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $titles = [];
        foreach (Container::groups()->all() as $group) {
            $titles[(string)$group['id']] = (string)$group['title'];
        }

        return array_map(static fn($id) => $titles[(string)$id] ?? '#' . $id, $ids);
    }

    /**
     * A rule value as a list of strings: a list, one value or a comma separated string.
     *
     * @return string[]
     */
    private static function listOf($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        $items = is_array($value) ? $value : explode(',', (string)$value);

        return array_values(array_filter(array_map(static fn($item) => trim((string)$item), $items), static fn($item) => $item !== ''));
    }
}
