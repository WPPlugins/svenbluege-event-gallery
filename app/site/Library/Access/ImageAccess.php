<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Access;

use Svenbluege\Component\Eventgallery\Site\Library\Common\UserGroups;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FileFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FolderFactory;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;
use Svenbluege\Component\Eventgallery\Site\Library\ImageLineitem;
use Svenbluege\Component\Eventgallery\Site\Library\Order;
use Svenbluege\Component\Eventgallery\Site\Library\OrderStatus;
use Svenbluege\Component\Eventgallery\Site\Library\Port\VisitorInterface;

defined('ABSPATH') || exit;

/**
 * The one place which decides what a visitor may do with an image: see it,
 * download it, buy it, share it. Every route, view, snippet, module and
 * plugin asks here and renders or refuses what the answer says; none of them
 * reads the options or the state of an event for that on its own
 * (concepts/downloads-and-sharing.md, "The access policy").
 *
 * A service of the container (Services), created with the options of the
 * component. A page whose configuration carries more - the parameters of a
 * menu item, a module or a content tag, which may switch the cart off -
 * asks a copy with that configuration (withConfig()); the view context offers
 * it as $this->access(). The user is the identity of the request unless a
 * caller names one.
 *
 * The folder type of an event never changes a decision: it only decides how
 * the bytes are fetched (Library\Download).
 */
final class ImageAccess
{
    private Main $config;

    public function __construct(?Main $config = null)
    {
        $this->config = $config ?? Main::getInstance();
    }

    public static function getInstance(): self
    {
        return Container::get(self::class);
    }

    /**
     * The same policy with the configuration of a page: the options merged
     * with the parameters of its menu item, module or content tag.
     */
    public function withConfig(Main $config): self
    {
        return new self($config);
    }

    /**
     * May the visitor see this file or event on the site: the event is published (within
     * its publishing window), visible for the user groups of the visitor and, with a
     * password, unlocked in this session - and, for a file, the file is published.
     *
     * The event is asked first (canSeeEvent()), and the file only for a visitor the event
     * lets in: a visitor who is not in hears the same about every file of the event,
     * published or not (#2024). Until then a file which was not published said so before
     * the event was asked.
     */
    public function canSee(File|Folder $subject, ?VisitorInterface $user = null): Decision
    {
        $event = $this->canSeeEvent($subject instanceof File ? $subject->getFolder() : $subject, $user);

        if (!$event->allowed || !$subject instanceof File) {
            return $event;
        }

        return $subject->isPublished() ? Decision::allow() : Decision::refuse(Reason::NOT_PUBLISHED);
    }

    /**
     * May the visitor see the event, whatever a request names in it: published, visible for
     * his user groups and unlocked. What a request which names a file of an event asks
     * before it looks for the file.
     *
     * @param object|null $folder the event (Folder\Folder), null when there is none
     */
    public function canSeeEvent(?object $folder, ?VisitorInterface $user = null): Decision
    {
        if (!is_object($folder) || !$folder->isPublished()) {
            return Decision::refuse(Reason::NOT_PUBLISHED);
        }

        if (!$folder->isVisible($this->user($user))) {
            return Decision::refuse(Reason::NOT_VISIBLE);
        }

        if (!$folder->isAccessible()) {
            return Decision::refuse(Reason::LOCKED);
        }

        return Decision::allow();
    }

    /**
     * May the visitor see the file a request names by the name of its event and its own
     * name, in the order every such request is answered: the event first (canSeeEvent()),
     * and only for a visitor who is in whether the event has a published file of that name.
     * A visitor who is not in gets the answer of the event for every name, so a route which
     * answers with this decision says nothing about which names an event holds (#2024).
     *
     * No event and no file of that name are NOT_PUBLISHED, as a file which is not published.
     */
    public function canSeeNamed(string $folderName, string $fileName, ?VisitorInterface $user = null): Decision
    {
        $event = $this->canSeeEvent($folderName === '' ? null : FolderFactory::getInstance()->getFolder($folderName), $user);
        if (!$event->allowed) {
            return $event;
        }

        $file = self::fileNamed($folderName, $fileName);

        return $file !== null && $file->isPublished() ? Decision::allow() : Decision::refuse(Reason::NOT_PUBLISHED);
    }

