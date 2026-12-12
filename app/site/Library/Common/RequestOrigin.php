<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

defined('ABSPATH') || exit;

/**
 * Whether a request was made by a page of this site, read from what the browser says about
 * it - the one table both platforms answer by (Port\CsrfInterface::fromThisSite(); the
 * adapters hand in the two headers and the addresses of the site).
 *
 * | The request says                                 | Answer                                |
 * |--------------------------------------------------|---------------------------------------|
 * | `Sec-Fetch-Site: same-origin`, or `none`         | taken - whatever `Origin` says        |
 * | `Sec-Fetch-Site: cross-site`, or `same-site`     | refused                               |
 * | no `Sec-Fetch-Site`; `Origin` names this host    | taken                                 |
 * | no `Sec-Fetch-Site`; `Origin` names another host | refused                               |
 * | no `Sec-Fetch-Site`; `Origin: null`, or none     | taken                                 |
 *
 * `Sec-Fetch-Site` is set by the browser alone - no page and no script can write it -, on
 * every request to an address over HTTPS (Chrome and Edge since 2019, Firefox since 2021,
 * Safari since 2023). `Origin` is sent with every request which changes something and goes to
 * another site, by every browser in use. A request which says neither comes from no browser
 * of today: a program, which is nobody's browser and carries nobody's cookies. `Origin: null`
 * is what a browser sends for a page which forbids its referrer (`Referrer-Policy:
 * no-referrer`) - on its own forms too; a browser which sends `Sec-Fetch-Site` has answered
 * before `Origin` is read.
 *
 * "This host" is one of the addresses the platform hands in: the host the request was sent
 * to and the home of the site - never something the request says about itself beside that
 * (`X-Forwarded-Host`). The scheme is not compared: a proxy which ends HTTPS shows the site a
 * request over HTTP.
 */
final class RequestOrigin
{
    /**
     * @param string $fetchSite the header `Sec-Fetch-Site` of the request, '' for none
     * @param string $origin    the header `Origin` of the request, '' for none
     * @param string ...$site   the addresses of this site (`https://example.org/shop/`,
     *                          `http://example.org:8080`); what is no address counts for nothing
     */
    public static function isThisSite(string $fetchSite, string $origin, string ...$site): bool
    {
        $fetchSite = strtolower(trim($fetchSite));
        if ($fetchSite !== '') {
            return \in_array($fetchSite, ['same-origin', 'none'], true);
        }

        $origin = strtolower(trim($origin));
        if ($origin === '' || $origin === 'null') {
            return true;
        }

        $from = self::host($origin);

        return $from !== '' && \in_array($from, array_map([self::class, 'host'], $site), true);
    }

    /**
     * The host of an address in small letters, with its port unless the port is the usual one
     * of HTTP or of HTTPS; '' for what is no address of a host - a word, an address which
     * carries a user name.
     */
    public static function host(string $address): string
    {
        if (preg_match('~^[a-z][a-z0-9+.-]*://(\[[0-9a-f:.]+\]|[^/?#:@\[\]\s]+)(?::([0-9]{1,5}))?(?:[/?#]|$)~iD', trim($address), $parts) !== 1) {
            return '';
        }
        $port = (int) ($parts[2] ?? 0);

        return strtolower($parts[1]) . (\in_array($port, [0, 80, 443], true) ? '' : ':' . $port);
    }
}
