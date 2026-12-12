<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Mail\Template;

defined('ABSPATH') || exit;

/**
 * What is wrong with a mail template, in words for the person who wrote it: the back end shows
 * the message next to the preview. It names the template and the line, and keeps both.
 */
final class TemplateException extends \RuntimeException
{
    private string $template = '';

    private int $templateLine = 0;

    public static function at(string $template, int $line, string $problem): self
    {
        $exception = new self(($template !== '' ? $template . ', line ' : 'Line ') . $line . ': ' . $problem);
        $exception->template = $template;
        $exception->templateLine = $line;

        return $exception;
    }

    /** The included or extended template the mistake is in, '' for the template itself. */
    public function getTemplate(): string
    {
        return $this->template;
    }

    /** The line of the template the mistake is in. */
    public function getTemplateLine(): int
    {
        return $this->templateLine;
    }
}
