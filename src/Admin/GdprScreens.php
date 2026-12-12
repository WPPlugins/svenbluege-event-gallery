<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr\GdprToolbars;
use Svenbluege\Component\Eventgallery\Administrator\Library\Gdpr\PersonalData;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The page GDPR on WordPress (`view=gdpr`): the shared template gdpr/default with what
 * View\Gdpr\HtmlView hands it on Joomla, and its task `gdpr.export` - what GdprController does on
 * Joomla (concepts/gdpr.md, "On WordPress"). The dispatcher (Admin\Screens) runs the task only for
 * a POST with the nonce of the page by a user who may manage Event Gallery; the export asks for more.
 */
final class GdprScreens
{
    /** The screen of the page. */
    public const SCREEN = 'gdpr';

    /**
     * What the view hands the template: whether the user may export (`core.options` or
     * `core.admin`, as the options), the entry of a refused export shown again, and the toolbar.
     *
     * @param array<string, mixed>|null $posted the entry of a refused export (`email`)
     */
    public static function prepare(BackendView $view, ?array $posted = null): void
    {
        $view->canExport = OptionsScreen::may();
        $view->email = (string) ($posted['email'] ?? '');
        $view->setToolbar(GdprToolbars::gdpr(Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/gdpr-export'));
    }

    /**
     * The task `gdpr.export`. Who may not export gets a 303 to the page with the note
     * `gdprnotpermitted`, before anything of the request is read. An entry which is no address
     * answers the POST with the page, the warning and the entry - no session keeps it, and the
     * address carries no value (M9). An address gets the JSON file
     * `eventgallery-personal-data-<date>.json`, written into the temporary folder, sent through
     * Download\FileResponse (no-store, nosniff) and deleted; the end of the request.
     *
     * @return array{0: string, 1: null}|null the note of the 303; null when the page answers
     */
    public static function export(): ?array
    {
        if (!OptionsScreen::may()) {
            return ['gdprnotpermitted', null];
        }

        $posted = Input::typed(INPUT_POST, 'email');
        $email = \is_string($posted) ? trim($posted) : '';
        if (!PersonalData::isEmail($email)) {
            $view = Screens::prepare(self::SCREEN, ['email' => $email]);
            $view->notices[] = ['warning', Container::translator()->t('COM_EVENTGALLERY_GDPR_EXPORT_INVALID_EMAIL')];
            Screens::show($view);

            return null;
        }

        self::send((new PersonalData())->export($email));
    }

    /** Sends the export as a file and ends the request. */
    private static function send(array $export): never
    {
        $json = (string) wp_json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $path = rtrim(Container::paths()->temporary(), '/\\') . '/eventgallery-personal-data-' . wp_generate_password(16, false) . '.json';
        $disk = Container::disk();
        // other accounts of a shared host may read the temporary folder: the file is for its owner alone before the
        // personal data goes in - the disk port would give it the rights of every file WordPress writes (0644)
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch, WordPress.WP.AlternativeFunctions.file_system_operations_chmod, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- see above
        if (!(wp_mkdir_p(dirname($path)) && touch($path) && chmod($path, 0600) && file_put_contents($path, $json) === strlen($json))) {
            $disk->delete($path);
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, 'GDPR export: the file could not be written into the temporary folder.');
            wp_die(esc_html(Container::translator()->t('JERROR_AN_ERROR_HAS_OCCURRED')), '', ['response' => 500]);
        }

        try {
            FileResponse::getInstance()->send($path, 'eventgallery-personal-data-' . gmdate('Y-m-d') . '.json', 'application/json');
        } finally {
            $disk->delete($path);
        }
        exit;
    }
}
