<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

use Svenbluege\Component\Eventgallery\Site\Library\Configuration\Main;
use Svenbluege\Component\Eventgallery\Site\Library\ContentTag\TagContext;
use Svenbluege\Component\Eventgallery\Site\Library\File\File;
use Svenbluege\Eventgallery\WordPress\Addresses\PlacementRegistry;

defined('ABSPATH') || exit;

/**
 * $this of the layouts of a tag and of the snippets they show, on WordPress: the view context
 * of a tag, which the plugin shares with the Joomla component (ContentTag\TagContext), with
 * what is WordPress's - where the templates are, and which controls the plugin does not have
 * yet. On Joomla the content plugin has the twin of this class (View\ContentTagContext).
 *
 * The templates are those of the component, copied by the build (build-manifest.json): the
 * three layouts of the content plugin and the snippets they show. They are found in the folder
 * of the plugin and nowhere else - a theme cannot override one in the first version: an
 * override would have to keep the output contract, and nothing checks the file of a theme.
 *
 * The plugin gets the application slice by slice. What it lacks, this class says, and the
 * templates ask before they show a control (offers()): no upload. The snippets of
 * those controls are not in the plugin.
 */
final class TagView extends TagContext
{
    /** The folder of the layouts of a tag - event, image, locked - below the folder of the plugin. */
    public const LAYOUTS = 'app/tmpl/tags';

    /** The folder of the snippets of the component below the folder of the plugin. */
    public const SNIPPETS = 'app/tmpl/site/snippets';

    /**
     * The controls the plugin does not have yet, by the words of the view context
     * (ViewContextInterface::CONTROLS): the frontend upload comes with its slice (7). The
     * download button came with the download address (Frontend\DownloadAddress, slice 4); what
     * it offers is the question of the access policy, which its snippet asks. The share
     * dialog came with the pages (slice 2): it
     * is offered for an event which has a page and which everybody may see (offers()); the
     * cart came with the shop (slice 3) and is offered where the site sells (offersTheCart());
     * the checkout came with slice 4 and is offered where a page holds it (offersTheCheckout()).
     * A slice which brings one takes its word out of this list and its snippet
     * into the build manifest. The last two are what Joomla brings to a form, and no slice is
     * planned for them: the password form of the plugin has no captcha in the first release -
     * the attempt limit stays - and no form token (decisions/wordpress-edition.md, the
     * decisions of slice 2); their snippets print markup of Joomla and stay with the component.
     * So does the login form of the tracking page (`loginform`): WordPress signs in on a page of
     * its own, and the page shows the links to it (trackorder/signinlinks) instead.
     */
    public const NOT_YET = ['upload', 'captcha', 'formtoken', 'loginform'];

    /**
     * The folder name of the event of the tag which is being rendered (Tags::render()): the
     * page of an event is offered where a page of the site shows that event.
     */
    public static string $event = '';

    /**
     * `eventpage` - the link of the locked placeholder to the page of the event, where a
     * visitor enters the password or signs in - is offered where the event has a page: an
     * address below a placement of the site (Tags::hasAPage()).
     *
     * `sharing` - the share button of a thumbnail, which the lightbox of the tag shows as
     * well - is offered where the plugin can keep its promise: the event has a page, below
     * which the shared link leads, and everybody may see it (Tags::shares()). A tag without a
     * single event asks this for the event of the image it renders ($this->entry).
     *
     * `cart` - the cart button and the tick of a thumbnail, which the lightbox of the tag shows
     * as well - is offered where the tag sells: the site has its cart on and the tag asks for it
     * (`use_cart="1"`, which the renderer of the tags writes into the configuration of the tag
     * only on a site with the cart on, ContentTag\TagRenderer). Whether the visitor may buy an
     * image of the event is the question of the access policy, which the snippet asks.
     */
    public function offers(string $control): bool
    {
        if ($control === 'cart') {
            return self::offersTheCart($this->config);
        }
        if ($control === 'checkout') {
            return self::offersTheCheckout();
        }
        if ($control === 'eventpage') {
            return Tags::hasAPage(self::$event);
        }
        if ($control === 'sharing') {
            // a tag without a single event - the latest images - asks for the event of the image
            $entry = $this->entry ?? null;

            return Tags::shares(self::$event !== '' || !$entry instanceof File ? self::$event : (string) $entry->getFolderName());
        }

        return !\in_array($control, self::NOT_YET, true);
    }

    /**
     * Whether a page or a tag with this configuration sells: the option `use_cart` - of the site,
     * and for a tag the attribute of the tag on top. The page and the tags of the plugin ask it
     * for the control `cart` (offers()), and the page hands the scripts the addresses of the cart
     * where the site has it on (Assets). It never depends on the visitor: a page which a cache
     * keeps is the same for everybody (decisions/wordpress-edition.md, D17) - what a visitor has
     * in the cart, the script of the mini cart asks the route for after the page has loaded.
     */
    public static function offersTheCart(Main $config): bool
    {
        return $config->getCart()->doUseCart();
    }

    /**
     * Whether a page goes on to the checkout - the button *Continue to Checkout* of the cart
     * page: where a published page of the site holds `[eventgallery-checkout]`
     * (CheckoutDisplay). A site without one has no address for the checkout, and the button
     * would lead nowhere.
     */
    public static function offersTheCheckout(): bool
    {
        return PlacementRegistry::firstOf('checkout') > 0;
    }

    protected function layoutPath(string $layout): string
    {
        return \dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::LAYOUTS . '/' . $layout . '.php';
    }

    protected function snippetPaths(): array
    {
        return [\dirname(EVENTGALLERY_PLUGIN_FILE) . '/' . self::SNIPPETS];
    }
}
