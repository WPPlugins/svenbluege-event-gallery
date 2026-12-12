<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The answer "send the visitor on": to an internal address of the application - the password
 * page of an event, the page without the password in its address -, which the URL builder of
 * the platform turns into a URL when the shell asks for it, or to a URL the platform handed
 * out itself (the login page of the identity port).
 */
final class Redirect extends PageResult
{
    private function __construct(private readonly string $address, private readonly bool $internal)
    {
    }

    /**
     * @param string $address an internal address (index.php?option=com_eventgallery&view=...)
     */
    public static function to(string $address): self
    {
        return new self($address, true);
    }

    /**
     * @param string $url a plain URL, as a port handed it out (IdentityInterface::loginUrl())
     */
    public static function toUrl(string $url): self
    {
        return new self($url, false);
    }

    public function status(): int
    {
        return 303;
    }

    /** @return string the address as the assembler said it: the internal address, or the URL */
    public function address(): string
    {
        return $this->address;
    }

    /** @return bool whether address() is an internal address of the application */
    public function isInternal(): bool
    {
        return $this->internal;
    }

    /**
     * @return string the plain URL the visitor is sent to (not escaped for an attribute), as
     *                Port\ApplicationInterface::redirect() takes it
     */
    public function url(): string
    {
        return $this->internal ? Container::urlBuilder()->url($this->address, false) : $this->address;
    }
}
