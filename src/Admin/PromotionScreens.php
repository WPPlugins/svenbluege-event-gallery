<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\Promotion\PromotionListQuery;
use Svenbluege\Component\Eventgallery\Administrator\Library\Promotion\PromotionToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PromotionFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\Promotion;
use Svenbluege\Component\Eventgallery\Site\Library\Promotion\PromotionRecord;

defined('ABSPATH') || exit;

/**
 * What the views of the promotion list and of the form of a promotion hand their templates on
 * WordPress - what View\Promotions\HtmlView and View\Promotion\HtmlView of the component hand them
 * on Joomla: the promotions the search tools find, the form of a promotion with its codes and the
 * rows of its rules, and the toolbars as definitions of the shared code
 * (Promotion\PromotionToolbars). The rules of the record are shared code (Promotion\PromotionRecord),
 * which the records port, the save of the form (before(), check(), copy(), after()) and the
 * delete of the list ask. concepts/promotions.md, "On WordPress".
 */
final class PromotionScreens
{
    /** The record of a promotion in the records port. */
    public const RECORD = 'Promotion';

    /**
     * The list: every promotion the search, the filters and the sort of the address find, on one
     * page - a site has a handful of promotions, so there is no Screen Option of the page size.
     */
    public static function list(BackendView $view): void
    {
        $state = ListRequest::onePage(PromotionListQuery::definition());
        $db = Container::get(DatabaseInterface::class);
        $ids = (array) $db->setQuery((new PromotionListQuery($db))->query($state))->loadColumn();

        $factory = PromotionFactory::getInstance();
        $view->items = array_values(array_filter(
            array_map(static fn ($id) => $factory->getPromotionById((int) $id, false), $ids),
            static fn ($promotion): bool => $promotion instanceof Promotion
        ));
        $view->state = null;
        $view->listState = $state;
        $view->filterForm = self::filterForm();
        $view->isFiltered = $state->isFiltered();
        // the toggles, Publish and Unpublish for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(PromotionToolbars::list($view->canChange));
    }

    /**
     * The form: the form engine over admin/forms/promotion.xml with Joomla's form control `jform`,
     * bound with the row, its codes and the rows of its rules - or with the posted fields of a save
     * which was refused. A nested definition, which the rows cannot show, leaves its rows empty and
     * the notice of Joomla's model says so. Published is disabled for a user without
     * core.edit.state. An id nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the promotion; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? (int) Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('promotions', 'notfound'));
        }

        $form = WatermarkScreens::engineForm('promotion');
        if (!Screens::may('core.edit.state')) {
            // shown, not stored (FormTasks, stateFields)
            $form->setFieldAttribute('published', 'disabled', 'true');
        }
        $stored = $row === null ? [] : (array) $row + [
            'codes' => PromotionRecord::codes($id),
            'codes_bulk' => '',
            'conditionrules' => PromotionRecord::rows($row->conditions),
            'discountrules' => PromotionRecord::rows($row->discounts),
        ];
        $form->bind($posted ?? $stored);
        $form->setValue('id', null, $id);

        if ($row !== null && (PromotionRecord::isNested($row->conditions) || PromotionRecord::isNested($row->discounts))) {
            $view->notices[] = ['info', Container::translator()->t('COM_EVENTGALLERY_PROMOTION_RULES_NOT_EDITABLE')];
        }

        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'name' => ''];
        $view->isNew = $id < 1;
        $view->state = null;
        $saved = $id > 0 ? PromotionFactory::getInstance()->getPromotionById($id, false) : null;
        $view->saved = $saved instanceof Promotion ? $saved : null;
        $view->setToolbar(PromotionToolbars::form($view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * Before the check of a save: the rules of the rows as the JSON of the columns, a nested
     * definition of the stored promotion kept (PromotionRecord::row()). The fields of the codes and
     * of the rows stay for the rules of the form; the records port stores only the columns. A copy
     * keeps nothing of its original, as Joomla's save2copy saves with the id 0.
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id, string $action): array
    {
        return PromotionRecord::row($data, $action === 'save2copy' ? 0 : $id) + $data;
    }

    /**
     * What a save refuses beside the rules of its form, the sentences of the record
     * (PromotionRecord::refusals()): a code twice, no discount rule, a code of another promotion.
     * A copy is checked as it is stored: without codes, against every promotion.
     *
     * @param array<string, mixed> $data the fields as before() left them
     *
     * @return string[]
     */
    public static function check(array $data, int $id, string $action): array
    {
        if ($action === 'save2copy') {
            return PromotionRecord::refusals(PromotionRecord::copy($data, []), 0);
        }

        return PromotionRecord::refusals($data, $id);
    }

    /**
     * Save as Copy of a promotion (PromotionRecord::copy()): no codes, unpublished, at 0, a name of
     * its own. When the original had codes the note of the form says that the copy has none
     * (`copiedwithoutcodes`), as the warning of Joomla's model.
     *
     * @param array<string, mixed> $data the filtered fields
     * @param string|null          $note the note of the form after the copy
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id, ?string &$note = null): array
    {
        if (PromotionRecord::hasCodes($data)) {
            $note = 'copiedwithoutcodes';
        }

        return PromotionRecord::copy($data, PromotionRecord::names());
    }

    /**
     * What goes with the stored promotion: its codes (none for a copy), an end of the validity the
     * form emptied as NULL - the records port leaves a NULL out of an update -, and the promotions
     * the factory keeps for the request.
     *
     * @param array<string, mixed> $fields the fields as the form filtered them
     */
    public static function after(object $row, array $fields, ?object $before, string $action): void
    {
        $id = (int) $row->id;
        PromotionRecord::storeCodes($id, $action === 'save2copy' ? [] : PromotionRecord::codeList($fields));

        $db = Container::get(DatabaseInterface::class);
        foreach (['validfrom', 'validto'] as $column) {
            if (\array_key_exists($column, $fields) && (string) $fields[$column] === '' && $row->$column !== null) {
                $db->setQuery($db->getQuery(true)
                    ->update($db->quoteName(PromotionRecord::TABLE))
                    ->set($db->quoteName($column) . ' = NULL')
                    ->where($db->quoteName(PromotionRecord::KEY) . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER))
                    ->execute();
            }
        }

        PromotionRecord::changed();
    }

    /**
     * Delete of the checked promotions: the rows through the records port, then their codes and
     * their redemption log (PromotionRecord::deleteWith()), as the model of Joomla deletes them.
     *
     * @param int[] $ids
     *
     * @return array{0: string, 1: int}
     */
    public static function delete(string $action, array $ids): array
    {
        $records = Container::records();
        $deleted = [];
        foreach ($ids as $id) {
            if (self::row((int) $id) !== null) {
                $records->delete(self::RECORD, (int) $id);
                $deleted[] = (int) $id;
            }
        }
        PromotionRecord::deleteWith($deleted);
        PromotionRecord::changed();

        return ['deleted', \count($deleted)];
    }

    /** The search tools of the list (forms/filter_promotions.xml), without a form control. */
    private static function filterForm(): Form
    {
        $form = new Form('com_eventgallery.promotions.filter');
        if (!$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/filter_promotions.xml')) {
            throw new \RuntimeException('Event Gallery has no filter form of the promotion list.');
        }

        return $form;
    }

    /** The stored row of a promotion, which the form is bound with. */
    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(PromotionRecord::TABLE))
            ->where($db->quoteName(PromotionRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
