<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\FileNameInAddress;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Page\ImagePage;
use Svenbluege\Component\Eventgallery\Site\Library\Page\NotFound;
use Svenbluege\Component\Eventgallery\Site\Library\Page\PageResult;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Redirect;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Refused;
use Svenbluege\Component\Eventgallery\Site\Library\Page\Render;
use Svenbluege\Eventgallery\WordPress\Addresses\Address;
use Svenbluege\Eventgallery\WordPress\Addresses\PageRequest;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * The page of an image on WordPress: what the view "singleimage" of the Joomla component is
 * (decision D19 of the WordPress plan).
 *
 * An image has an address of its own below the address of its event,
 * `<page>/event/<folder>/image/<file>-jpg/` (Addresses\Address) - below a list of events, or
 * below the page of one event. The page is assembled by the code the plugin shares with the
 * component (Library\Page\ImagePage with ImageInEvent: the image, its neighbours in the order
 * of the event, its place) and printed by the template of the component
 * (`singleimage/default`, in the view context of a page). This class is the WordPress shell
 * around them, as EventDisplay is for the event:
 *
 * - **The answer** (answer()), registered with the request (Pages::register()) and given on
 *   `wp`, in this order:
 *
 *   | The request                                              | Answer                                    |
 *   |----------------------------------------------------------|-------------------------------------------|
 *   | an event which does not exist, is not published, or      | NotFound: the 404 of the theme            |
 *   | whose class is not in the plugin                         |                                           |
 *   | an event with a password the visitor did not enter       | 303 to the password form of the event,    |
 *   |                                                          | which shows the password of a link        |
 *   | an event for roles, a guest                              | 303 to the login, which leads back here   |
 *   | an event for roles, a visitor who is not in them         | Refused (403): the page `noaccess`        |
 *   | no such image, or it is not published                    | NotFound                                  |
 *   | a link which carries a password, the event open          | 303 to the address without it             |
 *   | an address which is not the one the plugin writes for    | NotFound                                  |
 *   | the image (the name does not come back, isTheAddressOf())|                                           |
 *   | anything else                                            | Render: the page of the image             |
 *
 *   **The lock is asked before the image is looked for**, by the assembler of shared code
 *   (Page\ImagePage, since #2024; until then this shell asked it itself, because the
 *   assembler looked for the image first). Every address below a protected event answers
 *   the same to who is not in: the form, the login or the refusal, whether the image exists
 *   or not. Nothing of the image is told - not its name in a title, not its place, no Open
 *   Graph tag.
 * - **The address** of a page is one: the canonical address is the address the plugin writes
 *   for the image on the placement page of the request, and a request which names the image
 *   another way is not found (isTheAddressOf()). A page of a protected event says `noindex`:
 *   the assembler of shared code says so (Page\ProtectedEvent).
 * - **The picture of a shared link** (`og:image`): the thumbnail of the image at the address
 *   a guest gets it at, for an image a shared cache may keep (an event without a password,
 *   for everybody), on a site whose sharing button is on - as on Joomla, where the picture
 *   follows that option (SharedPicture). An image of a protected event names none: a network
 *   would be sent to the picture of a lock.
 * - **The page a shared link opens** (the mini page of the component, its layout
 *   `minipage`): the address of the image with `?eventgallery_form=share`
 *   (Address::FORM_SHARE), which the share dialog hands out as the link to share. It is the
 *   page a network reads - the tags of the image, its picture - and a small page for who
 *   follows the link: the image, its words, and the ways on to the image in the gallery and
 *   to the event. It says `noindex`, names the page of the image as its canonical address
 *   and itself as the address somebody shares (`og:url`). With the link type "Image Page
 *   with Redirect" a script sends a person on to the event (PageView::showRedirect()).
 *   **A protected event has no such page**: who is not in gets the answer of the event, as
 *   on every address below it - the form, the login, the refusal -, and who is in is sent
 *   to the page of the image.
 * - **The heading** is the theme's, as on the page of an event: the page tells the document
 *   its title - the title of the image, its caption, or "<event>: image 3 of 12" - and the
 *   theme prints it as the one H1. The heading of the event of the template is left out
 *   (PageView::THE_THEMES).
 * - **The two forms about an image** - the image by mail and the report, the address of the
 *   image with `?eventgallery_form=sharemail` or `report` - are answered by ImageForms, behind
 *   the same lock: never cached, `noindex`, and for an event everybody may see.
 * - **What the page does not show yet**: the mini cart and the two cart actions (the
 *   template asks `offers()`). The share button is there for an event everybody may see (PageView::offers()). The previous and the next image, the first and the
 *   last, the way back to the page of the event which shows the image, the zoom into the
 *   lightbox, the keys and the swipe of the bundle are there.
 * - **No cache keeps a page of a protected event**: PrivatePage says so on `wp` for every
 *   address which names one, an image as well. The redirect which takes a password out of
 *   the address of a public event says it here.
 */
final class ImageDisplay implements PageType
{
    /** The page among the templates of the plugin (PageView::PAGES). */
    private const PAGE = 'singleimage/default';

