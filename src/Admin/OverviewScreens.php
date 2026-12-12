<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Component\Eventgallery\Administrator\Library\Overview\OverviewCleanup;
use Svenbluege\Component\Eventgallery\Administrator\Library\Overview\OverviewGroups;
use Svenbluege\Component\Eventgallery\Administrator\Library\Overview\OverviewStatistics;
use Svenbluege\Component\Eventgallery\Administrator\Library\Overview\OverviewToolbars;
use Svenbluege\Component\Eventgallery\Administrator\Library\SystemCheck\SystemCheckToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Eventgallery\WordPress\Rest\AdminRoutes;

defined('ABSPATH') || exit;

/**
 * What the views of the overview and of the system check hand their templates on WordPress -
 * what View\Eventgallery\HtmlView and View\Systemcheck\HtmlView of the component hand them on
 * Joomla (concepts/backend-overview.md, concepts/system-check.md):
 *
 * - the overview: the counters, the groups with the items the plugin offers (BackendView::offers()),
 *   the address of the counter of the missing thumbnails - the route of the REST API with the nonce
 *   of the REST API in the address, as Joomla writes its token into the address -, the two
 *   clean-ups of the statistics as tasks which a form posts with the nonce of the overview (Joomla
 *   links them with the token in the address), the alert of a missing Download ID in the paid
 *   plugin (Admin\LicenceScreens), the banner of Extended in the free plugin (Admin\ExtendedOffer)
 *   and no content plugin;
 * - the system check: the report of Admin\SystemCheck, with Copy for support and the help.
 *
 * The overview runs three tasks (Admin\Screens, after the checks of the dispatcher): the two
 * clean-ups, the deletes of Library\Overview\OverviewCleanup as on Joomla, and `createpages`, which
 * makes the cart, checkout and orders pages the site lacks (Admin\ShopPages). The card "Shop
 * pages" lists them while the shop is on, a page is missing and the user may change the options.
 */
final class OverviewScreens
{
    public static function overview(BackendView $view): void
    {
        $view->statistics = (new OverviewStatistics())->all();
        $view->groups = OverviewGroups::groups([$view, 'offers']);
        $view->group = [];
        // the free plugin: the banner with what the paid plugin adds on WordPress (Admin\ExtendedOffer)
        $view->showExtendedOffer = ExtendedOffer::shown();
        $view->extendedBenefits = ExtendedOffer::BENEFITS;
        $view->contentPlugin = ['state' => 'missing', 'id' => null];
        $view->version = EVENTGALLERY_VERSION . ' (build ' . EVENTGALLERY_VERSION_SHORTSHA . ')';
        // the paid plugin: the Download ID which is missing, with the link to its licence page
        $view->downloadIdAlert = class_exists(LicenceScreens::class) ? LicenceScreens::alert() : null;
        $view->missingThumbnailsUrl = add_query_arg('_wpnonce', wp_create_nonce('wp_rest'), AdminRoutes::address('/thumbnails/missing'));
        $view->cleanupUrls = [];
        $view->cleanupTasks = ['files' => 'eventgallery.removeoldfiles', 'carts' => 'eventgallery.removeoldcarts'];
        // the card stands only for who can act on it: the shop is on, a page is missing, and the user may change the options
        $view->shopPages = Main::getInstance()->getCart()->doUseCart() && OptionsScreen::may() ? ShopPages::missing() : [];
        $view->eventsPreviewUrl = '';
        $view->extendedCompareUrl = ExtendedOffer::COMPARE_URL;
        $view->setToolbar(OverviewToolbars::overview('COM_EVENTGALLERY'));
    }

    /**
     * The task `eventgallery.removeoldfiles`: deletes the image rows whose event folder is gone.
     *
     * @return array{0: string, 1: int} the note and the number of rows it deleted
     */
    public static function removeOldFiles(): array
    {
        return ['filesremoved', (new OverviewCleanup())->removeOrphanedFiles()];
    }

    /**
     * The task `eventgallery.removeoldcarts`: deletes the old carts and the line items of nothing.
     *
     * @return array{0: string, 1: int} the note and the number of carts it deleted
     */
    public static function removeOldCarts(): array
    {
        return ['cartsremoved', (new OverviewCleanup())->removeOldCarts()];
    }

    /**
     * The task `eventgallery.createpages`: makes the pages of the shop the site lacks - cart,
     * checkout, orders - with the titles of the language of the backend. A page which exists is
     * left alone (Admin\ShopPages). It changes the site, so it needs the right to change the
     * options (`core.options`), as the card does.
     *
     * @return array{0: string, 1: int} the note (`pagescreated`, `pagesfailed` or `nooptions`) and the number of pages it made
     */
    public static function createPages(): array
    {
        if (!OptionsScreen::may()) {
            return ['nooptions', 0];
        }

        $translator = Container::translator();
        $made = 0;
        foreach (ShopPages::missing() as $kind) {
            $id = ShopPages::create(ShopPages::SHORTCODES[$kind], $translator->t(ShopPages::TITLE_KEYS[$kind]));
            $made += is_wp_error($id) ? 0 : 1;
        }

        // a page which could not be made leaves its kind missing: no success note then
        return [ShopPages::missing() === [] ? 'pagescreated' : 'pagesfailed', $made];
    }

    public static function systemCheck(BackendView $view): void
    {
        $view->report = SystemCheck::report();
        $view->setToolbar(SystemCheckToolbars::systemCheck(null, false, Container::translator()->t('COM_EVENTGALLERY_HELP_URL') . '/system-check'));
    }
}
