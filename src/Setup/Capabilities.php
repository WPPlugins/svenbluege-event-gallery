<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Setup;

defined('ABSPATH') || exit;

/**
 * The capabilities of Event Gallery on WordPress: one per action of the backend, as Joomla names
 * the actions of the component (N6 of the WordPress edition; architecture/wordpress-plugin.md,
 * "Identity and groups").
 *
 * The identity port asks the map (Platform\WordPressVisitor::may()); nothing else of the plugin
 * names a capability but the menu, which WordPress checks by its name. The version step of the
 * plugin gives every capability to the role administrator (grant()) and never takes one from a
 * role; the uninstall takes them out of every role (revoke()). uninstall.php loads this file
 * without the autoloader of the plugin, so it uses WordPress and nothing else.
 */
final class Capabilities
{
    /** Opens the admin page of Event Gallery and its screens. */
    public const MANAGE = 'eventgallery_manage';

    public const CREATE = 'eventgallery_create';

    public const EDIT = 'eventgallery_edit';

    /** Publishes, unpublishes, makes the default and changes the order. */
    public const EDIT_STATE = 'eventgallery_edit_state';

    public const DELETE = 'eventgallery_delete';

    public const OPTIONS = 'eventgallery_options';

    public const ADMIN = 'eventgallery_admin';

    /**
     * The capability of each action, by the name Joomla gives the action. core.edit.own has none:
     * no code of the component asks it.
     */
    public const OF_THE_ACTIONS = [
        'core.manage' => self::MANAGE,
        'core.create' => self::CREATE,
        'core.edit' => self::EDIT,
        'core.edit.state' => self::EDIT_STATE,
        'core.delete' => self::DELETE,
        'core.options' => self::OPTIONS,
        'core.admin' => self::ADMIN,
    ];

    /** The role the version step gives the capabilities. */
    public const ROLE = 'administrator';

    /** The capability of an action; null for an action without one. */
    public static function of(string $action): ?string
    {
        return self::OF_THE_ACTIONS[$action] ?? null;
    }

    /**
     * Gives the role administrator every capability it lacks. A capability which a site took from
     * the role is given again; a role of the site keeps what it was given, and no other role gets
     * one. A site without the role administrator gets nothing.
     */
    public static function grant(): void
    {
        $role = get_role(self::ROLE);
        if (!$role instanceof \WP_Role) {
            return;
        }

        $granted = false;
        foreach (self::OF_THE_ACTIONS as $capability) {
            if (empty($role->capabilities[$capability])) {
                $role->add_cap($capability);
                $granted = true;
            }
        }

        // a user WordPress knew before had his capabilities read from the roles of then
        $user = $GLOBALS['current_user'] ?? null;
        if ($granted && $user instanceof \WP_User && $user->exists()) {
            $user->get_role_caps();
        }
    }

    /** Takes every capability of Event Gallery out of every role of the site. */
    public static function revoke(): void
    {
        foreach (wp_roles()->role_objects as $role) {
            foreach (self::OF_THE_ACTIONS as $capability) {
                if (\array_key_exists($capability, (array) $role->capabilities)) {
                    $role->remove_cap($capability);
                }
            }
        }
    }
}
