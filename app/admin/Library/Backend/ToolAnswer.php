<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

defined('ABSPATH') || exit;

/**
 * What an action of a tool of the backend answers (SyncApi, ThumbnailApi, CacheApi, UploadApi,
 * Design\DesignApi), as a value the shell turns into its answer: the data of a JSON answer, or an
 * error with its status, its sentence and the fields a script reads beside the sentence (the
 * question of the upload: `exists`, `filename`), or a refusal which carries data and no sentence
 * (a theme with a problem, whose reply names the problems itself). The shape of
 * Cart\CartAnswer, without the fragment: no tool answers with markup.
 *
 * The shell encodes the answer: the Joomla tasks print the data as they printed it before the
 * action classes (the same keys in the same order), an error as `{"error": <sentence>}` plus the
 * fields, with the status; the REST routes of WordPress the same as a WP_REST_Response.
 */
final class ToolAnswer
{
    /**
     * @param int                  $status  the HTTP status: 200, or the status of the error
     * @param array<mixed>         $data    what a JSON answer carries: an object, or a list (the
     *                                      answer per file of a batch)
     * @param string|null          $message the sentence of an error, plain text
     */
    private function __construct(
        private readonly int $status,
        private readonly array $data = [],
        private readonly ?string $message = null
    ) {
    }

    /** @param array<mixed> $data */
    public static function data(array $data): self
    {
        return new self(200, $data);
    }

    /** @param array<string, mixed> $data what the answer carries besides the sentence */
    public static function error(int $status, string $message, array $data = []): self
    {
        return new self($status, $data, $message);
    }

    /**
     * A refused request which answers with its data alone: the status of the refusal, and no
     * sentence and no key `error` (the save of a theme with a problem: 400 with the problems).
     *
     * @param array<mixed> $data
     */
    public static function refused(int $status, array $data): self
    {
        return new self($status, $data);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function isError(): bool
    {
        return $this->status >= 400;
    }

    /** @return array<mixed> */
    public function payload(): array
    {
        return $this->data;
    }

    public function message(): ?string
    {
        return $this->message;
    }

    /**
     * The body of the answer as both shells send it: the data, or `{"error": <sentence>}` with
     * the fields of the error behind it; the data alone for a refusal without a sentence.
     *
     * @return array<mixed>
     */
    public function body(): array
    {
        return $this->isError() && $this->message !== null ? ['error' => $this->message] + $this->data : $this->data;
    }
}