    /**
     * The image whose thumbnail a request may have, which names it by the name of its event
     * and its own name; null for every request which gets none. What the thumbnail addresses
     * of both platforms ask (helpers/image.php and the thumbnail route of Joomla, the
     * thumbnail route of the WordPress plugin), and each answers null with the one answer
     * "not found": 404 without a body, for no cache.
     *
     * Null is every refusal, and a caller cannot tell one from another: an image the visitor
     * may not see (canSeeThumbnail(): a password he did not enter, user groups he is not in,
     * an event or a file which is not published), a name the event does not have, a name no
     * event has, and a request which names none. So the answer says nothing about which
     * events exist and which names an event holds - what #2024 asked of these addresses,
     * which answered with the picture of a lock until the maintainer decided for the 404
     * (2026-10-13, decisions/thumbnails.md). A list of events
     * prints the lock itself where the visitor would not get a cover (Helper\EventCover).
     *
     * The exceptions of canSeeThumbnail() stay: the main image of a published event is for
     * everybody, and who manages Event Gallery gets every image there is.
     *
     * A name which holds `..`, a slash or a backslash is no name, also where a row has it:
     * the path of a thumbnail is built without them (Common\ThumbnailName), so the request
     * would get the thumbnail of another image. No caller cleans a name to make one of it.
     */
    public function thumbnailNamed(string $folderName, string $fileName, ?VisitorInterface $user = null): ?File
    {
        foreach ([$folderName, $fileName] as $name) {
            if (str_contains($name, '..') || strpbrk($name, '/\\') !== false) {
                return null;
            }
        }

        $file = $folderName === '' ? null : self::fileNamed($folderName, $fileName);

        return $file !== null && $this->canSeeThumbnail($file, $user)->allowed ? $file : null;
    }

    /**
     * The file of that name in the event of that name, null when the event has none: the
     * factory throws for a name without a row.
     */
    private static function fileNamed(string $folderName, string $fileName): ?File
    {
        if ($fileName === '') {
            return null;
        }

        try {
            $file = FileFactory::getInstance()->getFile($folderName, $fileName);
        } catch (\InvalidArgumentException $none) {
            return null;
        }

        return $file instanceof File ? $file : null;
    }

    /**
     * May this request get a thumbnail of the file. What canSee() asks, with
     * two exceptions the lists of the site rely on: a user who manages Event
     * Gallery previews every image in the backend, and the main image of an
     * event stands for it in the lists of events, also while the event is
     * locked for the visitor (the options "Use Password Dummy Image" and "Use
     * User Group Dummy Image" hide it there, not here). Until 7.0.0 the
     * thumbnail routes did not look at the published state.
     *
     * The lists of events ask this before they print a cover, and print the
     * locked image themselves where the answer is no (Helper\EventCover::
     * isLocked()): what a list prints and what a route sends are one decision.
     * A route answers a refusal with "not found" (thumbnailNamed()).
     *
     * The permission of the manager is asked last, only for a thumbnail the
     * other rules refuse: it costs a look at the permissions of the user (two
     * queries for a guest), and nearly every request of a gallery is one which
     * the other rules allow. The answer is the same for every visitor as when
     * it was asked first.
     */
    public function canSeeThumbnail(File $file, ?VisitorInterface $user = null): Decision
    {
        $user = $this->user($user);

        if (!$file->isPublished()) {
            $decision = Decision::refuse(Reason::NOT_PUBLISHED);
        } elseif ($file->isMainImage()) {
            return Decision::allow();
        } else {
            $decision = $this->canSee($file, $user);
        }

        if (!$decision->allowed && $user->canManage()) {
            return Decision::allow();
        }

        return $decision;
    }

