<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Watermark\WatermarkPreview;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;
use Svenbluege\Eventgallery\WordPress\Platform\Input;

defined('ABSPATH') || exit;

/**
 * The preview of a watermark on the landscape or the portrait sample, as a JPEG
 * (Watermark\WatermarkPreview of the backend Library): of a saved watermark, the picture of a row
 * of the list and of the form before a change (`view=watermarkpreview&id=N&mode=landscape`, a GET
 * of the admin page for who may manage); of the fields the form posts before a save (the task
 * `watermark.preview`, Admin\FormTasks).
 *
 * The picture is not echoed: it is written into a file of the temporary folder through the disk
 * port, sent with the request port (Port\ApplicationInterface::sendFile(), finding 9 of the plan of
 * slice 5: the scanner of the plugin directory reads an echo of bytes as output which was not
 * escaped) and deleted. No answer of it may be kept. architecture/wordpress-backend.md, "The
 * preview".
 */
final class Preview
{
    /** The saved watermark of the address, and the end of the request. */
    public static function sendSaved(): never
    {
        $id = Screens::idOfTheRequest();
        $watermark = $id > 0 ? WatermarkFactory::getInstance()->getWatermarkById($id) : null;

        self::send($watermark instanceof Watermark ? $watermark : null, self::orientation());
    }

    /**
     * The sample with the watermark as a JPEG, and the end of the request.
     *
     * @param Watermark|null $watermark null: the sample alone, as Joomla sends it for an id nobody has
     */
    public static function send(?Watermark $watermark, string $orientation): never
    {
        $jpeg = WatermarkPreview::render($watermark, $orientation);
        $file = rtrim(Container::paths()->temporary(), '/\\') . '/eventgallery-preview-' . wp_generate_password(16, false) . '.jpg';
        $disk = Container::disk();
        if (!$disk->write($file, $jpeg)) {
            wp_die(esc_html__('The preview could not be written into the temporary folder.', 'svenbluege-event-gallery'), '', ['response' => 500]);
        }

        while (ob_get_level() > 0 && @ob_end_clean()) {
            continue;
        }
        nocache_headers();
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . (int) filesize($file));
        header('X-Content-Type-Options: nosniff');
        try {
            Container::application()->sendFile($file);
        } finally {
            $disk->delete($file);
        }
        exit;
    }

    /** The sample the address names: the portrait one for `mode=portrait`, else the landscape one. */
    public static function orientation(): string
    {
        return Input::text(INPUT_GET, 'mode') === 'portrait' ? 'portrait' : 'landscape';
    }
}
