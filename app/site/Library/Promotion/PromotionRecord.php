<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Promotion;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\CopyName;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PromotionFactory;

defined('ABSPATH') || exit;

/**
 * The rules of the record of a promotion: what its row in #__eventgallery_promotion and its codes
 * in #__eventgallery_promotion_code get whoever stores them, on every platform
 * (architecture/platform-ports.md, "Records"). Joomla stores it through Model\PromotionModel, which
 * asks these rules; the WordPress plugin asks them in the generic save path of its records adapter
 * (table(), isId(), prepare()) and in the hooks of its promotion screens.
 *
 *  - The form edits the rules as rows; a save writes them as JSON lists whose rules carry only the
 *    keys of their type (ruleJson()). A nested definition, which the rows cannot show, is kept
 *    when the rows come back empty (keepNested()).
 *  - The codes are the rows plus the lines of the bulk field. A code twice in one save, a code of
 *    another promotion and a promotion without a discount rule are refused (refusals()).
 *  - A copy has no codes, is unpublished, starts its counter at 0 and gets a name of its own
 *    (copy()): a code exists once across all promotions.
 *  - A delete takes the codes and the redemption log with the row (deleteWith()).
 *
 * See documentation_internal/concepts/promotions.md, "The rules of the record".
 */
final class PromotionRecord
{
    /** The table of the promotions. */
    public const TABLE = '#__eventgallery_promotion';

    /** The table of the codes. */
    public const CODES = '#__eventgallery_promotion_code';

    /** The table of the redemption log. */
    public const REDEMPTIONS = '#__eventgallery_promotion_redemption';

    /** The key of a row. */
    public const KEY = 'id';

    /** The records of a promotion, by the name the application stores them under => their table. */
    public const TABLES = ['Promotion' => self::TABLE, 'Promotioncode' => self::CODES];

    /** The keys a condition row may give its rule. */
    public const CONDITION_KEYS = ['operator', 'value', 'imagetypeid', 'imagetypegroupid', 'baskettype', 'folder', 'mode', 'usergroupid'];

    /** The keys a discount row may give its rule. */
    public const DISCOUNT_KEYS = ['percent', 'amount', 'maxdiscount', 'imagetypeid', 'imagetypegroupid'];

    /** The fields of the form which are no column of the row. */
    private const FORM_ONLY = ['codes', 'codes_bulk', 'codes_bulk_maxredemptions', 'conditionrules', 'discountrules'];

    /**
     * The table of the record of a name.
     *
     * @return string|null null for a name which is no record of a promotion
     */
    public static function table(string $name): ?string
    {
        return self::TABLES[$name] ?? null;
    }

    /** Whether a text can be the id of a promotion or a code: a whole number the database counts. */
    public static function isId(string $id): bool
    {
        return ctype_digit($id);
    }

    /**
     * What a row of a promotion gets before it is written: an empty or zero date is NULL, so it
     * leaves that end of the validity open (as PromotionTable::check() writes it).
     *
     * @param object $row the row: a table object of Joomla, or a plain object
     */
    public static function prepare(object $row): void
    {
        foreach (['validfrom', 'validto'] as $column) {
            if (property_exists($row, $column) && \in_array($row->$column, ['', '0000-00-00 00:00:00'], true)) {
                $row->$column = null;
            }
        }
    }

    /**
     * Why a save of a promotion may not be stored, in the order the model of Joomla checks it: a code
     * twice in the rows and the bulk field, no discount rule, codes which other promotions have.
     * None for a save which may be stored.
     *
     * @param array<string, mixed> $data the fields of the form
     * @param int                  $id   the promotion; 0 for a new one and a copy, which then are
     *                                   compared against every promotion
     *
     * @return string[] the sentences
     */
    public static function refusals(array $data, int $id): array
    {
        $twice = self::codeTwice($data);
        if ($twice !== null) {
            return [Container::translator()->t('COM_EVENTGALLERY_PROMOTION_CODE_DUPLICATE', $twice)];
        }
        $codes = self::codeList($data);

        $row = self::row($data, $id);
        try {
            $discounts = DiscountFactory::createFromJson($row['discounts']);
        } catch (\InvalidArgumentException $e) {
            $discounts = [];
        }
        if (\count($discounts) === 0) {
            return [Container::translator()->t('COM_EVENTGALLERY_PROMOTION_DISCOUNTS_MISSING')];
        }

        $taken = self::takenCodes(array_column($codes, 'code'), $id);
        if ($taken !== []) {
            return [Container::translator()->t('COM_EVENTGALLERY_PROMOTION_CODE_TAKEN', implode(', ', $taken))];
        }

        return [];
    }