    /** The width of the thumbnail a shared link shows: what the networks ask for a large card. */
    public const SHARED_WIDTH = SharedPicture::WIDTH;

    /**
     * Whether this class answers a request: an image, below a list of events, below the page of
     * the categories or below the page of one event.
     */
    public static function answers(PageRequest $request): bool
    {
        return $request->view() === 'singleimage' && EventDisplay::isBelowItsPlacement($request);
    }

    public static function templateFor(PageRequest $request): string
    {
        return self::PAGE;
    }

    /**
     * The answer to a request for the page of an image; null for every other request.
     */
    public static function answer(PageRequest $request): ?PageResult
    {
        if (!self::answers($request)) {
            return null;
        }

        try {
            return self::image($request);
        } catch (\Error $error) {
            // an event whose class has not moved into the plugin is an event the plugin does not have
            if (Plugin::notInThePlugin($error) === null) {
                throw $error;
            }

            return new NotFound('Event Gallery for WordPress cannot show this event yet.');
        }
    }

    /**
     * What the shortcode or block of a placement prints for a request this class answers: the
     * page of the image, and the notes for who may edit the page.
     *
     * @return array{0: string, 1: string[]} the markup and the notes
     */
    public static function show(PageRequest $request): array
    {
        $result = $request->result();
        if (!self::answers($request) || !$result instanceof Render) {
            return ['', []];
        }

        [$html, $failure] = Pages::html($request, self::PAGE);
        if ($result instanceof Refused) {
            $html = EventDisplay::withoutItsHeading($html);
        } elseif ($request->isImageForm()) {
            $html = ImageForms::decorate($html, $request, $result);
        }

        return [$html, $failure !== null ? [Notice::failed($failure)] : []];
    }

    private static function image(PageRequest $request): PageResult
    {
        $application = Container::application();
        $config = EventDisplay::configuration($request);

        $placement = EventDisplay::placement($request, $config);

        // The assembler asks the lock of the event before it looks for the image, and answers
        // who is not in with the form, the login or the refusal - whatever the request names.
        $result = (new ImagePage())->assemble($placement);
        if ($result instanceof Redirect) {
            // to the form or the login of an event the visitor is not in, or - a link with a
            // password, the event open - to the address without it. No cache keeps a redirect.
            $application->doNotCache();

            return $result;
        }
        if ($result instanceof Refused || !$result instanceof Render) {
            return $result;
        }

        $image = $result->property('file');
        $event = $result->property('folder');
        if (!$image instanceof File || !$event instanceof Folder || !self::isTheAddressOf($request, $image)) {
            return new NotFound('No image has this address.');
        }

        if ($request->isImageForm()) {
            // the image by mail and the report: their own class answers, behind the same lock
            return ImageForms::answer($request, $result, $image, $event, $config);
        }

        $folder = (string) $event->getFolderName();
        $name = (string) $image->getFileName();
        $shared = $request->isShared();
        if ($shared && PrivatePage::isProtected($event)) {
            // a protected event shares nothing: who is in is sent to the page of the image
            // (no cache keeps the answer: PrivatePage said so for the address of the request)
            return Redirect::toUrl(Address::url($request->page, $folder, $name));
        }

        $head = $result->head();
        // below a list, the image of an event which has a page of its own names its address below that page
        $own = EventDisplay::pageOfItsOwn($request);
        if ($shared) {
            // the page a shared link opens: the page of the image is its one address for a
            // search engine, and itself the address somebody shares
            $head->setCanonical(Address::url($own ?? $request->page, $folder, $name));
            $head->setOpenGraph('og:url', Address::url($own ?? $request->page, $folder, $name, 1, null, [Address::VAR_FORM => Address::FORM_SHARE]));
        } elseif ($own !== null) {
            EventDisplay::nameElsewhere($head, Address::url($own, $folder, $name));
        } else {
            $head->setCanonical(Address::url($request->page, $folder, $name));
        }
        // the page of a visitor who is in a protected event says `noindex`: the assembler said it
        // (Page\ProtectedEvent)
        $position = (int) $result->property('position');
        $count = (int) ($result->property('model')->overallcount ?? 0);
        SharedPicture::tell($head, $config, $image, $position > 0 && $count > 0 ? $image->getAltPlainText($position, $count) : $image->getAltPlainText());

        // the layout of the page a shared link opens, among the pages of the plugin
        return $shared ? new Render(ImagePage::MINIPAGE, $result->properties(), $head) : $result;
    }

    /**
     * Whether the request names the image as the plugin writes it: the part of the address
     * behind the marker is the name of the file with the dot of its extension as a hyphen
     * (Common\FileNameInAddress::encode()), character for character.
     *
     * An image has one address. Without this, `.../image/IMG_1.jpg/` would show the page of
     * `.../image/IMG_1-jpg/` a second time - the reading of a part leaves a name which carries
     * no hyphen in front of its extension as it is -, and so would every part which the
     * cleaning of a query variable turns into that name. The name is compared as the request
     * carried it, before that cleaning (PageRequest::$image).
     */
    private static function isTheAddressOf(PageRequest $request, File $image): bool
    {
        return $request->image === FileNameInAddress::encode((string) $image->getFileName());
    }
}
