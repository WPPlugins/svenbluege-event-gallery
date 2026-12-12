<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorStateInterface;

defined('ABSPATH') || exit;

/**
 * The state of a visitor who unlocked nothing: what stands in for the state of the request
 * while a list of events is assembled and printed (Pages::asEverybody()).
 *
 * A list of events is the same for everybody (decision D17 of the maintainer): an event with
 * a password shows its locked cover also to who entered the password, so a page cache may
 * keep the list and hand it to the next visitor. The lock of an event asks the visitor state
 * whether the visitor unlocked it (Helper\FolderProtection); for a list the answer is no.
 *
 * It only answers. A list unlocks nothing, counts no attempt, shows no cart and keeps nothing:
 * whoever asks this state to remember something is not a list, and is told so.
 */
final class NobodyUnlocked implements VisitorStateInterface
{
    public function hasUnlocked(string $event, string $password): bool
    {
        return false;
    }

    public function unlock(string $event, string $password): void
    {
        throw new \LogicException('A list of events unlocks no event.');
    }

    public function unlockedEvents(): array
    {
        return [];
    }

    public function matchedEvents(): array
    {
        return [];
    }

    public function keepMatchedEvents(array $events): void
    {
        throw new \LogicException('A list of events keeps no events of a password.');
    }

    public function cartOwner(): string
    {
        throw new \LogicException('A list of events shows no cart.');
    }

    /** Nobody has a cart: the state of a list is the one of a visitor who never had one made. */
    public function knownCartOwner(): ?string
    {
        return null;
    }

    public function originKey(string $context): ?string
    {
        return null;
    }

    public function networkKey(string $context): ?string
    {
        return null;
    }

    public function forget(): void
    {
        throw new \LogicException('A list of events signs nobody out.');
    }
}
