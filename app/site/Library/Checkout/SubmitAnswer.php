<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Checkout;

use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;

defined('ABSPATH') || exit;

/**
 * What the submit of an order answers (OrderSubmit): where the buyer goes next, and the note he
 * is told there - a word, the language key of its sentence, the values the sentence takes, and
 * its kind. Like FormAnswer it is a value: nothing is redirected and nobody is told before the
 * shell of the platform applies it. On Joomla the controller puts the sentence into the message
 * queue and redirects; another platform prints the word's sentence from its language files and
 * writes the values from what it knows, never from the address.
 *
 * A note comes with a refusal, and with a placed order whose confirmation could not be sent.
 * The return of a payment provider answers with it too (Methods\PaymentMethod::toConfirmation()).
 */
final class SubmitAnswer
{
    /** The notes, as words: the consent to the terms is missing. */
    public const TERMS = 'terms';
    /** The shipping or the payment method was dropped by the calculation. */
    public const METHOD = 'method';
    /** The total is not the one the review page showed. */
    public const TOTAL = 'total';
    /** The payment method refused the order (verfiyPaymentMethodServiceLineItem()). */
    public const VERIFICATION = 'verification';
    /** A promotion of the cart ran out. */
    public const EXHAUSTED = 'exhausted';
    /** The order is placed, its confirmation could not be sent. */
    public const MAIL_FAILED = 'mailfailed';

    /** The kinds of a note: a success (a payment method, PaymentMethod::toConfirmation()), a warning, an error. */
    public const MESSAGE = 'message';
    public const WARNING = 'warning';
    public const ERROR = 'error';

    /**
     * @param string[] $arguments the values of the sentence, in its order
     */
    private function __construct(
        private readonly Redirect $redirect,
        private readonly bool $placed,
        private readonly ?string $note = null,
        private readonly ?string $key = null,
        private readonly array $arguments = [],
        private readonly ?string $kind = null
    ) {
    }

    /** No order: the buyer goes on, and is told nothing (the change page, the empty cart). */
    public static function sent(Redirect $redirect): self
    {
        return new self($redirect, false);
    }

    /**
     * No order: the buyer goes back and is told why.
     *
     * @param string[] $arguments
     */
    public static function refused(Redirect $redirect, string $note, string $key, string $kind, array $arguments = []): self
    {
        return new self($redirect, false, $note, $key, $arguments, $kind);
    }

    /** The order is placed: the buyer goes on to pay or to the confirmation page. */
    public static function placed(Redirect $redirect): self
    {
        return new self($redirect, true);
    }

    /** The same answer with a note. */
    public function withNote(string $note, string $key, string $kind, array $arguments = []): self
    {
        return new self($this->redirect, $this->placed, $note, $key, $arguments, $kind);
    }

    /** Where the buyer goes next: an internal address, or the URL of the payment provider. */
    public function redirect(): Redirect
    {
        return $this->redirect;
    }

    /** Whether an order was made. */
    public function isPlaced(): bool
    {
        return $this->placed;
    }

    /** @return string|null the word of the note (self::TERMS, ...); null when nothing is said */
    public function note(): ?string
    {
        return $this->note;
    }

    /** @return string|null the language key of the sentence of the note */
    public function noteKey(): ?string
    {
        return $this->key;
    }

    /** @return string[] the values of the sentence, in its order; empty for a sentence without */
    public function arguments(): array
    {
        return $this->arguments;
    }

    /** @return string|null self::MESSAGE, self::WARNING or self::ERROR; null without a note */
    public function noteKind(): ?string
    {
        return $this->kind;
    }
}
