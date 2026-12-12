<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Access\ImageAccess;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Download\DownloadAnswer;
use Svenbluege\Component\Eventgallery\Site\Library\Download\DownloadApi;
use Svenbluege\Component\Eventgallery\Site\Library\Download\FileResponse;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\LocalFile;
use Svenbluege\Component\Eventgallery\Site\Library\Port\LoggerInterface;
use Svenbluege\Eventgallery\WordPress\Platform\Input;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The address which hands out the files of the site - what the download controller of the
 * component is on Joomla (`view=download`): a query word on the home address, answered on `init`
 * as the address of the token is (decision M4 of #2152; architecture/wordpress-orders.md).
 *
 *   /?eventgallery_download=1&folder=<event>&file=<file>                             an image
 *   /?eventgallery_download=1&task=order&orderid=<id>&lineitemid=<id>&token=<token>  a purchased file
 *   /?eventgallery_download=1&task=zip&orderid=<id>&token=<token>                    the ZIP of an order
 *   /?eventgallery_download=1&task=mailthumb&orderid=<id>&lineitemid=<id>&token=<token>&size=large
 *
 * The parameters are those of Joomla, and the decisions are the shared ones (Download\DownloadApi):
 * the access policy asks the event before the file, the token of the order is compared as a
 * secret, the order is paid, the line item is one of that order and of a digital format. This
 * class reads the request and applies the answer, nothing else. No path comes from the request:
 * an event and an image are names the records are asked for, an order and a line item ids.
 *
 * **Every answer is for this visitor alone**, the file, a redirect and a refusal alike:
 * `DONOTCACHEPAGE` and the no-cache headers (Port\ApplicationInterface::doNotCache()), no
 * search engine lists it (`X-Robots-Tag`), and the address - which carries the token of an
 * order - is never sent on as a referrer. A file goes out with the headers of a download
 * (`Cache-Control: private, no-store`, Download\FileResponse); a thumbnail of an order with the
 * private headers of a thumbnail, as on Joomla (Common\ThumbnailResponse).
 *
 * **A refusal** answers with the status of the shared code - 404 for what the visitor may not
 * see, 403 for a download which is switched off, 400 for an order the token does not open, which
 * is not paid, or a line item which is no digital one of it - and its sentence on the error page
 * of WordPress; *Original File Access* with a redirect address sends the visitor there (303).
 * Joomla answers the 400 with its error page and the status 500, as it always has.
 */
final class DownloadAddress
{
    /** The query word of the address. Public: it stands in the addresses of the downloads and in the mails of an order. */
    public const VARIABLE = 'eventgallery_download';

    /** The task of the address => the action of the downloads; '' is the image. */
    public const TASKS = ['' => 'image', 'order' => 'purchase', 'zip' => 'zip', 'mailthumb' => 'mailthumb'];

    /** The parameters an address of each task carries besides the task, in their order. */
    private const PARAMETERS = [
        '' => ['folder', 'file'],
        'order' => ['orderid', 'lineitemid', 'token'],
        'zip' => ['orderid', 'token'],
        'mailthumb' => ['orderid', 'lineitemid', 'token', 'size'],
        self::VIDEO => ['folder', 'file'],
    ];

    /** The task of the video route, which is no action of the downloads: video(). */
    private const VIDEO = 'video';

    /** Called when the plugin starts: the address is answered early on `init`, before a page is looked for. */
    public static function register(): void
    {
        add_action('init', [self::class, 'answerWhenAsked'], 0);
    }

    /** Whether the request is one for a download: the query word, whatever its value. */
    public static function isAsked(): bool
    {
        return filter_has_var(INPUT_GET, self::VARIABLE);
    }

    /**
     * On `init`: answers a request for a download and ends it; any other request goes on, and so
     * does a request of the dashboard, where the address means nothing.
     */
    public static function answerWhenAsked(): void
    {
        if (self::isAsked() && !is_admin()) {
            self::answer();
        }
    }

    /**
     * The address of a download.
     *
     * @param string               $task       a key of TASKS
     * @param array<string, string> $parameters the parameters of the task (PARAMETERS), by name
     *
     * @return string a full URL, plain (`&` not escaped)
     */
    public static function url(string $task, array $parameters): string
    {
        $query = [self::VARIABLE => '1'];
        if ($task !== '') {
            $query['task'] = $task;
        }
        foreach (self::PARAMETERS[$task] ?? [] as $name) {
            if (isset($parameters[$name]) && $parameters[$name] !== '') {
                // add_query_arg() takes a value as it is
                $query[$name] = rawurlencode($parameters[$name]);
            }
        }

        return add_query_arg($query, home_url('/'));
    }

    /**
     * The URL of an internal address of the downloads - what shared code writes for every
     * platform (Common\RouteHelper::createDownloadRoute(), createMailThumbRoute()).
     *
     * @return string|null null for an address which is none of the downloads (the picture of a
     *                     shared link, `is_for_sharing`, is the thumbnail: Frontend\SharedPicture);
     *                     '' for one the plugin has no address for: a task it does not carry
     *                     (the video route), a download which names no image or no order
     */
    public static function ofInternal(string $internal): ?string
    {
        $query = substr($internal, strcspn($internal, '?&') + 1);
        $read = [];
        $written = [];
        foreach (explode('&', str_replace('&amp;', '&', $query)) as $pair) {
            [$name, $value] = array_pad(explode('=', $pair, 2), 2, '');
            if ($name !== '') {
                $read[$name] = rawurldecode($value);
                $written[$name] = $value;
            }
        }

        if (($read['option'] ?? '') !== 'com_eventgallery' || ($read['view'] ?? '') !== 'download' || ($read['is_for_sharing'] ?? '') === 'true') {
            return null;
        }

        $task = (string) ($read['task'] ?? '');
        if ($task === self::VIDEO && !Plugin::showsVideos()) {
            return '';
        }
        if (!isset(self::PARAMETERS[$task]) || !\in_array($read['format'] ?? '', ['', 'html'], true) || ($read['layout'] ?? '') !== '') {
            return '';
        }
        // the download route names its file as a form writes a value (File::downloadRoute())
        if (isset($written['file'])) {
            $read['file'] = urldecode($written['file']);
        }
        $required = isset(self::TASKS[$task]) && $task !== '' ? ['orderid', 'token'] : ['folder', 'file'];
        foreach ($required as $name) {
            if ((string) ($read[$name] ?? '') === '') {
                return '';
            }
        }

        return self::url($task, array_map('strval', $read));
    }

    /**
     * Answers the request and ends it.
     */
    public static function answer(): void
    {
        self::forThisVisitorOnly();

        $task = self::asked('task');
        // the free plugin has no videos: the task is none of its address
        if ($task === self::VIDEO && Plugin::showsVideos()) {
            self::video();
        }
        $action = self::TASKS[$task] ?? null;
        if ($action === null) {
            self::refuse(DownloadAnswer::INVALID, DownloadApi::INVALID_REQUEST);
        }

        $input = [];
        foreach (self::PARAMETERS[$task] as $name) {
            $input[$name] = self::asked($name);
        }
        if ($action === 'image') {
            $input['is_for_sharing'] = false;
            foreach (['folder', 'file'] as $name) {
                $input[$name] = self::nameOfARow($input[$name]);
            }
        }
        if ($action === 'mailthumb') {
            $input['server'] = self::headersOfTheRequest();
        }

        try {
            $answer = (new DownloadApi(Main::getInstance()))->handle($action, $input);
        } catch (\Throwable $problem) {
            self::failed($problem);
        }

        if ($answer->isRedirect()) {
            self::redirect($answer->redirectUrl);
        }
        if ($answer->isRefused()) {
            self::refuse($answer->status, $answer->message);
        }

        try {
            $answer->send();
        } catch (\Throwable $problem) {
            self::failed($problem);
        }
        exit;
    }

    /** A name is one of a row, never a part of a path: '' for anything else. */
    private static function nameOfARow(string $name): string
    {
        return preg_match('~[/\\\\]~', $name) || \in_array($name, ['.', '..'], true) ? '' : $name;
    }

    /**
     * The video route: the video of an event which is not public, after the checks of a
     * download (concepts/downloads-and-sharing.md, "Videos"). A local video goes out in pieces
     * with one byte range, so that a player can seek; for a video on S3 the answer is a redirect
     * to an address of the private bucket which holds for some minutes. Who manages Event Gallery
     * previews the video of every event in the image list of the dashboard, as its thumbnails.
     */
    private static function video(): never
    {
        $folder = self::nameOfARow(self::asked('folder'));
        $file = self::nameOfARow(self::asked('file'));
        $refusal = DownloadAnswer::refused(404, Container::translator()->t('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE'));
        $redirect = '';
        $path = '';

        try {
            $see = !current_user_can('eventgallery_manage')
                ? ImageAccess::getInstance()->withConfig(Main::getInstance())->canSeeNamed($folder, $file)
                : null;
            if ($see !== null && !$see->allowed) {
                $refusal = DownloadApi::refusal($see);
            } else {
                try {
                    $video = FileFactory::getInstance()->getFile($folder, $file);
                } catch (\InvalidArgumentException $none) {
                    $video = null;
                }
                // an event on S3, by what its file can do: the free zip holds no class of S3 to name
                if ($video !== null && $video->isVideo() && method_exists($video, 'getS3Client')) {
                    $redirect = (string) $video->getS3Client()->getPresignedOriginalUrl($video->getOriginalS3Key(), COM_EVENTGALLERY_VIDEO_URL_LIFETIME);
                } elseif ($video instanceof LocalFile && $video->isVideo()) {
                    $path = (string) $video->getVideoPath();
                }
            }
        } catch (\Throwable $problem) {
            self::failed($problem);
        }

        if ($redirect !== '') {
            self::redirect($redirect);
        }
        if ($path === '' || !is_file($path)) {
            self::refuse($refusal->status, $refusal->message);
        }

        $size = filesize($path) ?: 0;
        $range = isset($_SERVER['HTTP_RANGE']) && \is_string($_SERVER['HTTP_RANGE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_RANGE'])) : '';
        $method = isset($_SERVER['REQUEST_METHOD']) && \is_string($_SERVER['REQUEST_METHOD']) ? strtoupper(sanitize_key(wp_unslash($_SERVER['REQUEST_METHOD']))) : 'GET';
        $bytes = FileResponse::byteRange($size, $range);

        header('Accept-Ranges: bytes');
        if ($bytes === null) {
            status_header(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        if ($range !== '') {
            status_header(206);
            header('Content-Range: bytes ' . $bytes[0] . '-' . $bytes[1] . '/' . $size);
        }
        header('Content-Type: video/mp4');
        header('Content-Length: ' . ($bytes[1] - $bytes[0] + 1));
        header('Cache-Control: private, no-transform');
        if ($method !== 'HEAD') {
            $response = FileResponse::getInstance();
            $response->prepareForStreaming();
            $response->stream($path, $bytes[0], $bytes[1] - $bytes[0] + 1);
        }
        exit;
    }

    /**
     * The headers every answer of the address carries, before anything else is decided.
     */
    private static function forThisVisitorOnly(): void
    {
        Container::application()->doNotCache();
        if (!headers_sent()) {
            header('X-Robots-Tag: noindex, nofollow');
            header('Referrer-Policy: no-referrer');
            header('X-Content-Type-Options: nosniff');
        }
    }

    /**
     * Sends the visitor to the address of the answer and ends the request. The address is never
     * one of the request: it is the redirect of *Original File Access*, which the site owner
     * set, and may lead to another site - which WordPress lets a redirect do for this one host.
     */
    private static function redirect(string $url): never
    {
        $host = wp_parse_url($url, PHP_URL_HOST);
        if (\is_string($host) && $host !== '') {
            add_filter('allowed_redirect_hosts', static fn ($hosts): array => array_merge((array) $hosts, [$host]));
        }
        Container::application()->redirect($url);

        // a filter of the site stopped the redirect
        self::refuse(403, Container::translator()->t('COM_EVENTGALLERY_EVENT_NO_DOWNLOAD_ALLOWED'));
    }

    /**
     * The refusal on the error page of WordPress, with its status, and the end of the request.
     */
    private static function refuse(int $status, string $message): never
    {
        while (ob_get_level() > 0 && @ob_end_clean()) {
            continue;
        }
        // the statuses the downloads answer with, each written as it is: what wp_die() is
        // handed, the scanner of the plugin directory reads as output
        switch ($status) {
            case 400:
                wp_die(esc_html($message), esc_html($message), ['response' => 400]);
                break;
            case 403:
                wp_die(esc_html($message), esc_html($message), ['response' => 403]);
                break;
            case 404:
                wp_die(esc_html($message), esc_html($message), ['response' => 404]);
                break;
            default:
                wp_die(esc_html($message), esc_html($message), ['response' => 500]);
        }
        exit;
    }

    /**
     * What went wrong while a file was looked up or fetched: a kind of event the plugin does not
     * carry is no file of this site (404); anything else is said in the log of Event Gallery and
     * answered with 500, without the words of the error, which may name a path.
     */
    private static function failed(\Throwable $problem): never
    {
        if (Plugin::notInThePlugin($problem) !== null) {
            self::refuse(404, Container::translator()->t('COM_EVENTGALLERY_SINGLEIMAGE_NO_PUBLISHED_MESSAGE'));
        }

        try {
            Container::logger()->log(LoggerInterface::GENERAL, LoggerInterface::ERROR, 'A download could not be sent: ' . $problem->getMessage());
        } catch (\Throwable $unwritten) {
            // the answer says it as well
        }
        if (headers_sent()) {
            exit;
        }
        self::refuse(500, Container::translator()->t('COM_EVENTGALLERY_IMAGE_LOAD_FAILED'));
    }

    /**
     * A text of the address of the request, read where PHP keeps what came in. One line of text
     * in UTF-8: a value with a control character, bytes which are no UTF-8 and a list are none.
     */
    private static function asked(string $name): string
    {
        $value = Input::typed(INPUT_GET, $name);

        return \is_string($value) && preg_match('/^[^\x00-\x1f\x7f]*$/u', $value) === 1 ? $value : '';
    }

    /**
     * What the browser says about the copy of a thumbnail it holds (ThumbnailResponse::prepare()).
     *
     * @return array<string, string>
     */
    private static function headersOfTheRequest(): array
    {
        $headers = [];
        foreach (['HTTP_IF_NONE_MATCH', 'HTTP_IF_MODIFIED_SINCE'] as $name) {
            if (isset($_SERVER[$name]) && \is_string($_SERVER[$name])) {
                $headers[$name] = sanitize_text_field(wp_unslash($_SERVER[$name]));
            }
        }

        return $headers;
    }
}