    /**
     * The columns of the row of a save: the rules of the rows as JSON (a nested definition of the
     * stored promotion kept), without the fields of the codes and the rows.
     *
     * @param array<string, mixed> $data the fields of the form
     *
     * @return array<string, mixed>
     */
    public static function row(array $data, int $id): array
    {
        $data['conditions'] = self::keepNested(self::ruleJson($data['conditionrules'] ?? [], self::CONDITION_KEYS), $id, 'conditions');
        $data['discounts'] = self::keepNested(self::ruleJson($data['discountrules'] ?? [], self::DISCOUNT_KEYS), $id, 'discounts');
        foreach (self::FORM_ONLY as $field) {
            unset($data[$field]);
        }

        return $data;
    }

    /**
     * The codes of a save: the rows of the form, then the lines of the bulk field. An empty row is
     * left out; a line of the bulk field which a row has already keeps the settings of the row, and
     * so does a row with the code of a row before it, which refusals() refuses (codeTwice()).
     *
     * @param array<string, mixed> $data the fields of the form
     *
     * @return array<int, array<string, int|string>>
     */
    public static function codeList(array $data): array
    {
        $codes = [];
        $seen = [];
        $rows = $data['codes'] ?? [];

        foreach (\is_array($rows) ? array_values($rows) : [] as $row) {
            $row = (array) $row;
            $code = trim((string) ($row['code'] ?? ''));
            // an empty row is what an admin leaves behind after removing a code
            if ($code === '') {
                continue;
            }
            $key = strtolower($code);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $codes[] = [
                'code' => $code,
                'published' => isset($row['published']) ? (int) $row['published'] : 1,
                'maxredemptions' => (int) ($row['maxredemptions'] ?? 0),
                'maxredemptionsperuser' => (int) ($row['maxredemptionsperuser'] ?? 0),
                'redemptioncount' => (int) ($row['redemptioncount'] ?? 0),
            ];
        }

        $bulkMax = max((int) ($data['codes_bulk_maxredemptions'] ?? 1), 0);
        foreach (preg_split('/\R/', (string) ($data['codes_bulk'] ?? '')) as $line) {
            $code = trim($line);
            $key = strtolower($code);
            // a code already in the rows keeps its own settings and counter
            if ($code === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;

            $codes[] = ['code' => $code, 'published' => 1, 'maxredemptions' => $bulkMax, 'maxredemptionsperuser' => 0, 'redemptioncount' => 0];
        }

        return $codes;
    }

    /** Whether the fields of a save name a code. */
    public static function hasCodes(array $data): bool
    {
        return self::codeList($data) !== [];
    }

    /**
     * The first code of the rows which a row before it has already, as it was typed; null when
     * every code of the rows is there once. Codes compare without case.
     *
     * @param array<string, mixed> $data the fields of the form
     */
    private static function codeTwice(array $data): ?string
    {
        $seen = [];
        $rows = $data['codes'] ?? [];
        foreach (\is_array($rows) ? $rows : [] as $row) {
            $code = trim((string) (((array) $row)['code'] ?? ''));
            $key = strtolower($code);
            if ($code !== '' && isset($seen[$key])) {
                return $code;
            }
            $seen[$key] = true;
        }

        return null;
    }

    /**
     * The fields of a promotion saved as a copy: no codes, unpublished, the counter at 0 and the
     * first name "Summer sale (2)" no promotion has (Database\CopyName).
     *
     * @param array<string, mixed> $data  the fields of the form
     * @param string[]             $names the names of the promotions there are (names())
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, array $names): array
    {
        $data['codes'] = [];
        $data['codes_bulk'] = '';
        $data['published'] = 0;
        $data['redemptioncount'] = 0;
        $data['name'] = CopyName::nameOfACopy((string) ($data['name'] ?? ''), $names);

        return $data;
    }

    /** @return string[] the names of the promotions there are */
    public static function names(): array
    {
        $db = self::database();

        return array_map('strval', (array) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName(self::TABLE)))
            ->loadColumn());
    }

    /**
     * The codes other promotions have, of a list: a code exists once across all promotions, else it
     * would be unclear which promotion a buyer unlocks.
     *
     * @param string[] $codes
     * @param int      $id    the promotion whose codes do not count; 0 for none
     *
     * @return string[]
     */
    public static function takenCodes(array $codes, int $id): array
    {
        if ($codes === []) {
            return [];
        }
        $db = self::database();
        $query = $db->getQuery(true)
            ->select($db->quoteName('code'))
            ->from($db->quoteName(self::CODES))
            ->where($db->quoteName('code') . ' IN (' . implode(',', array_map([$db, 'quote'], array_values($codes))) . ')')
            ->where($db->quoteName('promotionid') . ' <> :promotionid')
            ->bind(':promotionid', $id, ParameterType::INTEGER);

        return array_map('strval', (array) $db->setQuery($query)->loadColumn());
    }

    /**
     * The codes of a promotion for the rows of the form, in the order they were made.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function codes(int $id): array
    {
        if ($id < 1) {
            return [];
        }
        $db = self::database();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['code', 'published', 'maxredemptions', 'maxredemptionsperuser', 'redemptioncount']))
            ->from($db->quoteName(self::CODES))
            ->where($db->quoteName('promotionid') . ' = :promotionid')
            ->order($db->quoteName('id') . ' ASC')
            ->bind(':promotionid', $id, ParameterType::INTEGER);

        return array_map(static fn ($row): array => (array) $row, (array) $db->setQuery($query)->loadObjectList());
    }

    /**
     * Writes the codes of a promotion: a code it has keeps its row (its id), a new one is a new row,
     * a code the save does not name any more is deleted.
     *
     * @param array<int, array<string, int|string>> $codes codeList()
     * @param string|null                           $now   the moment, `Y-m-d H:i:s`; now when left out
     */
    public static function storeCodes(int $id, array $codes, ?string $now = null): void
    {
        if ($id < 1) {
            return;
        }
        $db = self::database();
        // the clock of the application; date() is a call the plugin scanner of WordPress refuses
        $now ??= (new \DateTimeImmutable())->format('Y-m-d H:i:s');

        $existing = [];
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'code']))
            ->from($db->quoteName(self::CODES))
            ->where($db->quoteName('promotionid') . ' = :promotionid')
            ->bind(':promotionid', $id, ParameterType::INTEGER);
        foreach ((array) $db->setQuery($query)->loadObjectList() as $row) {
            $existing[strtolower((string) $row->code)] = (int) $row->id;
        }

        $keep = [];
        foreach ($codes as $code) {
            $row = (object) $code;
            $row->promotionid = $id;
            $row->modified = $now;
            $known = $existing[strtolower((string) $code['code'])] ?? 0;
            if ($known > 0) {
                $row->id = $known;
                $db->updateObject(self::CODES, $row, 'id');
            } else {
                $row->created = $now;
                $db->insertObject(self::CODES, $row, 'id');
            }
            $keep[] = (int) $row->id;
        }

        $query = $db->getQuery(true)
            ->delete($db->quoteName(self::CODES))
            ->where($db->quoteName('promotionid') . ' = :promotionid')
            ->bind(':promotionid', $id, ParameterType::INTEGER);
        if ($keep !== []) {
            $query->where($db->quoteName('id') . ' NOT IN (' . implode(',', $keep) . ')');
        }
        $db->setQuery($query)->execute();
    }

    /**
     * Deletes the codes and the redemption log of deleted promotions; the rows are the caller's.
     *
     * @param int[] $ids
     */
    public static function deleteWith(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return;
        }
        $db = self::database();
        foreach ([self::CODES, self::REDEMPTIONS] as $table) {
            $db->setQuery($db->getQuery(true)
                ->delete($db->quoteName($table))
                ->where($db->quoteName('promotionid') . ' IN (' . implode(',', $ids) . ')'))
                ->execute();
        }
    }

    /** The factory keeps the promotions it read for the request: after a write it reads them again. */
    public static function changed(): void
    {
        PromotionFactory::getInstance()->clearCache();
    }

    /**
     * The JSON of the rules of the rows of a rule editor: a rule per row with a type, with only the
     * keys the rule may have and that are not empty; '' for no rule.
     *
     * @param mixed    $rows        the rows of the form
     * @param string[] $allowedKeys CONDITION_KEYS or DISCOUNT_KEYS
     */
    public static function ruleJson(mixed $rows, array $allowedKeys): string
    {
        if (!\is_array($rows)) {
            return '';
        }

        $rules = [];
        foreach (array_values($rows) as $row) {
            $row = (array) $row;
            if (!isset($row['type']) || !\is_scalar($row['type']) || trim((string) $row['type']) === '') {
                continue;
            }

            $rule = ['type' => trim((string) $row['type'])];
            foreach ($allowedKeys as $key) {
                if (!isset($row[$key])) {
                    continue;
                }
                $value = $row[$key];
                if (\is_array($value)) {
                    $value = array_values(array_filter($value, static fn ($item): bool => \is_scalar($item) && trim((string) $item) !== ''));
                    if ($value === []) {
                        continue;
                    }
                } elseif (!\is_scalar($value) || trim((string) $value) === '') {
                    continue;
                }
                $rule[$key] = $value;
            }
            $rules[] = $rule;
        }

        return $rules === [] ? '' : (string) json_encode($rules);
    }

    /**
     * The definition a save stores: the one of the rows, or - when the rows came back empty - the
     * stored one, if it is nested. The form cannot show a nested definition, so opening and saving
     * the promotion must not throw it away.
     *
     * @param string $json   the definition of the rows
     * @param string $column "conditions" or "discounts"
     */
    public static function keepNested(string $json, int $id, string $column): string
    {
        if (trim($json) !== '' || $id < 1 || !\in_array($column, ['conditions', 'discounts'], true)) {
            return $json;
        }

        $db = self::database();
        $stored = (string) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName($column))
            ->from($db->quoteName(self::TABLE))
            ->where($db->quoteName(self::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadResult();

        // an empty or flat definition really was emptied by the admin
        return trim($stored) === '' || self::isFlat(self::decode($stored)) ? $json : $stored;
    }

    /**
     * The rows of a stored definition for the form; none for a nested one, which the form cannot show.
     *
     * @return array<int, mixed>
     */
    public static function rows(?string $json): array
    {
        $definition = self::decode($json);

        return self::isFlat($definition) ? $definition : [];
    }

    /** Whether a stored definition is nested, so the rows of the form cannot show it. */
    public static function isNested(?string $json): bool
    {
        return !self::isFlat(self::decode($json));
    }

    /** @return array<int|string, mixed> */
    private static function decode(?string $json): array
    {
        if ($json === null || trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);

        return \is_array($decoded) ? $decoded : [];
    }

    /** Whether a definition is a plain list of rules without children: what the rows can show. */
    private static function isFlat(array $definition): bool
    {
        // a list, not a single group
        if ($definition !== [] && array_keys($definition) !== range(0, \count($definition) - 1)) {
            return false;
        }
        foreach ($definition as $rule) {
            if (!\is_array($rule) || isset($rule['children'])) {
                return false;
            }
        }

        return true;
    }

    /** @return DatabaseInterface the database of the container */
    private static function database(): object
    {
        return Container::get(DatabaseInterface::class);
    }
}
