<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Download;

defined('ABSPATH') || exit;

/**
 * What a request of the download routes gets (DownloadApi): a file, a redirect or a refusal.
 * The shell of a platform applies it - on Joomla the download controller, which throws the
 * refusal as the error page of the site and redirects with the application.
 *
 * A file is not fetched yet when the answer is made: send() fetches it from its storage, sends
 * it with the headers of a download (FileResponse) or of a thumbnail (Common\ThumbnailResponse),
 * removes the temporary files and writes the download log once every byte went out. A fetch
 * which fails throws from send(), before anything was sent.
 */
final class DownloadAnswer
{
    /** the status of a request the route cannot answer: no order the token opens, a line item the order does not have, an order which is not paid, a print */
    public const INVALID = 400;

    /**
     * @param int           $status      200 for a file, 303 for a redirect, 400, 403 or 404 for a refusal
     * @param string        $message     the sentence of a refusal, '' for every other answer
     * @param string        $redirectUrl where a redirect sends the visitor, '' for every other answer
     * @param \Closure|null $delivery    what sends the file
     */
    private function __construct(
        public readonly int $status,
        public readonly string $message,
        public readonly string $redirectUrl,
        private readonly ?\Closure $delivery
    ) {
    }

    /**
     * @param \Closure $delivery fn(): void, which fetches, sends and logs the file
     */
    public static function file(\Closure $delivery): self
    {
        return new self(200, '', '', $delivery);
    }

    public static function redirect(string $url): self
    {
        return new self(303, '', $url, null);
    }

    public static function refused(int $status, string $message): self
    {
        return new self($status, $message, '', null);
    }

    public function isFile(): bool
    {
        return $this->delivery !== null;
    }

    public function isRedirect(): bool
    {
        return $this->delivery === null && $this->redirectUrl !== '';
    }

    public function isRefused(): bool
    {
        return $this->delivery === null && $this->redirectUrl === '';
    }

    /**
     * Sends the file of the answer; nothing for any other answer.
     *
     * @throws \Exception when the file could not be fetched
     */
    public function send(): void
    {
        if ($this->delivery !== null) {
            ($this->delivery)();
        }
    }
}
