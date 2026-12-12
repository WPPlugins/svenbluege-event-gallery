=== Sven Bluege Event Gallery - Photo Gallery & Shop ===
Contributors: sbluege
Tags: photo gallery, sell photos, photography, image gallery, lightbox
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3.0
Stable tag: 7.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Galleries of your event photos from folders on your server, with a lightbox, protected events and a shop to sell photos built in.

== Description ==

Event Gallery shows the photos of an event - a wedding, a school day, a race - as galleries on your own website and sells them from there: prints, with a cart, a checkout and orders, without a commission. It has been a gallery and image shop for Joomla for many years; this is its edition for WordPress.

* **Events from folders.** An event is a folder of images below `wp-content/uploads/eventgallery/`. Upload images to an event in the dashboard, or copy folders there by SFTP and let *Sync Database* read them. Event Gallery makes the thumbnails itself and never changes your files.
* **Galleries on your pages.** Shortcodes and blocks show an event, a single image, a list of events, your categories and an event access page. Thumbnails, image list, grid, tiles, squares or a slider; a lightbox; a page for every image.
* **Protected events.** A password or user roles per event, one access page for all passwords, and images which Event Gallery sends only to who may see them.
* **A shop.** Formats with prices and scale prices, format groups and format sets, a cart, a checkout with payment and shipping methods and surcharges, orders with their statuses and mails.
* **Search engines.** Every event and image has its own address, in the sitemap of WordPress, Yoast SEO or Rank Math.

= Event Gallery Extended =

Event Gallery Extended is the paid edition. It replaces this plugin and keeps your events, orders and settings. This is what each edition has:

**In this plugin and in Extended**

* Galleries: gallery and list layouts, lightbox, sharing, categories and tags, watermarks
* Private galleries: a password or user roles
* Upload in the dashboard, SFTP and sync
* Cart and checkout: formats, quantity prices, promotions, shipping methods, surcharges
* Orders: order mails, order tracking, sales statistics, GDPR tools
* Payment you settle yourself: cash on pickup, cash on delivery, bank transfer

**Only in Extended**

* Videos in your events
* Amazon S3 and S3-compatible storage
* Flickr albums
* Google Photos: shared albums
* The block _Latest images_
* Design page: presets, sliders and a preview, instead of CSS
* Import / Export of a whole site with two commands, also from Joomla
* Online payment with PayPal Checkout and Stripe
* Sell downloads, delivered as soon as the order is paid
* The block _Cart_
* Previews of the next versions

