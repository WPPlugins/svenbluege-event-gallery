<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Checkout\SubmitAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\PaymentMethodFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Helper\Route;
use Svenbluege\Component\Eventgallery\Site\Library\Methods\PaymentMethod;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The address a payment provider sends the buyer back to, or calls - what the task
 * `processPayment` of the checkout is on Joomla: a query word on the home address, answered on
 * `init` as the download address is (architecture/wordpress-orders.md, "The payment return
 * address").
 *
 *   /?eventgallery_payment=1&paymentmethodid=<id>&orderid=<id>&...   the parameters of Joomla
 *
 * The payment method of `paymentmethodid` answers the request
 * (PaymentMethod::onIncomingExternalRequest()); it reads the query through the application port,
 * which answers from here (WordPressApplication::inputString()), and decides with its provider.
 * No token protects the address: the provider calls it, and the method checks with the provider
 * what the address says. This class applies the answer, nothing else:
 *
 * - the confirmation with a note: the confirmation step of the checkout page with the word of the
 *   note (`eventgallery_note=paid`), whose sentence the page prints from a closed list;
 * - the provider: its URL, on another host, which WordPress allows for this one redirect;
 * - nothing, an unknown method, a stand-in: the checkout page, the home page on a site without one.
 *
 * Every answer is a redirect (303) for this visitor alone: no cache keeps it, no search engine
 * lists the address, and the address - which carries what the provider handed over - is never
 * sent on as a referrer. An error is said in the log of Event Gallery and answered with 500,
 * without its words.
 */
final class PaymentReturnAddress
{
    /** The query word of the address. */
    public const VARIABLE = 'eventgallery_payment';

    /** The names of the internal address which say the address itself, not a parameter of the method. */
    private const OWN = ['option', 'view', 'task'];

    /** @var array<string, string>|null the query of the return which is answered now; null outside of it */
    private static ?array $query = null;

    /** Called when the plugin starts: the address is answered early on `init`, before a page is looked for. */
    public static function register(): void
    {
        add_action('init', [self::class, 'answerWhenAsked'], 0);
    }

    /** Whether the request is a return of a payment: the query word, whatever its value. */
    public static function isAsked(): bool
    {
        return filter_has_var(INPUT_GET, self::VARIABLE);
    }

    /**
     * On `init`: answers a return of a payment and ends the request; any other request goes on,
     * and so does a request of the dashboard, where the address means nothing.
     */
    public static function answerWhenAsked(): void
    {
        if (self::isAsked() && !is_admin()) {
            self::answer(self::queryOfTheRequest());
            exit;
        }
    }

    /**
     * A text of the query of the return which is answered now, for the application port; null
     * outside of a return, and for a name the query does not carry.
     */
    public static function input(string $name): ?string
    {
        return self::$query[$name] ?? null;
    }

    /**
     * The address of a return.
     *
     * @param array<string, string> $query the parameters of Joomla (paymentmethodid, orderid, ...);
     *                                     option, view and task are not taken
     *
     * @return string a full URL, plain (`&` not escaped); '' without paymentmethodid
     */
    public static function url(array $query): string
    {
        if ((string) ($query['paymentmethodid'] ?? '') === '') {
            return '';
        }
        $arguments = [self::VARIABLE => '1', 'paymentmethodid' => ''];
        foreach ($query as $name => $value) {
            if (!\in_array($name, self::OWN, true)) {
                // add_query_arg() takes a value as it is
                $arguments[$name] = rawurlencode((string) $value);
            }
        }

        return add_query_arg($arguments, home_url('/'));
    }

    /**
     * The URL of an internal address of a return - what shared code writes for every platform
     * (PaymentMethod::returnAddress()).
     *
     * @return string|null null for an address which is none of a return; '' for one without paymentmethodid
     */
    public static function ofInternal(string $internal): ?string
    {
        $query = substr($internal, strcspn($internal, '?&') + 1);
        $read = [];
        foreach (explode('&', str_replace('&amp;', '&', $query)) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if ($name !== '') {
                $read[$name] = rawurldecode($value);
            }
        }
        if (($read['option'] ?? '') !== 'com_eventgallery' || ($read['view'] ?? '') !== 'checkout' || ($read['task'] ?? '') !== 'processPayment') {
            return null;
        }

        return self::url($read);
    }

    /**
     * Hands the return to its payment method and applies the answer. Returns when a filter of the
     * site stopped the redirect - under a test, which reads where the buyer was sent.
     *
     * @param array<mixed> $query the query of the request as PHP received it; each value is taken
     *                           as one line of plain text in UTF-8, without markup, as Joomla's
     *                           getString() reads it - a value with a control character, bytes
     *                           which are no UTF-8 and a list are not taken
     */
    public static function answer(array $query): void
    {
        self::forThisVisitorOnly();

        self::$query = [];
        foreach ($query as $name => $value) {
            if (\is_string($name) && \is_string($value) && preg_match('/^[^\x00-\x1f\x7f]*$/u', $value) === 1) {
                self::$query[$name] = wp_strip_all_tags($value);
            }
        }
        $query = self::$query;
        try {
            $method = PaymentMethodFactory::getInstance()->getMethodById($query['paymentmethodid'] ?? '', false);
            $answer = $method instanceof PaymentMethod ? $method->onIncomingExternalRequest() : null;
        } catch (\Throwable $problem) {
            self::failed($problem);
        } finally {
            self::$query = null;
        }

        self::redirect($answer instanceof SubmitAnswer ? $answer : null);
    }

    /**
     * The query of the request, read where PHP keeps what came in.
     *
     * @return array<mixed>
     */
    private static function queryOfTheRequest(): array
    {
        return Input::all(INPUT_GET);
    }

    /** The headers every answer of the address carries, before anything else is decided. */
    private static function forThisVisitorOnly(): void
    {
        Container::application()->doNotCache();
        if (!headers_sent()) {
            header('X-Robots-Tag: noindex, nofollow');
            header('Referrer-Policy: no-referrer');
            header('X-Content-Type-Options: nosniff');
        }
    }

    /**
     * Sends the buyer where the answer says. An internal address carries the word of the note;
     * the URL of a provider may lead to another host, which WordPress allows for this redirect.
     */
    private static function redirect(?SubmitAnswer $answer): void
    {
        $application = Container::application();
        if ($answer === null || $answer->redirect()->isInternal()) {
            $url = $answer === null ? Container::urlBuilder()->url(Route::createCheckoutRoute(), false) : $answer->redirect()->url();
            if ($url === '') {
                // a site without a checkout page
                $application->redirect(home_url('/'));

                return;
            }
            $note = $answer?->note();
            $application->redirect($note !== null ? add_query_arg(Address::VAR_NOTE, rawurlencode($note), $url) : $url);

            return;
        }

        $url = $answer->redirect()->address();
        $host = wp_parse_url($url, PHP_URL_HOST);
        $allow = static fn ($hosts): array => array_merge((array) $hosts, [$host]);
        if (\is_string($host) && $host !== '') {
            add_filter('allowed_redirect_hosts', $allow);
        }
        $application->redirect($url);
        remove_filter('allowed_redirect_hosts', $allow);
    }

    /**
     * What went wrong while the method answered: said in the log of Event Gallery and answered
     * with 500, without the words of the error, which may name what the provider said.
     */
    private static function failed(\Throwable $problem): never
    {
        try {
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, 'A return of a payment could not be answered: ' . $problem->getMessage());
        } catch (\Throwable $unwritten) {
            // the answer says it as well
        }
        while (ob_get_level() > 0 && @ob_end_clean()) {
            continue;
        }
        $message = Container::translator()->t('COM_EVENTGALLERY_CHECKOUT_PAYMENT_FAILED');
        wp_die(esc_html($message), esc_html($message), ['response' => 500]);
        exit;
    }
}
