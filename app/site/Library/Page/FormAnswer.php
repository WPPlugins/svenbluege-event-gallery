<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

defined('ABSPATH') || exit;

/**
 * The answer to a form a visitor sent. Like the answer of a page it is a value - nothing is sent
 * and nobody is told before the shell of the platform applies it: on Joomla the controller puts the
 * sentences into the message queue and redirects.
 *
 * It is no PageResult: a form which was sent never prints a page itself. Four things can happen:
 *
 * | Answer     | Meaning                                                              | Redirect | Sentences       |
 * |------------|----------------------------------------------------------------------|----------|-----------------|
 * | accepted   | the form was taken; the visitor goes on (a reload sends nothing again) | yes      | none, or one `info` |
 * | refused    | the form was not taken; the visitor goes back                        | yes      | one `error`     |
 * | invalid    | the form fields are wrong; the shell shows the form again            | no       | `warning`s      |
 * | ended      | the request ends: there is no such image, the sharing is off         | no       | one, with a status |
 */
final class FormAnswer
{
    /** The kind of a sentence which says that the form was refused. */
    public const ERROR = 'error';

    /** The kind of a sentence which says what to correct in a form shown again. */
    public const WARNING = 'warning';

    /** The kind of a sentence which tells the visitor that the form was taken. */
    public const INFO = 'info';

    /**
     * @param string[] $messages
     */
    private function __construct(
        private readonly ?Redirect $redirect,
        private readonly array $messages,
        private readonly ?string $kind,
        private readonly bool $accepted,
        private readonly ?int $status = null
    ) {
    }

    /**
     * The form was taken: the visitor goes on, and is told nothing unless a sentence is given.
     */
    public static function accepted(Redirect $redirect, ?string $message = null): self
    {
        return new self($redirect, $message === null ? [] : [$message], $message === null ? null : self::INFO, true);
    }

    /** The form was refused: the visitor goes back, and is told why. */
    public static function refused(Redirect $redirect, string $message): self
    {
        return new self($redirect, [$message], self::ERROR, false);
    }

    /**
     * The fields of the form are not right: the form comes back as it stands, with a sentence
     * for what is wrong.
     *
     * @param string[] $messages
     */
    public static function invalid(array $messages): self
    {
        return new self(null, array_values($messages), self::WARNING, false);
    }

    /**
     * The request ends here with a status and a sentence: no image of that name (404), a sharing
     * which is not on (403). The platform shows its own page for it.
     */
    public static function ended(int $status, string $message): self
    {
        return new self(null, [$message], self::ERROR, false, $status);
    }

    /** Whether the form was taken. */
    public function isAccepted(): bool
    {
        return $this->accepted;
    }

    /** Whether the form comes back with sentences for its fields (invalid()). */
    public function isInvalid(): bool
    {
        return $this->redirect === null && $this->status === null;
    }

    /** Whether the request ends here (ended()). */
    public function isEnd(): bool
    {
        return $this->status !== null;
    }

    /** @return int|null the status of an answer which ends the request; null for the others */
    public function status(): ?int
    {
        return $this->status;
    }

    /** Where the visitor goes next; none for an answer which shows the form again or ends the request. */
    public function redirect(): ?Redirect
    {
        return $this->redirect;
    }

    /** @return string|null the sentence for the visitor; null when there is nothing to say (the first one of several) */
    public function message(): ?string
    {
        return $this->messages[0] ?? null;
    }

    /** @return string[] every sentence for the visitor, in the order they are told */
    public function messages(): array
    {
        return $this->messages;
    }

    /** @return string|null the kind of the sentences (`error`, `warning`, `info`); null without a sentence */
    public function messageKind(): ?string
    {
        return $this->kind;
    }
}
