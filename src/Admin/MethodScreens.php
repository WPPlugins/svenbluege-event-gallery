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
use Svenbluege\Component\Eventgallery\Administrator\Library\Method\MethodFormData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Method\MethodListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Method\MethodToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Database\StoredSecrets;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\AbstractFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ShippingMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\SurchargeMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\DummyMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\MethodRegistry;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\ShippingMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\SurchargeMethod;

defined('ABSPATH') || exit;

/**
 * What the views of the three method lists and their forms hand their templates on WordPress -
 * what View\Methods\MethodsView and View\Method\MethodView of the component hand them on Joomla:
 * the methods in the order of checkout, the method checkout preselects, whether the user may change
 * the state, the form of a method with the fieldset of its provider, and the toolbars as the
 * definitions of the shared code (Method\MethodToolbars). The star of a list is
 * Methods\MethodRecord::makeDefault(); the hooks of the save of a form do what Model\MethodModel
 * and MethodController do on Joomla. concepts/method-screens.md, "On WordPress".
 */
final class MethodScreens
{
    /**
     * The lists by their screen: the kind, the record of the records port, the factory of its
     * methods, the class every method of the table extends, and the form of a method.
     */
    private const LISTS = [
        'paymentmethods' => ['payment', 'Paymentmethod', PaymentMethodFactory::class, PaymentMethod::class, 'paymentmethod'],
        'shippingmethods' => ['shipping', 'Shippingmethod', ShippingMethodFactory::class, ShippingMethod::class, 'shippingmethod'],
        'surcharges' => ['surcharge', 'Surcharge', SurchargeMethodFactory::class, SurchargeMethod::class, 'surcharge'],
    ];