[Compare the editions on svenbluege.de](https://www.svenbluege.de/wordpress-event-gallery#compare).

= The dashboard =

*Event Gallery* in the dashboard has an overview with the counters and links to every screen:

* the events, with the form of an event (name, texts per language, category, tags, password, user roles, format set, watermark) and the upload of images;
* the images of an event, with an inline editor and their order;
* the options, the watermarks, the categories and tags;
* the tools: *Sync Database*, the *Thumbnail Creator* and *Clear Cache*;
* the shop: formats, format groups, format sets, payment methods, shipping methods, surcharges, promotions, order statuses, orders and email templates, and the cart, checkout and orders pages it makes for you;
* the *Sales Statistics*, the *Download Log* and the *Image Reports* of your visitors;
* the GDPR page, and the *System Check*, which tells you whether your site has everything the plugin needs.

= Shortcodes and blocks =

* `[eventgallery event="summer-party"]` - the images of an event. `mode` sets the layout (`thumbnails`, `imagelist`, `grid`, `tiles`, `square`, `hidden`, `link`, or `page`: the page it stands on becomes the page of the event).
* `[eventgallery-image event="summer-party" file="cake.jpg"]` - one image in a line of text.
* `[eventgallery-events]` - the list of your events; every event gets its page below it.
* `[eventgallery-categories]` - your categories with their events.
* `[eventgallery-access]` - one form for the passwords of all events.
* `[eventgallery-cart]`, `[eventgallery-checkout]`, `[eventgallery-orders]` - the pages of the shop.

The blocks *Event*, *Image*, *Events*, *Categories* and *Event Access* are the same as blocks, with their settings in the sidebar. The questions below explain each one.

= WP-CLI =

The main tasks also work on the command line, for hosts and scripts: `wp eventgallery sync`, `events`, `thumbnails`, `event update`, `option`, `page create`, `order list|get|status`, `status`, `tables` and `log`. `wp help eventgallery` lists them.

== External services ==

Event Gallery sends no data home, talks to no outside service and loads no script, font or style from another site. What leads out:

* **Share links.** When you switch sharing on, the share dialog of an image has links to Facebook, X, LinkedIn and Pinterest. Only when a visitor follows such a link does the browser of the visitor open that network, with the address of the image page. Terms and privacy: Facebook (https://www.facebook.com/terms.php, https://www.facebook.com/privacy/policy/), X (https://x.com/tos, https://x.com/privacy), LinkedIn (https://www.linkedin.com/legal/user-agreement, https://www.linkedin.com/legal/privacy-policy), Pinterest (https://policy.pinterest.com/terms-of-service, https://policy.pinterest.com/privacy-policy).
* **Links of the author.** The plugin holds links to the manual, the support and the comparison of the editions at www.svenbluege.de, and code and texts of the Joomla edition with links to www.flickr.com, www.youtube.com and eepurl.com, which this plugin does not show. Nothing is sent unless you follow a link.
* **Mail.** Order mails, *Send image* and *Report* go out through the mail of your own site.
* **Captcha.** If you install Simple Cloudflare Turnstile or hCaptcha for WP, that plugin talks to its own service for the three forms of visitors. Event Gallery only asks the plugin and sends nothing itself.

== Source code and build ==

The scripts and stylesheets in `media/dist/` are minified. Their sources are in `media/` of the plugin, with `package.json` and the webpack configuration. `media/BUILD.md` says how to build them again: `npm install`, then `npm run build:wordpress`. The bundled PHP libraries are in `vendor-prefixed/`, each with its licence.

== Installation ==

1. Upload the plugin through *Plugins - Add New - Upload Plugin*, or unpack it into `wp-content/plugins`.
2. Activate *Sven Bluege Event Gallery - Photo Gallery & Shop*.
3. Open *Event Gallery* in the dashboard. The *System Check* says whether the site has everything the plugin needs.
4. Create an event: upload images in the dashboard, or put a folder of images into `wp-content/uploads/eventgallery/` and run *Sync Database*. Publish the event.
5. Write `[eventgallery event="..."]` with the name of the folder into a page, or use the block *Event Gallery: Event*.

== Frequently Asked Questions ==

= What does Event Gallery need? =

WordPress 7.0 or later, PHP 8.3.0 or later with the extensions gd, exif, fileinfo, mbstring, zip and curl, and MySQL or MariaDB.

= How does a folder become an event? =

Put a folder into `wp-content/uploads/eventgallery/` and your images into it, then run *Sync Database* in the dashboard or `wp eventgallery sync --publish`. It makes an event of every new folder, reads the images and makes the thumbnails. Run it again after you added, replaced or removed images; it never deletes or changes a file in your folders. `--prune` removes an event whose folder is gone.

A folder and an image keep their names, also with spaces, umlauts and other scripts. A name with a backslash, a colon, two dots in a row, `<`, `>` or an entity is skipped, and the log says why. A day in a folder name (`2026-06-06_summer-party`) is the date of the event. JPEG, PNG, GIF and WebP are read; videos and other files are skipped.

= Who can load an image? =

Event Gallery sends every thumbnail itself and checks first whether the event is published and whether the visitor may see it. *Thumbnails as files* (`use_precalculated_thumbnails_for_local_files`) lets your web server send the thumbnail files instead: faster, but anybody who knows an address can load it, also of an event with a password.

The sync puts `.htaccess` and `web.config` into the folders, so that the web server hands out no original image. **nginx reads neither file**: ask your host, or deny the folders in the `server` block:

`location ~* /wp-content/uploads/eventgallery(_generated)?/.+\.(jpe?g|png|gif|webp)$ { deny all; }`

The *System Check* asks your site for an image and a thumbnail and tells you whether they came back.

= Which attributes do the shortcodes take? =

`[eventgallery]`: `event` (the folder name), `mode`, `linkmode` (`lightbox`, `link`), `max_images` (5; `0` for all), `offset`, `thumb_width` (50), `image_ratio` (`1:1`, `4:3`, `none`, ...), `use_slider`, `slider_rows`, `slider_autoplay`, `use_cart`, and `attr` (`displayname`, `text`) to print the name or the text of the event. With `mode="page"`: `event_layout` (`imagelist`, `grid`, `tiles`, `square`, `pageable`, `ajaxpaging`), `use_event_paging` and `max_images_per_page`.

`[eventgallery-image]`: `event`, `file`, `thumb_width`, `attr` (`figure`, `title`, `caption`, `id`), `mode` (`raw`, `lightbox`, `link`), `crop`, `cssclass`.

`[eventgallery-categories]`: `category` (its slugs from the top, `landscapes/islands`), `categories_layout="textlinks"`, `show_items_per_category_count`, and the attributes of `[eventgallery-events]`.

When something is wrong with a shortcode, a note in its place says what to do. Only people who can edit the page see it.

= How do I use the blocks? =

Type "Event Gallery" into the inserter of the block editor. *Event* is `[eventgallery]`: choose the event, and set *This block is* to *The page of the event* to make its page the page of that event. *Image* is one image, *Events* the list of your events, *Categories* your categories, *Event Access* the password form. Editors and administrators choose an event from a list; an author types its folder name. Use *Events*, *Categories* and a page of an event once, on a published page.

= Where does an event get its page? =

Below a page which lists your events - `[eventgallery-events]`, or `wp eventgallery page create` makes one - at an address like `/galleries/event/summer-party/`, and every image at `/galleries/event/summer-party/image/cake-jpg/`. A page with the block or shortcode in page mode is the page of its event.

= How do passwords and user roles work? =

An event with a password shows a form in place of its images. A visitor who enters the password sees the event until the browser is closed. Ten wrong passwords from one address lock the form for an hour. An event for user roles sends a visitor who is not signed in to your login. The event access page, `[eventgallery-access]`, takes a password and leads to its event; hand out its address with the password.

Real protection exists only for images Event Gallery sends itself; see *Who can load an image?*.

= Does Event Gallery work with a page cache? =

Yes. A list of events and the pages of a public event may be cached. A page of an event with a password or for user roles never is: Event Gallery sends the headers which say so and defines `DONOTCACHEPAGE`, which WP Super Cache, W3 Total Cache, Cache Enabler and other page caches obey. Empty the cache after you change who may see an event.

= Can visitors buy my images? =

Yes. Create the cart, checkout and orders pages from the overview (or `wp eventgallery page create cart`, `checkout`, `orders`). Set your formats, their prices and scale prices, the format sets of your events, and the payment and shipping methods in the dashboard. The bar at the bottom of a gallery switches the buy mode on; a visitor selects images, chooses a format, adds them to the cart and checks out with an address. The order mail and the orders page follow. This edition sells prints with the standard methods (cash on pickup, cash on delivery, mail). Promotion codes work in the cart; you make the promotions in the dashboard.

When a member checks out, Event Gallery keeps the addresses of the member for the next order in the user meta. The *Export Personal Data* and *Erase Personal Data* tools of WordPress include Event Gallery.

= Does Event Gallery work with Yoast SEO and Rank Math? =

Yes. The page of an event tells Yoast SEO and Rank Math its title, description, address and picture, and your public events are in their sitemaps or in the sitemap of WordPress.

= Does Event Gallery work with a captcha plugin? =

Yes. Simple Cloudflare Turnstile and hCaptcha for WP protect *Send image*, *Report* and the form which tracks an order, once you saved their keys. A visitor who does not solve the captcha sends nothing, and the try does not count against the limit. Other captcha plugins can use the filters `eventgallery_captcha_markup` and `eventgallery_captcha_verify`.

= Can visitors share an image? =

Yes, once you switch it on in the options: a share button on the thumbnails, in the lightbox and on the page of an image opens a dialog with the link and the networks you chose. Nothing of a network is loaded before a visitor follows a link (see *External services*). *Send image* mails the picture to an address the visitor types, *Report* sends you the message of the visitor; each is limited per address and hour. An event with a password or for user roles cannot be shared.

= How do I set what an event is from the command line? =

`wp eventgallery event update <folder> [--name=<name>] [--text=<text>] [--text-file=<file>] [--language=<tag>] [--password=<password>] [--groups=<groups>] [--date=<date>] [--publish] [--unpublish] [--format=<format>]`

Only what you name is changed. `--no-password`, `--no-groups` and `--no-date` take a value away. `wp eventgallery event get <folder>` shows the event.

= What happens when I delete the plugin? =

By default your events, images, orders and settings stay, for a later installation; only the capabilities of the user roles go. To remove all data of Event Gallery with the plugin, set *Delete all data when the plugin is deleted* in the options before you delete it. The folders of your events with your images in the upload folder always stay.

= What does Event Gallery not do yet? =

It shows no events whose images are on Flickr or on a shared page, and puts no galleries into the feed of the site.

= Whose code does Event Gallery contain? =

The script and the stylesheet of the galleries hold code of other open source projects, and the icons draw from open icon sets. The file `media/dist/THIRD-PARTY-NOTICES.txt` in the folder of the plugin names each of them with its licence.

== Screenshots ==

1. The gallery of an event on a page of your site, with the bar which starts the selection of images for sale.
2. The lightbox with the arrows, the slideshow, the zoom, the cart and the data of the camera.
3. The cart with a print, its format and price, and the field for a promotion code.
4. The checkout with the payment method, the shipping method and the address.
5. A page of your site with the events of a category.
6. The form of an event in the dashboard.

== Changelog ==

= 7.0.0 =
* The first release on WordPress.org: events from folders with upload and sync in the dashboard, galleries as shortcodes and blocks, protected events, the shop with cart, checkout and orders, and the screens of the dashboard.