    /**
     * May a shared cache - a proxy, a CDN between the site and the visitor -
     * keep the thumbnail of this file and hand it to the next visitor: the file
     * is published and its event public, now and later (Folder::isPublic(): no
     * password, the public user group, no end of its publishing window, the rule
     * of the direct links of videos). Every other thumbnail - an event with a
     * password or for some user groups, also its cover, an unpublished file the
     * backend previews - is only for the browser of the one visitor
     * (Cache-Control: private, Common\ThumbnailResponse; the maintainer's
     * answer 77). Until 7.0.0 every thumbnail went out as public.
     */
    public function isPublicThumbnail(File $file): bool
    {
        $folder = $file->getFolder();

        return is_object($folder) && $file->isPublished() && $folder->isPublic();
    }

    /**
     * May everybody see this event, whoever asks: published, without a
     * password and visible for the public user group. What a sitemap lists.
     */
    public function canSeeAnonymously(Folder $folder): Decision
    {
        if (!$folder->isPublished()) {
            return Decision::refuse(Reason::NOT_PUBLISHED);
        }

        if ($folder->hasPassword()) {
            return Decision::refuse(Reason::LOCKED);
        }

        if (!$folder->isPublicVisible()) {
            return Decision::refuse(Reason::NOT_VISIBLE);
        }

        return Decision::allow();
    }

    /**
     * May a content tag of an article show this event or this file: an event everybody may see
     * (canSeeAnonymously()) and, for a file, a published file. Whoever asks gets the same answer,
     * so Joomla's caches - the page cache, the view cache of the article - may keep the article
     * and hand it to the next visitor (the maintainer's answer 67: "Nie Bilder, immer Hinweis").
     * A refusal for LOCKED (a password) or NOT_VISIBLE (some user groups) is a protected event:
     * the content plugin prints its locked placeholder with a link to the page of the event, also
     * for a visitor who unlocked it or is in its groups; NOT_PUBLISHED leaves nothing. Smart
     * Search indexes the words of the same tags only. Until 7.0.0 the plugin asked canSee(), so
     * the article of a visitor who unlocked the event showed its images.
     */
    public function canShowInArticle(File|Folder $subject): Decision
    {
        $folder = $subject instanceof File ? $subject->getFolder() : $subject;

        if (!is_object($folder) || !$subject->isPublished()) {
            return Decision::refuse(Reason::NOT_PUBLISHED);
        }

        return $this->canSeeAnonymously($folder);
    }

    /**
     * May the visitor put this file - or any file of this event - into the
     * cart: the cart is on for the page, the event is in the shop and the
     * visitor may see it. The cart button, the tick control, the ajax layout
     * and the cart itself ask this.
     */
    public function canBuy(File|Folder $subject, ?VisitorInterface $user = null): Decision
    {
        $folder = $subject instanceof File ? $subject->getFolder() : $subject;

        if (!$this->config->getCart()->doUseCart()) {
            return Decision::refuse(Reason::CART_OFF);
        }

        if (!is_object($folder) || !$folder->isCartable()) {
            return Decision::refuse(Reason::NOT_CARTABLE);
        }

        return $this->canSee($subject, $user);
    }

    /**
     * May the visitor put the file a request names into the cart, in the order of canBuy()
     * with the event asked before the file (canSeeNamed()): the cart is on, the event is in
     * the shop, the visitor may see the event - and only then whether it has a published
     * file of that name. What the cart asks before it looks a file up (#2024).
     */
    public function canBuyNamed(string $folderName, string $fileName, ?VisitorInterface $user = null): Decision
    {
        if (!$this->config->getCart()->doUseCart()) {
            return Decision::refuse(Reason::CART_OFF);
        }

        $folder = $folderName === '' ? null : FolderFactory::getInstance()->getFolder($folderName);
        if (!is_object($folder) || !$folder->isCartable()) {
            return Decision::refuse(Reason::NOT_CARTABLE);
        }

        return $this->canSeeNamed($folderName, $fileName, $user);
    }