    /**
     * A list: every method of the table by position, then id, as Model\MethodsModel reads them. A
     * row whose class nobody has - the registry does not answer its name and it is no method of
     * the kind - is a DummyMethod, which says Plugin missing with the stored class; every other
     * row is the method of the factory. The free plugin ends the payment and the shipping methods
     * with the line about Extended (Admin\ExtendedOffer).
     */
    public static function list(BackendView $view): void
    {
        [$kind, $record, $factory, $class, $item] = self::LISTS[$view->screen];
        $db = Container::get(DatabaseInterface::class);
        $rows = (array) $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName((string) MethodRecord::table($record)))
            ->order([$db->quoteName('ordering'), $db->quoteName('id')]))
            ->loadObjectList();

        $registry = Container::get(MethodRegistry::class);
        $methods = $factory::getInstance();
        $items = [];
        foreach ($rows as $row) {
            $name = (string) $row->classname;
            $items[] = is_subclass_of($registry->classOf($name) ?? $name, $class)
                ? $methods->getMethodById((int) $row->id, false)
                : new DummyMethod($row);
        }

        $view->kind = $kind;
        $view->listName = $view->screen;
        $view->itemName = $item;
        $view->items = $items;
        $view->state = null;
        $view->effectiveDefault = MethodListData::effectiveDefaultId($items);
        // the toggles, the star and the arrows for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        // the free plugin: the line about Extended below the payment and the shipping methods
        $view->showExtendedOffer = ExtendedOffer::shown();
        $view->compareUrl = ExtendedOffer::COMPARE_URL;
        $view->setToolbar(MethodToolbars::list($view->screen, $item, $view->canChange, $view->offers($item)));
    }

    /** The row of a new method, as Model\MethodModel::newMethod() builds it on Joomla. */
    private const NEW_ROW = [
        'id' => 0, 'name' => '', 'displayname' => '', 'description' => '', 'data' => '', 'classname' => '',
        'price' => 0, 'price_percentaged' => 0, 'taxrate' => 0, 'currency' => '', 'published' => 0,
        'default' => 0, 'ordering' => 0, 'supportsdigital' => 1, 'needsaddressdata' => 1, 'sendmail' => 1,
    ];

    /**
     * The form of a method: the engine form of the screen (admin/forms/<screen>.xml) with the
     * fieldset of its provider (formOf()), bound with the stored row - or with the posted fields
     * of a save which was refused -, what Method\MethodFormData makes of it, and the toolbar. A
     * user without core.edit.state sees Published and Default disabled, as on Joomla
     * (Model\StateFieldsTrait); the save leaves them out. An id nobody has leads back to the list
     * with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the method; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        [$list, $kind, $record] = self::ofForm($view->screen);
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($record, $id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address($list, 'notfound'));
        }

        $form = self::formOf($view->screen, $id, $posted ?? []);
        if (!Screens::may('core.edit.state')) {
            foreach (['published', 'default'] as $field) {
                $form->setFieldAttribute($field, 'disabled', 'true');
                if ($form->getFieldAttribute($field, 'default') === '1') {
                    $form->setFieldAttribute($field, 'default', '0');
                }
            }
        }
        $form->bind($posted ?? ($row !== null ? (array) $row : []));
        $form->setValue('id', null, $id);

        $view->kind = $kind;
        $view->itemName = $view->screen;
        $view->item = $row ?? (object) self::NEW_ROW;
        $view->form = $form;
        $view->state = null;
        foreach (MethodFormData::of($form, $kind, $view->item) as $property => $value) {
            $view->$property = $value;
        }
        $view->setToolbar(MethodToolbars::form($view->screen, $view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * The form of the save of the task of the request (the hook `formOf` of Admin\FormTasks): the
     * fields of the provider of the method of the address - of the original for Save as Copy, which
     * so holds its secrets -, or of the posted class for a new method; the posted fields are
     * filtered and checked with it.
     *
     * @param int $id the method of the address; 0 for a new one
     */
    public static function saveForm(int $id): Form
    {
        return self::formOf(self::screenOfTheTask(), $id, FormTasks::posted());
    }

    /**
     * Before the check of a save: a saved method keeps its stored class whatever is posted - a copy
     * the class of its original -, and a secret field of the provider posted empty gets the stored
     * secret back (Database\StoredSecrets), as Model\MethodModel does on Joomla.
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function before(array $data, int $id, string $action, Form $form): array
    {
        if ($id > 0) {
            $row = self::row(self::ofForm(self::screenOfTheTask())[2], $id);
            if ($row !== null) {
                $data['classname'] = (string) $row->classname;
            }
        }

        return StoredSecrets::keep($data, self::storedSecrets($form));
    }

    /**
     * What a save refuses beside the rules of its form: a new method or a copy whose class is no
     * provider the registry answers for the kind (the folder of the provider field), as
     * MethodModel::save() refuses it on Joomla.
     *
     * @param array<string, mixed> $data the fields as the record takes them
     *
     * @return string[] the sentences of what is refused
     */
    public static function check(array $data, int $id, string $action): array
    {
        if ($id > 0 && $action !== 'save2copy') {
            return [];
        }
        $providers = self::providers(WatermarkScreens::engineForm(self::screenOfTheTask()));

        return \in_array((string) ($data['classname'] ?? ''), $providers, true)
            ? []
            : [Container::translator()->t('COM_EVENTGALLERY_METHOD_PROVIDER_INVALID')];
    }

    /**
     * The reload of the form (the task `<item>.reload`, MethodForm.js on a change of the provider):
     * the form with the posted fields and the fieldset of the posted provider, nothing stored - as
     * a save which is refused answers it, so the input is kept without a session. A saved method
     * keeps its stored class. A class which is no provider of the kind is refused as a save
     * refuses it (check()); the form then has no fieldset of a provider.
     */
    public static function reload(int $id): void
    {
        $screen = self::screenOfTheTask();
        $posted = FormTasks::posted();
        $errors = [];
        $row = $id > 0 ? self::row(self::ofForm($screen)[2], $id) : null;
        if ($row !== null) {
            $posted['classname'] = (string) $row->classname;
        } elseif ($id < 1 && \is_string($posted['classname'] ?? null) && $posted['classname'] !== '') {
            $errors = self::check(['classname' => $posted['classname']], 0, 'reload');
        }

        FormTasks::refused($screen, $posted, $id, $errors);
    }

    /**
     * Save as Copy of a method: the posted fields named, unpublished, not the default and placed by
     * the rules of the record (MethodRecord::copy()).
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        $record = self::ofForm(self::screenOfTheTask())[2];

        return MethodRecord::copy($data, MethodRecord::names($record));
    }

    /**
     * What goes with the stored method: its provider stores its settings with the id the save gave
     * it (onSaveAdminForm(), with the stored secrets the form holds), and "Default" makes it the
     * only default - also on the first save, never for a copy -, as MethodController::postSaveHook()
     * on Joomla.
     *
     * @param array<string, mixed> $fields the fields as the form filtered them
     */
    public static function after(object $row, array $fields, ?object $before, string $action, Form $form): void
    {
        [, , $record, $factory] = self::ofForm(self::screenOfTheTask());
        $id = (int) $row->id;

        // the factories read the stored method anew
        AbstractFactory::clear();
        $method = $factory::getInstance()->getMethodById($id, false);
        if ($method !== null && !$method instanceof DummyMethod) {
            $method->onSaveAdminForm(array_merge(StoredSecrets::keep($fields, self::storedSecrets($form)), ['id' => $id]));
        }
        AbstractFactory::clear();

        if ((int) ($fields['default'] ?? 0) === 1 && $action !== 'save2copy') {
            MethodRecord::makeDefault($record, $id);
        }
    }

    /**
     * The engine form of a method screen with the fieldset and the stored settings of its provider
     * (onPrepareAdminForm()): of the stored method for a saved one; for a new one of the posted
     * class, or of the only provider of the kind when there is one, as MethodModel::newMethod() -
     * only a class the registry answers for the kind (the folder of the provider field).
     *
     * @param array<string, mixed> $posted the posted fields
     */
    private static function formOf(string $screen, int $id, array $posted): Form
    {
        $factory = self::ofForm($screen)[3];
        $form = WatermarkScreens::engineForm($screen);

        if ($id > 0) {
            $method = $factory::getInstance()->getMethodById($id, false);
        } else {
            $providers = self::providers($form);
            $class = \is_string($posted['classname'] ?? null) ? $posted['classname'] : '';
            if ($class === '' && \count($providers) === 1) {
                $class = $providers[0];
                $form->setValue('classname', null, $class);
            }
            $method = \in_array($class, $providers, true) ? new $class((object) (['classname' => $class] + self::NEW_ROW)) : null;
        }

        return $method !== null && !$method instanceof DummyMethod ? $method->onPrepareAdminForm($form) : $form;
    }

    /**
     * The secret fields of the provider (type="secret") with what the form holds for them: the
     * stored settings the provider put there (onPrepareAdminForm()).
     *
     * @return array<string, string>
     */
    private static function storedSecrets(Form $form): array
    {
        $stored = [];
        foreach ($form->getXml()?->xpath('//field[@type="secret"]') ?: [] as $field) {
            $name = (string) $field['name'];
            $stored[$name] = (string) $form->getValue($name, null, '');
        }

        return $stored;
    }

    /**
     * @return string[] the providers of the kind of the folder the provider field of the form names
     */
    private static function providers(Form $form): array
    {
        return Container::get(MethodRegistry::class)->providersOf((string) $form->getFieldAttribute('classname', 'plugin_folder'));
    }

    /**
     * The list of a form screen, the kind, the record and the factory of its methods.
     *
     * @return array{0: string, 1: string, 2: string, 3: class-string}
     */
    private static function ofForm(string $screen): array
    {
        foreach (self::LISTS as $list => [$kind, $record, $factory, , $item]) {
            if ($item === $screen) {
                return [$list, $kind, $record, $factory];
            }
        }

        throw new \InvalidArgumentException('No form of a method: ' . esc_html($screen));
    }

    /** The form screen whose task the request runs: paymentmethod, shippingmethod or surcharge. */
    private static function screenOfTheTask(): string
    {
        return AdminRequest::current()->controller();
    }

    private static function row(string $record, int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName((string) MethodRecord::table($record)))
            ->where($db->quoteName(MethodRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }

    /** The star of the payment methods: one default, or none changed. */
    public static function paymentDefault(?int $id): void
    {
        MethodRecord::makeDefault('Paymentmethod', $id);
    }

    /** The star of the shipping methods: one default, or none changed. */
    public static function shippingDefault(?int $id): void
    {
        MethodRecord::makeDefault('Shippingmethod', $id);
    }
}
