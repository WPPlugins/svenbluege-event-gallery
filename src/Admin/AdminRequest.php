<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * What a request of the admin page of Event Gallery (`admin.php?page=eventgallery`) asks for, in
 * the words of the backend of the component: the `view` it shows, the `task` it runs - from the
 * body of a POST, else from the address, as Joomla reads both - and its method.
 *
 * **The screen** of a request is its view, else the controller of its task: the list form posts
 * to `view=watermarks` whatever task it carries, the edit form to `view=watermark`, and a task
 * called by its address alone (`task=watermarks.default`, the preview `task=watermark.preview`)
 * names its screen by its controller. The nonce of a screen is the nonce of that word
 * (Platform\WordPressCsrf), so the token of one screen opens no task of another.
 *
 * Every word is read from the request PHP received (filter_input()) and kept only when it is a
 * word of the backend: small letters and digits, a letter first, for a view (`s3accounts`),
 * `controller.task` for a task. Anything else is
 * no view and no task. architecture/wordpress-backend.md, "The dispatcher".
 */
final class AdminRequest
{
    /** The request a test stands in for; null: the request PHP received. */
    private static ?self $instead = null;

    /**
     * @param string $view   the view of the request, '' for none
     * @param string $task   the task, `controller.task`, '' for none
     * @param string $method the method in capitals
     */
    public function __construct(
        public readonly string $view = '',
        public readonly string $task = '',
        public readonly string $method = 'GET'
    ) {
    }

    /** The request of the admin page, read once per call from what PHP received. */
    public static function current(): self
    {
        if (self::$instead !== null) {
            return self::$instead;
        }

        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        $task = self::word(INPUT_POST, 'task');
        if ($task === '') {
            $task = self::word(INPUT_GET, 'task');
        }

        return new self(
            self::isView(self::word(INPUT_GET, 'view')) ? self::word(INPUT_GET, 'view') : '',
            self::isTask($task) ? $task : '',
            $method === 'POST' ? 'POST' : 'GET'
        );
    }

    /**
     * Stands in for the request PHP received, until it is called with null: for a test which
     * asks the adapters about a page of the dashboard without a request of its own.
     */
    public static function useInstead(?self $request): void
    {
        self::$instead = $request;
    }

    /**
     * Whether the request is one of the admin page of Event Gallery (`admin.php?page=eventgallery`),
     * as WordPress names the page of a plugin it serves (`$plugin_page`): a page of the dashboard
     * which is no page of the plugin - a page builder which renders a shortcode - is none.
     */
    public static function onTheAdminPage(): bool
    {
        return is_admin() && ($GLOBALS['plugin_page'] ?? null) === Plugin::MENU_SLUG;
    }

    /** The view the request shows, else the controller of its task; '' for neither. */
    public function screen(): string
    {
        return $this->view !== '' ? $this->view : $this->controller();
    }

    /** The controller of the task: `watermarks` of `watermarks.publish`; '' without a task. */
    public function controller(): string
    {
        return $this->task === '' ? '' : (string) strstr($this->task, '.', true);
    }

    /** What the task does: `publish` of `watermarks.publish`; '' without a task. */
    public function action(): string
    {
        return $this->task === '' ? '' : substr((string) strstr($this->task, '.'), 1);
    }

    public static function isView(string $view): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9]{0,39}$/', $view);
    }

    public static function isTask(string $task): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9]{0,39}\.[a-z0-9]{1,40}$/', $task);
    }

    /** A value of the request as a word of letters, digits and dots; '' for anything else. */
    private static function word(int $type, string $name): string
    {
        $value = Input::text($type, $name);

        return \is_string($value) && preg_match('/^[A-Za-z0-9.]{1,81}$/', $value) ? strtolower($value) : '';
    }
}