    /**
     * May the share dialog open for this file or event: the sharing button is
     * on, the event is shareable and at least one entry of the dialog is
     * switched on in the options.
     */
    public function canOpenSharing(File|Folder $subject): Decision
    {
        $sharing = $this->sharingSwitchedOn($subject);
        if (!$sharing->allowed) {
            return $sharing;
        }

        if (!$this->config->getSocial()->isThereEnoughSharingOptionsForTheSharingDialog()) {
            return Decision::refuse(Reason::SHARING_OFF);
        }

        return Decision::allow();
    }

    /**
     * May this file or event be shared through one channel: the sharing
     * button is on, the event is shareable, the channel is on in the options
     * and for the event. A channel whose network fetches the page itself
     * (Facebook, Pinterest) needs an event everybody can see; the image by
     * mail needs an image, not a video.
     */
    public function canShare(File|Folder $subject, SharingChannel $channel): Decision
    {
        $folder = $subject instanceof File ? $subject->getFolder() : $subject;

        $sharing = $this->sharingSwitchedOn($subject);
        if (!$sharing->allowed) {
            return $sharing;
        }

        if (!$channel->isEnabledIn($this->config->getSocial())
            || $folder->getAttribs()->get($channel->value, 1) != 1) {
            return Decision::refuse(Reason::SHARING_OFF);
        }

        if ($channel->fetchesThePage() && ($folder->hasPassword() || !$folder->isPublicVisible())) {
            return Decision::refuse(Reason::NOT_VISIBLE);
        }

        if ($channel === SharingChannel::EmailImage && $subject instanceof File && !$subject->isImage()) {
            return Decision::refuse(Reason::UNSUPPORTED);
        }

        return Decision::allow();
    }

    /**
     * May this image leave the site for the given purpose, and in which size.
     *
     * - Purchase: the order is paid and not canceled or refused, the token of the request is the token of the order, and
     *   the line item is of a digital format - a print is made by the lab, so its buyer gets no
     *   file of it (NOT_DIGITAL; until 7.0.0 the route handed out the original of a print whose
     *   size was no number of pixels); the original, as an attachment, logged as a purchase.
     *   The format of the line item decides what is rendered from it
     *   (Library\Download\PurchasedFile).
     * - Every other purpose needs canSee().
     * - SharePreview: the large image, shown rather than saved, not logged - a crawler never
     *   gets the original, and the large image is public anyway. For a video the download
     *   route sends its still in that size, as a JPEG.
     * - Button: the Download channel of the sharing (canShare()), then the size of "Use
     *   Original Files": large (0) gives the large image; original only (1) gives the original
     *   to a visitor in one of its user groups and refuses everybody else, with the redirect
     *   address of the option when it has one; both (2) gives the original to the groups and
     *   the large image to everybody else. Logged as "download".
     * - Mail: the EmailImage channel, then the same size rule; logged as "mail".
     */
    public function download(File $file, DownloadPurpose $purpose, ?VisitorInterface $user = null, ?Order $order = null, ?string $token = null, ?ImageLineitem $lineitem = null): DownloadDecision
    {
        if ($purpose === DownloadPurpose::Purchase) {
            $decision = $this->canDownloadOrder($order, $token);
            if ($decision->allowed && ($lineitem === null || $lineitem->getImageType() === null || !$lineitem->getImageType()->isDigital())) {
                $decision = Decision::refuse(Reason::NOT_DIGITAL);
            }

            return $decision->allowed
                ? DownloadDecision::allowSize(DownloadSize::Original, true, DownloadDecision::LOG_PURCHASE_FILE)
                : DownloadDecision::refuseWithRedirect($decision->reason, null);
        }

        $see = $this->canSee($file, $user);
        if (!$see->allowed) {
            return DownloadDecision::refuseWithRedirect($see->reason, null);
        }

        if ($purpose === DownloadPurpose::SharePreview) {
            return DownloadDecision::allowSize(DownloadSize::Large, false, null);
        }

        $channel = $purpose === DownloadPurpose::Mail ? SharingChannel::EmailImage : SharingChannel::Download;
        $share = $this->canShare($file, $channel);
        if (!$share->allowed) {
            return DownloadDecision::refuseWithRedirect($share->reason, null);
        }

        $social = $this->config->getSocial();
        $original = $this->canGetOriginal($file, $user);

        if (!$original && !$social->doLowResImages()) {
            return DownloadDecision::refuseWithRedirect(Reason::DOWNLOAD_OFF, $social->getRedirectURL());
        }

        $size = $original ? DownloadSize::Original : DownloadSize::Large;

        if ($purpose === DownloadPurpose::Mail) {
            return DownloadDecision::allowSize($size, false, $original ? DownloadDecision::LOG_SHARE_EMAIL_ORIGINAL : DownloadDecision::LOG_SHARE_EMAIL_FULL);
        }

        return DownloadDecision::allowSize($size, true, $original ? DownloadDecision::LOG_DOWNLOAD_ORIGINAL : DownloadDecision::LOG_DOWNLOAD_FULL);
    }

