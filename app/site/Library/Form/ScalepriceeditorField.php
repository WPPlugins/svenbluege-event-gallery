<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The quantity prices of a format (type scalepriceeditor): the Vue editor of
 * media/backend/vue/scalepriceeditor replaces the text input with a table of the prices which is
 * edited in place, and posts the same JSON ([{"quantity": 10, "price": "2.00"}, ...]) in a hidden
 * input of the same name. The editor reads its texts from data-i18n (translated here, by the name
 * the component uses), the money of the shop from data-money (money()), so its table shows a
 * price like "How buyers see it" of the same page, and the ids of the fields named by the
 * attributes pricefield and typefield of the form XML from data-price-field and data-type-field:
 * the price of the format is its first row, and the price types with packages show the price of a
 * package. The Joomla field of the component is a shell over markup(), which loads the scripts of
 * the backend besides (concepts/format-screens.md, "The quantity price editor").
 */
final class ScalepriceeditorField extends Field
{
    protected $type = 'scalepriceeditor';

    /**
     * The language keys of the editor's texts, by the name Scalepriceeditor.vue uses. %d is a
     * quantity or the number of a row, %s an amount of money.
     */
    public const TEXT_KEYS = [
        'quantity' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_QUANTITY',
        'range' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_RANGE',
        'price' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_PRICE',
        'saving' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_SAVING',
        'package' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_PACKAGE',
        'actions' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ACTIONS',
        'caption' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_CAPTION',
        'empty' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_EMPTY',
        'add' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ADD',
        'basePrice' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_BASE_PRICE',
        'orMore' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_OR_MORE',
        'rangeText' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_RANGE_TEXT',
        'savingText' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_SAVING_TEXT',
        'packageText' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_PACKAGE_TEXT',
        'quantityLabel' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_QUANTITY_LABEL',
        'priceLabel' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_PRICE_LABEL',
        'removeLabel' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_REMOVE_LABEL',
        'removeRowLabel' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_REMOVE_ROW_LABEL',
        'errorQuantity' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ERROR_QUANTITY',
        'errorDuplicate' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ERROR_DUPLICATE',
        'errorPrice' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ERROR_PRICE',
        'fixRow' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_FIX_ROW',
        'saveBlocked' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_SAVE_BLOCKED',
        'warningNotCheaper' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_WARNING_NOT_CHEAPER',
        'added' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_ADDED',
        'removed' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_REMOVED',
        'removedRow' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_REMOVED_ROW',
        'moved' => 'COM_EVENTGALLERY_IMAGETYPE_SCALEPRICE_MOVED',
    ];

    protected function control(): string
    {
        return self::markup($this->name, $this->id, $this->value, $this->fieldId('pricefield'), $this->fieldId('typefield'));
    }

    /** The id of the field of the same form which an attribute of the XML names, '' without one. */
    private function fieldId(string $attribute): string
    {
        $name = (string) $this->element[$attribute];
        $field = ($name !== '' && $this->form !== null) ? $this->form->getField($name) : false;

        return $field ? (string) $field->id : '';
    }

    /**
     * The control: the span the editor mounts on, with its texts, the money of the shop and the
     * ids of the price and the price type, around the text input with the JSON of the prices.
     *
     * @param mixed  $value        the JSON of the quantity prices; empty for none
     * @param string $priceFieldId the id of the field of the price of the format, '' for none
     * @param string $typeFieldId  the id of the field of the price type, '' for none
     */
    public static function markup(string $name, string $id, $value, string $priceFieldId, string $typeFieldId): string
    {
        if (empty($value)) {
            $value = '[]';
        }
        $translator = Container::translator();
        $texts = array_map(static fn (string $key) => $translator->t($key), self::TEXT_KEYS);

        return '<span class="scale-price-editor"'
            . ' data-i18n="' . self::escape((string) json_encode($texts, JSON_UNESCAPED_UNICODE), ENT_QUOTES) . '"'
            . ' data-money="' . self::escape((string) json_encode(self::money(), JSON_UNESCAPED_UNICODE), ENT_QUOTES) . '"'
            . ' data-price-field="' . self::escape($priceFieldId, ENT_QUOTES) . '"'
            . ' data-type-field="' . self::escape($typeFieldId, ENT_QUOTES) . '">'
            . '<input type="text" value="' . self::escape(is_scalar($value) ? (string) $value : '', ENT_QUOTES) . '"'
            . ' id="' . self::escape($id, ENT_QUOTES) . '" name="' . self::escape($name, ENT_QUOTES) . '">'
            . '</span>';
    }

    /**
     * How the scripts of the format page write an amount of money, like Common\Money on the site:
     * COM_EVENTGALLERY_MONEY_FORMAT with the currency symbol of the shop and the separators of the
     * language (media/backend/js/FormatPage.js, formatMoney()). The quantity price editor and
     * "How buyers see it" (Imagetype\HtmlView) take it from here.
     *
     * @return array{format: string, symbol: string, code: string, decimals: string, thousands: string}
     */
    public static function money(): array
    {
        $checkout = Main::getInstance()->getCheckout();

        return [
            'format' => Container::translator()->t('COM_EVENTGALLERY_MONEY_FORMAT'),
            'symbol' => (string) $checkout->getCurrencySymbol(),
            'code' => (string) $checkout->getCurrencyCode(),
            'decimals' => self::separator('DECIMALS_SEPARATOR', '.'),
            'thousands' => self::separator('THOUSANDS_SEPARATOR', ','),
        ];
    }

    /** A separator of the language (DECIMALS_SEPARATOR, THOUSANDS_SEPARATOR), the default when the language has none. */
    private static function separator(string $key, string $default): string
    {
        $text = Container::translator()->t($key);

        return $text === $key ? $default : $text;
    }
}
