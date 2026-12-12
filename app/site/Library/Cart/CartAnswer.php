<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Cart;

defined('ABSPATH') || exit;

/**
 * What an action of the cart answers (CartApi), as a value the shell turns into its answer:
 * the data of a JSON answer, an error with its status, or a fragment - a snippet whose view
 * context CartApi prepared and which the shell prints.
 */
final class CartAnswer
{
    /**
     * @param int                  $status   the HTTP status: 200, or the status of the error
     * @param array<string, mixed> $data     what a JSON answer carries
     * @param string|null          $message  a sentence for the visitor, plain text: the error,
     *                                       or what an action which leads back to a page says
     * @param string|null          $fragment the snippet the shell prints, with the view context
     *                                       it handed in
     */
    private function __construct(
        private readonly int $status,
        private readonly array $data = [],
        private readonly ?string $message = null,
        private readonly ?string $fragment = null
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function data(array $data, ?string $message = null): self
    {
        return new self(200, $data, $message);
    }

    /** @param array<string, mixed> $data what the answer carries besides the message */
    public static function error(int $status, string $message, array $data = []): self
    {
        return new self($status, $data, $message);
    }

    public static function fragment(string $snippet): self
    {
        return new self(200, [], null, $snippet);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function isError(): bool
    {
        return $this->status >= 400;
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return $this->data;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    /** @return string|null the snippet to print; null for an answer of data */
    public function snippet(): ?string
    {
        return $this->fragment;
    }
}
