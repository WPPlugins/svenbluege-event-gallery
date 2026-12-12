<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorInterface;
use Svenbluege\Eventgallery\WordPress\Setup\Capabilities;

defined('ABSPATH') || exit;

/**
 * A user of WordPress as the visitor the application asks.
 *
 * The groups of a visitor are the roles of the user, by their names (administrator, editor,
 * subscriber ...), and - for a visitor who is signed in - the group of everybody who is signed
 * in (WordPressGroups::REGISTERED, decision D18 of the WordPress plan). That group comes from
 * being signed in, not from a role: a user of a network who has no role on this site is in
 * it, and so is a user whose only role was removed. WordPress has no group of the guests and
 * no role which inherits from another: a guest is in no group, and the authorised groups are
 * the groups themselves.
 */
final class WordPressVisitor implements VisitorInterface
{
    private \WP_User $user;

    public function __construct(\WP_User $user)
    {
        $this->user = $user;
    }

    public function id(): int
    {
        return (int) $this->user->ID;
    }

    public function isGuest(): bool
    {
        return !$this->user->exists();
    }

    public function name(): string
    {
        return $this->user->exists() ? (string) $this->user->display_name : '';
    }

    public function username(): string
    {
        return $this->user->exists() ? (string) $this->user->user_login : '';
    }

    public function groups(): array
    {
        $groups = array_values(array_map('strval', (array) $this->user->roles));

        // signed in is who WordPress knows as a user - never a guest, whatever a role is called
        if ($this->user->exists() && !\in_array(WordPressGroups::REGISTERED, $groups, true)) {
            $groups[] = WordPressGroups::REGISTERED;
        }

        return $groups;
    }

    public function authorisedGroups(): array
    {
        return $this->groups();
    }

    /** Who may open the admin page of Event Gallery: may('core.manage'). */
    public function canManage(): bool
    {
        return $this->may('core.manage');
    }

    /**
     * The capability of the plugin for the action (Setup\Capabilities): an action without one is
     * refused, and so is a guest. A super admin of a network has every capability.
     */
    public function may(string $action): bool
    {
        $capability = Capabilities::of($action);

        return $capability !== null && $this->user->exists() && $this->user->has_cap($capability);
    }

    public function timezone(): \DateTimeZone
    {
        return wp_timezone();
    }
}