    /**
     * Whether "Use Original Files" lets this visitor have the original of
     * the files of this event: the option allows the original (1 or 2) and
     * the visitor is in one of its user groups, overridden per event. What
     * the lightbox asks before it offers sizes above the large image.
     */
    public function canGetOriginal(File|Folder $subject, ?VisitorInterface $user = null): bool
    {
        $folder = $subject instanceof File ? $subject->getFolder() : $subject;
        $social = $this->config->getSocial();

        if (!is_object($folder) || !$social->doDownloadOriginalImages()) {
            return false;
        }

        return UserGroups::validateWithOverride(
            $social->getDefaultOriginalImageDownloadUsergroups(),
            $folder->getAttribs()->get('download_original_images_usergroupids', []),
            $this->user($user)->groups()
        );
    }

    /**
     * May a request with this token open the order: the mail thumbnails ask
     * this. The comparison happens against a secret, so hash_equals(); an
     * order without a stored token is never accessible, because two empty
     * strings would compare as equal.
     */
    public function canOpenOrder(?Order $order, ?string $token): Decision
    {
        if ($order === null) {
            return Decision::refuse(Reason::BAD_TOKEN);
        }

        $expected = (string) $order->getToken();
        if ($expected === '' || !hash_equals($expected, (string) $token)) {
            return Decision::refuse(Reason::BAD_TOKEN);
        }

        return Decision::allow();
    }

    /**
     * May a request with this token download the files of the order: the
     * token opens the order, the order is paid, and its order status is not
     * the installed refused or canceled row - a paid order which the shop
     * ended hands out no files (CANCELED). Other order statuses of a shop
     * are data and do not refuse.
     */
    public function canDownloadOrder(?Order $order, ?string $token): Decision
    {
        $open = $this->canOpenOrder($order, $token);
        if (!$open->allowed) {
            return $open;
        }

        if ($order->getPaymentStatus()->getId() != OrderStatus::TYPE_PAYMENT_PAID) {
            return Decision::refuse(Reason::NOT_PAID);
        }

        if (in_array((int) $order->getOrderStatus()?->getId(), [OrderStatus::TYPE_ORDER_REFUSED, OrderStatus::TYPE_ORDER_CANCELED], true)) {
            return Decision::refuse(Reason::CANCELED);
        }

        return Decision::allow();
    }

    /**
     * The sharing button is on and the event is shareable.
     */
    private function sharingSwitchedOn(File|Folder $subject): Decision
    {
        $folder = $subject instanceof File ? $subject->getFolder() : $subject;

        if (!is_object($folder) || !$this->config->getSocial()->doUseSocialSharingButton() || !$folder->isShareable()) {
            return Decision::refuse(Reason::SHARING_OFF);
        }

        return Decision::allow();
    }

    /**
     * The visitor a caller named, else the one of the request (Port\IdentityInterface).
     */
    private function user(?VisitorInterface $user): VisitorInterface
    {
        return $user ?? Container::identity()->current();
    }
}
