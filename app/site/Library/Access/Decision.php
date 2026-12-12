<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Access;

defined('ABSPATH') || exit;

/**
 * The answer of the access policy to a yes-or-no question: allowed, or refused
 * for one reason.
 */
class Decision
{
    public function __construct(
        public readonly bool $allowed,
        public readonly ?Reason $reason = null
    ) {
    }

    public static function allow(): self
    {
        return new self(true);
    }

    public static function refuse(Reason $reason): self
    {
        return new self(false, $reason);
    }

    /**
     * Whether the refusal is for the given reason.
     */
    public function because(Reason $reason): bool
    {
        return !$this->allowed && $this->reason === $reason;
    }
}
