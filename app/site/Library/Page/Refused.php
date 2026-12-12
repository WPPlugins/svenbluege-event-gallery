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
 * The answer "the visitor may not see this page": the status 403 and a page which is printed
 * in place of the one he asked for - the layout `noaccess` with its ways out -, which says
 * nothing about what it hides. It is a Render, so a shell which prints pages prints it like
 * any other and says the status; a shell which answers with a fragment or a file and has no
 * page to print (the raw document of Joomla) answers with the sentence.
 */
final class Refused extends Render
{
    /**
     * @param string               $message    the sentence for an answer without a page, plain text
     * @param string               $layout     the layout which is printed instead
     * @param array<string, mixed> $properties what that layout reads
     * @param Head|null            $head       what the page tells the document
     */
    public function __construct(private readonly string $message, string $layout, array $properties = [], ?Head $head = null)
    {
        parent::__construct($layout, $properties, $head);
    }

    public function status(): int
    {
        return 403;
    }

    public function message(): string
    {
        return $this->message;
    }
}
