<?php
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


defined('ABSPATH') || exit;

class GeoObjects
{
    private static $states_published = null;
    private static $states = null;
    /** @var object|null the database the states were read from */
    private static $statesOf = null;

    private static $countryCodes = array(
        '',
        'AD',
        'AE',
        'AF',
        'AG',
        'AI',
        'AL',
        'AM',
        'AO',
        'AQ',
        'AR',
        'AS',
        'AT',
        'AU',
        'AW',
        'AX',
        'AZ',
        'BA',
        'BB',
        'BD',
        'BE',
        'BF',
        'BG',
        'BH',
        'BI',
        'BJ',
        'BL',
        'BM',
        'BN',
        'BO',
        'BQ',
        'BR',
        'BS',
        'BT',
        'BV',
        'BW',
        'BY',
        'BZ',
        'CA',
        'CC',
        'CD',
        'CF',
        'CG',
        'CH',
        'CI',
        'CK',
        'CL',
        'CM',
        'CN',
        'CO',
        'CR',
        'CU',
        'CV',
        'CW',
        'CX',
        'CY',
        'CZ',
        'DE',
        'DJ',
        'DK',
        'DM',
        'DO',
        'DZ',
        'EC',
        'EE',
        'EG',
        'EH',
        'ER',
        'ES',
        'ET',
        'FI',
        'FJ',
        'FK',
        'FM',
        'FO',
        'FR',
        'GA',
        'GB',
        'GD',
        'GE',
        'GF',
        'GG',
        'GH',
        'GI',
        'GL',
        'GM',
        'GN',
        'GP',
        'GQ',
        'GR',
        'GS',
        'GT',
        'GU',
        'GW',
        'GY',
        'HK',
        'HM',
        'HN',
        'HR',
        'HT',
        'HU',
        'ID',
        'IE',
        'IL',
        'IM',
        'IN',
        'IO',
        'IQ',
        'IR',
        'IS',
        'IT',
        'JE',
        'JM',
        'JO',
        'JP',
        'KE',
        'KG',
        'KH',
        'KI',
        'KM',
        'KN',
        'KP',
        'KR',
        'KW',
        'KY',
        'KZ',
        'LA',
        'LB',
        'LC',
        'LI',
        'LK',
        'LR',
        'LS',
        'LT',
        'LU',
        'LV',
        'LY',
        'MA',
        'MC',
        'MD',
        'ME',
        'MF',
        'MG',
        'MH',
        'MK',
        'ML',
        'MM',
        'MN',
        'MO',
        'MP',
        'MQ',
        'MR',
        'MS',
        'MT',
        'MU',
        'MV',
        'MW',
        'MX',
        'MY',
        'MZ',
        'NA',
        'NC',
        'NE',
        'NF',
        'NG',
        'NI',
        'NL',
        'NO',
        'NP',
        'NR',
        'NU',
        'NZ',
        'OM',
        'PA',
        'PE',
        'PF',
        'PG',
        'PH',
        'PK',
        'PL',
        'PM',
        'PN',
        'PR',
        'PS',
        'PT',
        'PW',
        'PY',
        'QA',
        'RE',
        'RO',
        'RS',
        'RU',
        'RW',
        'SA',
        'SB',
        'SC',
        'SD',
        'SE',
        'SG',
        'SH',
        'SI',
        'SJ',
        'SK',
        'SL',
        'SM',
        'SN',
        'SO',
        'SR',
        'SS',
        'ST',
        'SV',
        'SX',
        'SY',
        'SZ',
        'TC',
        'TD',
        'TF',
        'TG',
        'TH',
        'TJ',
        'TK',
        'TL',
        'TM',
        'TN',
        'TO',
        'TR',
        'TT',
        'TV',
        'TW',
        'TZ',
        'UA',
        'UG',
        'UM',
        'US',
        'UY',
        'UZ',
        'VA',
        'VC',
        'VE',
        'VG',
        'VI',
        'VN',
        'VU',
        'WF',
        'WS',
        'YE',
        'YT',
        'ZA',
        'ZM',
        'ZW',
    );

    /**
     * The countries of the address forms as code => name in the language of the page: the empty
     * choice first, then the names in the order of their letters. A letter with an umlaut or an
     * accent counts as the letters LatinLetters writes for it, Joomla's table (Ä as Ae, É as E), so
     * "Österreich" stands among the O and "États-Unis" among the E, the same on every server -
     * neither the intl extension nor the locales of a host are needed. Until 7.0.0 asort()
     * compared the bytes and put every name which starts with such a letter after Z.
     *
     * @return array<string, string>
     */
    public static function getCountries() {
        $countries = [];
        foreach (self::$countryCodes as $countryCode) {
            $countries[$countryCode] = self::getCountryName($countryCode);
        }
        $empty = ['' => $countries['']];
        unset($countries['']);
        $letters = array_map(static fn(string $name): string => LatinLetters::ascii($name), $countries);
        uksort($countries, static fn(string $a, string $b): int => strcasecmp($letters[$a], $letters[$b]));
        return $empty + $countries;
    }

    public static function getCountryName($countrycode) {
        if (in_array($countrycode, self::$countryCodes) ){
            return Container::translator()->t('COM_EVENTGALLERY_COUNTRY_'.$countrycode);
        }

        return $countrycode;
    }

    public static function getStateName($stateCode) {
        $statesObjects = self::getStates();
        foreach($statesObjects as $country=>$states) {
            foreach($states as $state) {
                if ($state->statecode == $stateCode) {
                    return $state->statename;
                }
            }
        }
        return $stateCode;
    }

    public static function getStateID($stateCode) {
        return $stateCode;
    }

    /**
     * The states of the countries, read once per request from #__eventgallery_state - by the name
     * of the table, without booting the component, so the address forms of every platform have
     * them. The rows are kept for the database they came from: a database put into the container
     * afterwards (a test) is read anew.
     *
     * @return array returns an array country=>states Object
     */
    public static function getStates($publishedOnly = false) {
        $db = Container::get(DatabaseInterface::class);
        if (self::$states != null && self::$statesOf === $db) {
            if ($publishedOnly) {
                return self::$states_published;

            } else {
                return self::$states;
            }
        }

        $query = $db->getQuery(true);
        $query->select('*')->from($db->quoteName('#__eventgallery_state'))->order('ordering, statename');
        $db->setQuery($query);
        $result = $db->loadObjectList();

        self::$statesOf = $db;
        self::$states = array();
        self::$states_published = array();

        foreach($result as $stateRow) {
            self::$states[$stateRow->countrycode][] = $stateRow;
            if ($stateRow->published==1) {
                self::$states_published[$stateRow->countrycode][] = $stateRow;
            }
        }

        if ($publishedOnly) {
            return self::$states_published;

        } else {
            return self::$states;
        }
    }
}
