<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Format;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\ScalepriceeditorField;

defined('ABSPATH') || exit;

/**
 * What the format page hands its template besides the form, on every platform: whether the
 * stored or posted quantity prices hold a row (Price Type and Price Scope are shown), and what
 * "How buyers see it" (media/backend/js/FormatPage.js) starts from - its texts, the language they
 * stand for and the money of the shop. The language is the platform's (the default language of
 * the site); the view names it. See documentation_internal/concepts/format-screens.md, "The
 * format page".
 */
final class FormatPageData
{
    /**
     * The language keys of "How buyers see it", by the name the script uses; %s is filled in there.
     */
    public const PREVIEW_TEXT_KEYS = [
        'dialogCaption' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_DIALOG',
        'dialogCaptionNoGroup' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_DIALOG_NO_GROUP',
        'cartCaption' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_CART',
        'cartCaptionNoGroup' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_CART_NO_GROUP',
        'cartLine' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_CART_LINE',
        'noName' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_NO_NAME',
        'noPrice' => 'COM_EVENTGALLERY_IMAGETYPE_PREVIEW_NO_PRICE',
    ];

    /**
     * What "How buyers see it" starts from: the language of its texts, the money of the shop
     * (ScalepriceeditorField::money(), as the quantity price editor writes it) and the texts.
     *
     * @param string $language the default language of the site, e.g. en-GB
     *
     * @return array{language: string, money: array<string, string>, texts: array<string, string>}
     */
    public static function preview(string $language): array
    {
        $translator = Container::translator();

        return [
            'language' => $language,
            'money' => ScalepriceeditorField::money(),
            'texts' => array_map(static fn (string $key): string => $translator->t($key), self::PREVIEW_TEXT_KEYS),
        ];
    }

    /**
     * Whether the quantity prices of the form hold at least one row: the JSON list the editor
     * posts, as stored or posted.
     *
     * @param mixed $value the value of the field scaleprice
     */
    public static function hasQuantityPrices($value): bool
    {
        $rows = json_decode(\is_string($value) ? $value : '', true);

        return \is_array($rows) && \count($rows) > 0;
    }
}
