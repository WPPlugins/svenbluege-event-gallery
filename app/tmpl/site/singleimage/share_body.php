<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

use Svenbluege\Component\Eventgallery\Site\Library\Access\DownloadPurpose;
use Svenbluege\Component\Eventgallery\Site\Library\Access\Reason;
use Svenbluege\Component\Eventgallery\Site\Library\Access\SharingChannel;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\Folder;

defined('ABSPATH') || exit;

// What this template is handed under a name it also uses for a variable of its own.
$eventgallery_folder = $folder ?? null;
$eventgallery_file = $file ?? null;
/**
 * The share dialog (concepts/sharing.md): an eg-dialog with the image in its header, the link
 * to copy and the targets of the sharing - the networks, the mail, the image by mail, the
 * download and the report - as a grid of tiles. Every target asks the access policy whether
 * the image may be shared through its channel; the download asks whether the visitor may
 * download the image and links the redirect address of "Original File Access" when the
 * policy refuses with one.
 *
 * The dialog carries no style and no script: share-dialog.less draws it,
 * socialbutton/ShareDialog.ts copies the link, offers the share sheet of the device first
 * where the browser has one (navigator.share) and opens the networks in a small window.
 * Every target is a real link which works without the script, opened in a new tab. Until
 * 7.0.0 the template brought a style block, two scripts which Overlay ran through eval() and
 * onclick handlers, so the Facebook tile and the copy button did nothing under a Content
 * Security Policy and Facebook's href was "#".
 *
 * The ids eg-share-link-input and eg-copy-link-btn are the hooks of the copy button.
 *
 * The template keeps the output contract (concepts/output-contract.md) and names no platform:
 * the article the dialog was opened from is what its view says ($this->articlePath(); on
 * Joomla SitePath::fromUrl() of the request parameter `articleurl`).
 *
 * @var \Svenbluege\Component\Eventgallery\Site\Library\View\ViewContextInterface $this
 * @var Folder $folder
 * @var \Svenbluege\Component\Eventgallery\Site\Library\File\File $file
 */

// The article the dialog was opened from (icon_socialsharing.php adds it); the shared link
// carries it on to the mini page only when it is a page of this site and the option is on.
$eventgallery_articleUrl = $this->articlePath();

$eventgallery_folder = $this->model->folder;
$eventgallery_file = $this->model->file;
if ($this->config->getSocial()->getSharingLinkType() == 'event') {
    $this->link = $this->url('index.php?option=com_eventgallery&view=event&folder=' . rawurlencode((string) $eventgallery_file->getFolderName()) . '&Itemid=' . $this->currentItemid, false, true);
} else {
    $this->link = $this->url('index.php?option=com_eventgallery&view=singleimage&layout=minipage&folder=' . rawurlencode((string) $eventgallery_file->getFolderName()) . '&file=' . rawurlencode((string) $eventgallery_file->getFileName()) . '&Itemid=' . $this->currentItemid, false, true);
    if (null != $eventgallery_articleUrl) {
        $this->link .= "&articleurl=" . rawurlencode($eventgallery_articleUrl);
    }
}

// the words of a post: the name of the event; the image the networks show is the share
// preview (og:image of the mini page), which Pinterest takes as its media. Every address
// here is the plain one, escaped once where it is printed (address()) - an address escaped for
// an attribute (&amp;) and escaped again broke on a site without search engine friendly URLs.
// The tags are taken out by the text filter of the platform (on Joomla PHP's strip_tags()).
$eventgallery_displayName = trim($this->withoutTags($eventgallery_folder->getDisplayName()));
$eventgallery_link = rawurlencode($this->link);
$eventgallery_text = rawurlencode($eventgallery_displayName);
$eventgallery_media = rawurlencode($eventgallery_file->getSharingImageUrl(false));

$eventgallery_access = $this->access();
$eventgallery_download = $eventgallery_access->download($eventgallery_file, DownloadPurpose::Button);
$eventgallery_allowDownload = $eventgallery_download->allowed;
$eventgallery_downloadImageUrl = $eventgallery_allowDownload ? $eventgallery_file->getOriginalImageUrl(false, false) : (string) $eventgallery_download->redirectUrl;
$eventgallery_showDownload = $eventgallery_allowDownload || ($eventgallery_download->because(Reason::DOWNLOAD_OFF) && !empty($eventgallery_download->redirectUrl));

