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
 * The answer "there is no such page": an event or an image which does not exist or is not
 * published, a category nobody finds. The platform shows its own page for it - Joomla its
 * error page with the sentence, WordPress the 404 template of the theme.
 */
final class NotFound extends PageResult
{
    /**
     * @param string $message the sentence of the error page, translated, plain text
     */
    public function __construct(private readonly string $message)
    {
    }

    public function status(): int
    {
        return 404;
    }

    public function message(): string
    {
        return $this->message;
    }
}
