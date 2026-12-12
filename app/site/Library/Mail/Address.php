<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Mail;

defined('ABSPATH') || exit;

/**
 * An address of a mail with the name which goes with it; an empty name is none.
 */
final class Address
{
    public function __construct(
        public readonly string $email,
        public readonly string $name = ''
    ) {
    }

    /**
     * The address in the shapes the mail manager was always given: `[email, name]` or the
     * address alone.
     *
     * @param array|string $address
     */
    public static function of(array|string $address): self
    {
        if (\is_array($address)) {
            return \count($address) == 2
                ? new self((string)$address[0], (string)$address[1])
                : new self((string)reset($address));
        }

        return new self($address);
    }
}