// the networks: the channel, the name of the tile, the mark of the sprite, the address of its share page
$eventgallery_networks = [
    [SharingChannel::Facebook, 'Facebook', 'facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . $eventgallery_link],
    [SharingChannel::Pinterest, 'Pinterest', 'pinterest', 'https://www.pinterest.com/pin/create/button/?url=' . $eventgallery_link . '&media=' . $eventgallery_media . '&description=' . $eventgallery_text],
    [SharingChannel::Twitter, 'X', 'x', 'https://x.com/intent/post?url=' . $eventgallery_link . '&text=' . $eventgallery_text],
    [SharingChannel::LinkedIn, 'LinkedIn', 'linkedin', 'https://www.linkedin.com/sharing/share-offsite/?url=' . $eventgallery_link],
];
$eventgallery_imageRoute = 'index.php?option=com_eventgallery&view=singleimage&folder=' . rawurlencode((string) $eventgallery_file->getFolderName()) . '&file=' . rawurlencode((string) $eventgallery_file->getFileName()) . '&Itemid=' . $this->currentItemid;
?>
<div class="eg-share">
    <div class="eg-dialog__header eg-share__header">
        <?php /* a plain tag: the preview takes its size from the dialog, like the one of the
                 format dialog; its alt text says which image is shared */ ?>
        <img class="eg-dialog__preview" src="<?php echo esc_url($eventgallery_file->getThumbnailUrlFor(160)) ?>" alt="<?php echo esc_attr($eventgallery_file->getAltText(...$this->placeOfTheImage())) ?>">

        <div class="eg-dialog__heading">
            <h2 class="eg-title" id="eg-share-dialog-title"><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_SHARE_HEADLINE')) ?></h2>
        </div>
        <button type="button" class="eg-btn eg-btn--quiet eg-btn--icon eg-dialog__close eventgallery-close-overlay"
                aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE_CLOSE')) ?>"><?php $this->showIcon('close'); ?></button>
    </div>

    <div class="eg-dialog__body eg-share__body">
        <div class="eg-share__link">
            <label class="eg-sr-only" for="eg-share-link-input"><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_LINK_LABEL')) ?></label>
            <input type="text" class="eg-input eg-share__url" id="eg-share-link-input" value="<?php echo esc_url($this->link); ?>" dir="ltr" readonly>
            <button type="button" class="eg-btn eg-btn--primary eg-share__copy" id="eg-copy-link-btn" autofocus>
                <?php $this->showIcon('copy'); ?>
                <span><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_COPY_LINK')) ?></span>
            </button>
        </div>
        <p class="eg-share__status" role="status"
           data-copied="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_LINK_COPIED')) ?>"
           data-failed="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_LINK_COPY_FAILED')) ?>"></p>

        <p class="eg-share__label" id="eg-share-targets-label"><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_SHARE_VIA')) ?></p>
        <ul class="eg-share__targets" aria-labelledby="eg-share-targets-label">
            <?php /* the share sheet of the device: the apps a phone has (messengers, mail, notes);
                     ShareDialog.ts shows it where the browser offers navigator.share() */ ?>
            <li class="eg-share__item" data-eg-share-native hidden>
                <button type="button" class="eg-share__target" data-eg-share-native-button
                        data-title="<?php echo esc_attr($eventgallery_displayName) ?>" data-url="<?php echo esc_url($this->link) ?>">
                    <span class="eg-share__mark"><?php $this->showIcon('share'); ?></span>
                    <span class="eg-share__name"><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_SHARE_NATIVE')) ?></span>
                </button>
            </li>
            <?php foreach ($eventgallery_networks as [$eventgallery_channel, $eventgallery_name, $eventgallery_mark, $eventgallery_href]): ?>
                <?php IF ($eventgallery_access->canShare($eventgallery_file, $eventgallery_channel)->allowed): ?>
                    <li class="eg-share__item">
                        <a class="eg-share__target" href="<?php echo esc_url($eventgallery_href) ?>" target="_blank" rel="noopener" data-eg-share-popup
                           aria-label="<?php echo esc_attr($this->t('COM_EVENTGALLERY_SOCIAL_SHARE_ON', $eventgallery_name)) ?>">
                            <span class="<?php echo esc_attr('eg-share__mark eg-share__mark--' . $eventgallery_mark) ?>"><?php $this->showIcon($eventgallery_mark); ?></span>
                            <span class="eg-share__name"><?php echo esc_html($eventgallery_name) ?></span>
                        </a>
                    </li>
                <?php ENDIF ?>
            <?php endforeach ?>

            <?php IF ($eventgallery_access->canShare($eventgallery_file, SharingChannel::Email)->allowed): ?>
                <li class="eg-share__item">
                    <a class="eg-share__target" href="<?php echo esc_url('mailto:?subject=' . $eventgallery_text . '&body=' . $eventgallery_link) ?>">
                        <span class="eg-share__mark"><?php $this->showIcon('mail'); ?></span>
                        <span class="eg-share__name"><?php echo esc_html($this->t('COM_EVENTGALLERY_SOCIAL_EMAIL')) ?></span>
                    </a>
                </li>
            <?php ENDIF ?>

            <?php IF ($eventgallery_access->download($eventgallery_file, DownloadPurpose::Mail)->allowed): ?>
                <li class="eg-share__item">
                    <a class="eg-share__target" href="<?php echo esc_url($this->url($eventgallery_imageRoute . '&layout=sharemail')) ?>">
                        <span class="eg-share__mark"><?php $this->showIcon('send'); ?></span>
                        <span class="eg-share__name"><?php echo esc_html($this->t('COM_EVENTGALLERY_SHAREMAIL_SHARING_BUTTON_TITLE')) ?></span>
                    </a>
                </li>
            <?php ENDIF ?>

            <?php IF ($eventgallery_showDownload): ?>
                <li class="eg-share__item">
                    <a class="eg-share__target"<?php IF ($eventgallery_allowDownload): ?> download="<?php echo esc_attr($eventgallery_file->getFileName()) ?>"<?php ENDIF ?> href="<?php echo esc_url($eventgallery_downloadImageUrl) ?>">
                        <span class="eg-share__mark"><?php $this->showIcon('download'); ?></span>
                        <span class="eg-share__name"><?php echo esc_html($this->t('COM_EVENTGALLERY_LIGHTBOX_DOWNLOAD')) ?></span>
                    </a>
                </li>
            <?php ENDIF ?>

            <?php IF ($eventgallery_access->canShare($eventgallery_file, SharingChannel::Report)->allowed): ?>
                <li class="eg-share__item">
                    <a class="eg-share__target" href="<?php echo esc_url($this->url($eventgallery_imageRoute . '&layout=report')) ?>">
                        <span class="eg-share__mark eg-share__mark--quiet"><?php $this->showIcon('flag'); ?></span>
                        <span class="eg-share__name"><?php echo esc_html($this->t('COM_EVENTGALLERY_MESSAGES_REPORT_SHARING_BUTTON_TITLE')) ?></span>
                    </a>
                </li>
            <?php ENDIF ?>
        </ul>
    </div>
</div>
