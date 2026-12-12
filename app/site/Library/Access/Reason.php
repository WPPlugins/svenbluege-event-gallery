<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Access;

defined('ABSPATH') || exit;

/**
 * Why the access policy (ImageAccess) refused something. A caller answers
 * with the status code and the message which fit the reason; the policy
 * itself knows nothing about HTTP or language keys.
 */
enum Reason: string
{
    /** the file or its event is not published, or the event is outside its publishing window */
    case NOT_PUBLISHED = 'not_published';

    /** the event is limited to user groups the visitor is not in */
    case NOT_VISIBLE = 'not_visible';

    /** the event has a password the visitor has not entered in this session */
    case LOCKED = 'locked';

    /** the sharing button, the event's sharing or the channel is switched off */
    case SHARING_OFF = 'sharing_off';

    /** "Use Original Files" allows the original only, and the visitor is not in one of its user groups */
    case DOWNLOAD_OFF = 'download_off';

    /** the cart is switched off for this page */
    case CART_OFF = 'cart_off';

    /** the event is not in the shop */
    case NOT_CARTABLE = 'not_cartable';

    /** the order is not paid */
    case NOT_PAID = 'not_paid';

    /** the order status is the installed refused or canceled row: the order is ended, also when it is paid */
    case CANCELED = 'canceled';

    /** the line item is a print or has no format: the lab makes it, the buyer gets no file of it */
    case NOT_DIGITAL = 'not_digital';

    /** the token of the request does not match the token of the order, or there is no order */
    case BAD_TOKEN = 'bad_token';

    /** the storage or the kind of file does not support what was asked, for example a video by mail */
    case UNSUPPORTED = 'unsupported';
}
