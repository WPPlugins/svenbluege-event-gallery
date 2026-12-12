/**
 * The editor of the blocks of Event Gallery: eventgallery/events, eventgallery/categories,
 * eventgallery/event, eventgallery/image and eventgallery/access.
 *
 * What a block is - its title, its attributes with their kinds and defaults, what the editor
 * supports - is registered by PHP from its block.json (src/Frontend/Blocks.php) and reaches the
 * editor with the page; this script adds what only a script can: the settings of a block in
 * the sidebar, in words, and its preview. The server renders the preview, with the code which
 * renders the page (the component ServerSideRender of WordPress), so the editor shows what the
 * page will show to the person who edits it.
 *
 * Plain JavaScript on the globals WordPress loads for the handles this script depends on
 * (wp.blocks, wp.element, wp.blockEditor, wp.components, wp.serverSideRender, wp.apiFetch,
 * wp.i18n, wp.hooks, wp.data): no build step, no JSX, nothing compiled - this file is its own
 * source. Its texts go through wp.i18n with the text domain of the plugin.
 */
(function (wp) {
    'use strict';

    var el = wp.element.createElement;
    var useState = wp.element.useState;
    var useEffect = wp.element.useEffect;
    var __ = wp.i18n.__;
    var components = wp.components;

    var EVENTS = 'eventgallery/events';
    var CATEGORIES = 'eventgallery/categories';
    var EVENT = 'eventgallery/event';
    var IMAGE = 'eventgallery/image';
    var ACCESS = 'eventgallery/access';

    // ---- the words of the choices -------------------------------------------------------------

    /** An option of the list which is left to the settings of the site. */
    var AS_THE_SITE = { value: '', label: __('Default (from Settings)', 'svenbluege-event-gallery') };

    /** The three states of a switch of the list: not set, yes, no. */
    var SITE_YES_NO = [
        AS_THE_SITE,
        { value: '1', label: __('Yes', 'svenbluege-event-gallery') },
        { value: '0', label: __('No', 'svenbluege-event-gallery') }
    ];

    /** The block of an event is the page of the event: no gallery in a text. */
    function isThePage(attributes) {
        return attributes.mode === 'page';
    }

    function onlyAsAGallery(attributes) {
        return !isThePage(attributes);
    }

    function onlyWithImages(attributes) {
        return onlyAsAGallery(attributes) && attributes.attr === 'images';
    }

    function onlyAsThumbnails(attributes) {
        return onlyWithImages(attributes) && attributes.mode === 'thumbnails';
    }

    function onlyAsImageList(attributes) {
        return onlyWithImages(attributes) && attributes.mode === 'imagelist';
    }

    function onlyWhereASliderFits(attributes) {
        return onlyWithImages(attributes) && ['thumbnails', 'grid', 'square'].indexOf(attributes.mode) !== -1;
    }

    function onlyInASlider(attributes) {
        return onlyWhereASliderFits(attributes) && !!attributes.use_slider;
    }

    function onlyAnImage(attributes) {
        return attributes.attr === 'image' || attributes.attr === 'figure';
    }

    // ---- the settings of each block: panels of fields, in the order of the sidebar --------------
    //
    // A field: the name of the attribute, the kind of control, its label and its help, the
    // options of a select, the smallest number, and when it is shown.

    var SETTINGS = {};

    /** The layout of the page of an event: of the list, of the categories, and of the block which is the page. */
    var EVENT_LAYOUT = {
        name: 'event_layout',
        kind: 'layout',
        label: __('Layout of the images', 'svenbluege-event-gallery'),
        help: __('How the page of an event shows its images.', 'svenbluege-event-gallery'),
        options: [
            AS_THE_SITE,
            { value: 'imagelist', label: __('Image list', 'svenbluege-event-gallery') },
            { value: 'grid', label: __('Grid', 'svenbluege-event-gallery') },
            { value: 'tiles', label: __('Tiles', 'svenbluege-event-gallery') },
            { value: 'square', label: __('Squares', 'svenbluege-event-gallery') },
            { value: 'pageable', label: __('Image list with image pages', 'svenbluege-event-gallery') },
            { value: 'ajaxpaging', label: __('Large image with thumbnails', 'svenbluege-event-gallery') }
        ],
        pictures: { imagelist: 'imagelist', grid: 'grid', tiles: 'masonry', square: 'squares', pageable: 'pageable', ajaxpaging: 'ajax' }
    };

    SETTINGS[EVENTS] = [
        {
            title: __('The list', 'svenbluege-event-gallery'),
            fields: [
                {
                    name: 'events_layout',
                    kind: 'layout',
                    label: __('Layout', 'svenbluege-event-gallery'),
                    help: __('How the events are shown.', 'svenbluege-event-gallery'),
                    options: [
                        AS_THE_SITE,
                        { value: 'default', label: __('Squares', 'svenbluege-event-gallery') },
                        { value: 'tiles', label: __('Cards', 'svenbluege-event-gallery') },
                        { value: 'list', label: __('Text list', 'svenbluege-event-gallery') },
                        { value: 'imagelist', label: __('Image list', 'svenbluege-event-gallery') }
                    ],
                    pictures: { default: 'overlay', tiles: 'cards', list: 'textcards', imagelist: 'imagelist' }
                },
                {
                    name: 'sort_events_by',
                    kind: 'select',
                    label: __('Order', 'svenbluege-event-gallery'),
                    help: __('Which event comes first.', 'svenbluege-event-gallery'),
                    options: [
                        AS_THE_SITE,
                        { value: 'ordering', label: __('The order of the events', 'svenbluege-event-gallery') },
                        { value: 'date_desc', label: __('Date, newest first', 'svenbluege-event-gallery') },
                        { value: 'date_asc', label: __('Date, oldest first', 'svenbluege-event-gallery') },
                        { value: 'name_asc', label: __('Name, A to Z', 'svenbluege-event-gallery') },
                        { value: 'name_desc', label: __('Name, Z to A', 'svenbluege-event-gallery') }
                    ]
                },
                {
                    name: 'max_events_per_page',
                    kind: 'number',
                    min: 0,
                    label: __('Events per page', 'svenbluege-event-gallery'),
                    help: __('More events get a second page. 0 shows all events on one page; empty is the setting of the site.', 'svenbluege-event-gallery')
                },
                {
                    name: 'greetings',
                    kind: 'textarea',
                    label: __('Intro text', 'svenbluege-event-gallery'),
                    help: __('A text above the list.', 'svenbluege-event-gallery')
                }
            ]
        },
        {
            title: __('What a card shows', 'svenbluege-event-gallery'),
            fields: [
                { name: 'show_date', kind: 'select', options: SITE_YES_NO, label: __('Show the date', 'svenbluege-event-gallery') },
                { name: 'show_text', kind: 'select', options: SITE_YES_NO, label: __('Show the text', 'svenbluege-event-gallery') },
                { name: 'show_imagecount', kind: 'select', options: SITE_YES_NO, label: __('Show the number of images', 'svenbluege-event-gallery') },
                { name: 'show_eventhits', kind: 'select', options: SITE_YES_NO, label: __('Show the number of visits', 'svenbluege-event-gallery') },
                {
                    name: 'hide_mainimage_for_password_protected_event',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Hide the cover of an event with a password', 'svenbluege-event-gallery'),
                    help: __('Yes shows a lock in place of the cover image.', 'svenbluege-event-gallery')
                },
                {
                    name: 'hide_mainimage_for_usergroup_protected_event',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Hide the cover of an event for some users', 'svenbluege-event-gallery'),
                    help: __('Yes shows a lock in place of the cover image of an event which only some user roles may see.', 'svenbluege-event-gallery')
                }
            ]
        },
        {
            title: __('The pages of the events', 'svenbluege-event-gallery'),
            initialOpen: false,
            fields: [
                EVENT_LAYOUT,
                {
                    name: 'use_event_paging',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Cut the images into pages', 'svenbluege-event-gallery'),
                    help: __('Yes shows a part of the images and links to the next page; No shows all images of an event on one page.', 'svenbluege-event-gallery')
                },
                {
                    name: 'max_images_per_page',
                    kind: 'number',
                    min: 0,
                    label: __('Images per page', 'svenbluege-event-gallery'),
                    help: __('For an event which is cut into pages. Empty is the setting of the site.', 'svenbluege-event-gallery')
                },
                {
                    name: 'use_back_button',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Show a way back to the list', 'svenbluege-event-gallery'),
                    help: __('Yes shows a link to this list above the images of an event.', 'svenbluege-event-gallery')
                }
            ]
        },
        {
            title: __('The layout "Image list"', 'svenbluege-event-gallery'),
            initialOpen: false,
            fields: [
                {
                    name: 'events_image_list_thumbnail_height',
                    kind: 'number',
                    min: 1,
                    label: __('Height of a row', 'svenbluege-event-gallery'),
                    help: __('In pixels. Empty is the setting of the site.', 'svenbluege-event-gallery')
                },
                {
                    name: 'events_image_list_thumbnail_first_item_height',
                    kind: 'number',
                    min: 1,
                    label: __('Height of the first image', 'svenbluege-event-gallery'),
                    help: __('In rows: 2 makes the first cover two rows high. Empty is the setting of the site.', 'svenbluege-event-gallery')
                }
            ]
        }
    ];

    // the page of the categories: the category it starts at and the options of its subcategories,
    // then the options of the events of a category as the list of events has them
    SETTINGS[CATEGORIES] = [
        {
            title: __('The categories', 'svenbluege-event-gallery'),
            fields: [
                {
                    name: 'category',
                    kind: 'typed',
                    label: __('Category', 'svenbluege-event-gallery'),
                    help: __('The category the page starts at: the slugs of the categories from the top, joined by a slash, as the screen Event Gallery > Categories lists them - for example landscapes/islands. Empty starts at the top and shows all categories.', 'svenbluege-event-gallery')
                },
                {
                    name: 'categories_layout',
                    kind: 'layout',
                    label: __('Layout of the subcategories', 'svenbluege-event-gallery'),
                    help: __('How the categories below a category are shown.', 'svenbluege-event-gallery'),
                    options: [
                        AS_THE_SITE,
                        { value: 'tiles', label: __('Tiles', 'svenbluege-event-gallery') },
                        { value: 'textlinks', label: __('Text links', 'svenbluege-event-gallery') }
                    ],
                    pictures: { tiles: 'subcategories', textlinks: 'chips' }
                },
                {
                    name: 'show_category_subcategories_headline',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Show the section headlines', 'svenbluege-event-gallery'),
                    help: __('Yes shows "Subcategories" above the categories and "Galleries" above the events of a category.', 'svenbluege-event-gallery')
                },
                {
                    name: 'show_items_per_category_count',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Show the number of galleries', 'svenbluege-event-gallery'),
                    help: __('Yes shows how many events a category below has.', 'svenbluege-event-gallery')
                },
                {
                    name: 'show_items_per_category_count_recursive',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Count the galleries of the subcategories too', 'svenbluege-event-gallery'),
                    help: __('Yes counts the events of the subcategories into the number of a category.', 'svenbluege-event-gallery')
                },
                {
                    name: 'show_items_per_category_recursive',
                    kind: 'select',
                    options: SITE_YES_NO,
                    label: __('Show the galleries of the subcategories', 'svenbluege-event-gallery'),
                    help: __('Yes lists the events of the subcategories with the events of a category.', 'svenbluege-event-gallery')
                }
            ]
        }
    ].concat(SETTINGS[EVENTS].map(function (panel, index) {
        return index === 0 ? Object.assign({}, panel, { title: __('The events of a category', 'svenbluege-event-gallery') }) : panel;
    }));

    SETTINGS[EVENT] = [
        {
            title: __('The event', 'svenbluege-event-gallery'),
            fields: [
                { name: 'event', kind: 'event' },
                {
                    name: 'mode',
                    key: 'use',
                    kind: 'select',
                    label: __('This block is', 'svenbluege-event-gallery'),
                    help: __('A gallery shows some images of the event wherever you put it. The page of the event shows all of it - its name, its text, its images, and the password form of an event with a password - and makes this page the address of the event: once per page, on a published page.', 'svenbluege-event-gallery'),
                    options: [
                        { value: 'gallery', label: __('A gallery', 'svenbluege-event-gallery') },
                        { value: 'page', label: __('The page of the event', 'svenbluege-event-gallery') }
                    ],
                    read: function (attributes) { return isThePage(attributes) ? 'page' : 'gallery'; },
                    // back from the page of an event the block is the gallery it was when it was new
                    write: function (use) { return { mode: use === 'page' ? 'page' : undefined }; }
                },
                {
                    name: 'attr',
                    kind: 'select',
                    label: __('Show', 'svenbluege-event-gallery'),
                    shownIf: onlyAsAGallery,
                    help: __('The images of the event, or its name or its text.', 'svenbluege-event-gallery'),
                    options: [
                        { value: 'images', label: __('Images', 'svenbluege-event-gallery') },
                        { value: 'displayname', label: __('Name', 'svenbluege-event-gallery') },
                        { value: 'text', label: __('Text', 'svenbluege-event-gallery') }
                    ]
                },
                {
                    name: 'type',
                    kind: 'select',
                    label: __('Which text', 'svenbluege-event-gallery'),
                    shownIf: function (attributes) { return onlyAsAGallery(attributes) && attributes.attr === 'text'; },
                    options: [
                        { value: 'full', label: __('Full text', 'svenbluege-event-gallery') },
                        { value: 'intro', label: __('Intro text', 'svenbluege-event-gallery') }
                    ]
                }
            ]
        },
        {
            title: __('The images', 'svenbluege-event-gallery'),
            shownIf: onlyWithImages,
            fields: [
                {
                    name: 'mode',
                    kind: 'layout',
                    label: __('Layout', 'svenbluege-event-gallery'),
                    help: __('Simple thumbnails take the width and the aspect ratio below. "Large image with thumbnails" shows the images one by one above a strip of thumbnails. "Hidden" shows nothing, but adds the images to the lightbox which an image of the same event opens.', 'svenbluege-event-gallery'),
                    options: [
                        { value: 'thumbnails', label: __('Simple thumbnails', 'svenbluege-event-gallery') },
                        { value: 'imagelist', label: __('Image list', 'svenbluege-event-gallery') },
                        { value: 'grid', label: __('Grid', 'svenbluege-event-gallery') },
                        { value: 'tiles', label: __('Tiles', 'svenbluege-event-gallery') },
                        { value: 'square', label: __('Squares', 'svenbluege-event-gallery') },
                        { value: 'ajaxpaging', label: __('Large image with thumbnails', 'svenbluege-event-gallery') },
                        { value: 'hidden', label: __('Hidden, for the lightbox only', 'svenbluege-event-gallery') }
                    ],
                    // the pictures of the tag dialog (View\Contenttag)
                    pictures: { thumbnails: 'thumbnails', imagelist: 'imagelist', grid: 'grid', tiles: 'masonry', square: 'squares', ajaxpaging: 'ajax', hidden: 'hidden' }
                },
                {
                    // the two link modes of a tag of Joomla, the same in every layout which links its
                    // images; the large image with thumbnails opens the lightbox from its stage
                    name: 'linkmode',
                    kind: 'select',
                    label: __('When clicked', 'svenbluege-event-gallery'),
                    help: __('What a visitor gets after a click on an image. The page of the event needs a page of this site which shows the event: a list of events, or the page of the event itself.', 'svenbluege-event-gallery'),
                    shownIf: function (attributes) { return onlyWithImages(attributes) && ['hidden', 'ajaxpaging'].indexOf(attributes.mode) === -1; },
                    options: [
                        { value: 'lightbox', label: __('Open the lightbox', 'svenbluege-event-gallery') },
                        { value: 'link', label: __('Open the page of the event', 'svenbluege-event-gallery') }
                    ]
                },
                {
                    name: 'max_images',
                    kind: 'number',
                    min: 0,
                    label: __('Number of images', 'svenbluege-event-gallery'),
                    help: __('0 shows all images of the event.', 'svenbluege-event-gallery')
                },
                {
                    name: 'offset',
                    kind: 'number',
                    min: 0,
                    label: __('Images to skip', 'svenbluege-event-gallery'),
                    help: __('How many images at the start of the event are left out.', 'svenbluege-event-gallery')
                },
                {
                    name: 'thumb_width',
                    kind: 'number',
                    min: 1,
                    label: __('Width of an image', 'svenbluege-event-gallery'),
                    help: __('The width of each thumbnail in pixels.', 'svenbluege-event-gallery'),
                    shownIf: onlyAsThumbnails
                },
                {
                    name: 'image_ratio',
                    kind: 'select',
                    label: __('Aspect ratio', 'svenbluege-event-gallery'),
                    help: __('Original keeps the shape of each image; the others crop the images to the same shape.', 'svenbluege-event-gallery'),
                    shownIf: onlyAsThumbnails,
                    keepsOtherValues: true,
                    options: [
                        { value: 'none', label: __('Original', 'svenbluege-event-gallery') },
                        { value: '1:1', label: '1:1' },
                        { value: '4:3', label: '4:3' },
                        { value: '3:2', label: '3:2' },
                        { value: '16:9', label: '16:9' }
                    ]
                },
                {
                    name: 'row_height',
                    kind: 'number',
                    min: 1,
                    label: __('Height of a row', 'svenbluege-event-gallery'),
                    help: __('In pixels. Empty is the setting of the site.', 'svenbluege-event-gallery'),
                    shownIf: onlyAsImageList
                },
                {
                    name: 'first_image_rows',
                    kind: 'number',
                    min: 1,
                    label: __('Height of the first image', 'svenbluege-event-gallery'),
                    help: __('In rows: 2 makes the first image two rows high.', 'svenbluege-event-gallery'),
                    shownIf: onlyAsImageList
                },
                {
                    name: 'use_slider',
                    kind: 'toggle',
                    label: __('Show as a slider', 'svenbluege-event-gallery'),
                    help: __('The images move through slides instead of standing next to each other.', 'svenbluege-event-gallery'),
                    shownIf: onlyWhereASliderFits
                },
                {
                    name: 'slider_rows',
                    kind: 'number',
                    min: 1,
                    label: __('Rows per slide', 'svenbluege-event-gallery'),
                    shownIf: onlyInASlider
                },
                {
                    name: 'slider_autoplay',
                    kind: 'number',
                    min: 0,
                    label: __('Next slide after', 'svenbluege-event-gallery'),
                    help: __('In milliseconds; 0 waits for a visitor to move on.', 'svenbluege-event-gallery'),
                    shownIf: onlyInASlider
                },
                {
                    name: 'use_cart',
                    kind: 'toggle',
                    label: __('Cart buttons', 'svenbluege-event-gallery'),
                    help: __('Each image gets the button which puts it into the cart, where your site sells.', 'svenbluege-event-gallery'),
                    shownIf: onlyWithImages
                }
            ]
        }
    ];

    SETTINGS[EVENT].push({
        title: __('The page of the event', 'svenbluege-event-gallery'),
        shownIf: isThePage,
        fields: [
            EVENT_LAYOUT,
            {
                name: 'use_event_paging',
                kind: 'select',
                options: SITE_YES_NO,
                label: __('Cut the images into pages', 'svenbluege-event-gallery'),
                help: __('Yes shows a part of the images and links to the next page; No shows all images of an event on one page.', 'svenbluege-event-gallery')
            },
            {
                name: 'max_images_per_page',
                kind: 'number',
                min: 0,
                label: __('Images per page', 'svenbluege-event-gallery'),
                help: __('For an event which is cut into pages. Empty is the setting of the site.', 'svenbluege-event-gallery')
            },
            {
                name: 'event_image_list_thumbnail_height',
                kind: 'number',
                min: 1,
                label: __('Height of a row', 'svenbluege-event-gallery'),
                help: __('In pixels. Empty is the setting of the site.', 'svenbluege-event-gallery'),
                shownIf: function (attributes) { return isThePage(attributes) && attributes.event_layout === 'imagelist'; }
            },
            {
                name: 'event_image_list_thumbnail_first_item_height',
                kind: 'number',
                min: 1,
                label: __('Height of the first image', 'svenbluege-event-gallery'),
                help: __('In rows: 2 makes the first image two rows high. Empty is the setting of the site.', 'svenbluege-event-gallery'),
                shownIf: function (attributes) { return isThePage(attributes) && attributes.event_layout === 'imagelist'; }
            }
        ]
    });

    SETTINGS[IMAGE] = [
        {
            title: __('The image', 'svenbluege-event-gallery'),
            fields: [
                { name: 'event', kind: 'event' },
                { name: 'file', kind: 'file' },
                {
                    name: 'attr',
                    kind: 'select',
                    label: __('Show', 'svenbluege-event-gallery'),
                    options: [
                        { value: 'image', label: __('The image', 'svenbluege-event-gallery') },
                        { value: 'figure', label: __('The image with its title and caption', 'svenbluege-event-gallery') },
                        { value: 'title', label: __('Its title', 'svenbluege-event-gallery') },
                        { value: 'caption', label: __('Its caption', 'svenbluege-event-gallery') },
                        { value: 'id', label: __('Its ID', 'svenbluege-event-gallery') }
                    ]
                },
                {
                    name: 'mode',
                    kind: 'select',
                    label: __('When clicked', 'svenbluege-event-gallery'),
                    shownIf: onlyAnImage,
                    options: [
                        { value: 'lightbox', label: __('Open the lightbox', 'svenbluege-event-gallery') },
                        { value: 'link', label: __('Open the page of the event', 'svenbluege-event-gallery') },
                        { value: 'raw', label: __('Nothing: a plain image', 'svenbluege-event-gallery') }
                    ]
                },
                {
                    name: 'thumb_width',
                    kind: 'number',
                    min: 1,
                    label: __('Width', 'svenbluege-event-gallery'),
                    help: __('The width of the image in pixels.', 'svenbluege-event-gallery'),
                    shownIf: onlyAnImage
                },
                {
                    name: 'crop',
                    kind: 'toggle',
                    label: __('Crop to a square', 'svenbluege-event-gallery'),
                    shownIf: onlyAnImage
                },
                {
                    name: 'use_cart',
                    kind: 'toggle',
                    label: __('Cart button', 'svenbluege-event-gallery'),
                    help: __('The image gets the button which puts it into the cart, where your site sells.', 'svenbluege-event-gallery'),
                    shownIf: onlyAnImage
                }
            ]
        }
    ];

    SETTINGS[ACCESS] = [
        {
            title: __('The form', 'svenbluege-event-gallery'),
            fields: [
                {
                    name: 'eventaccess_instructions',
                    kind: 'textarea',
                    label: __('Instructions', 'svenbluege-event-gallery'),
                    help: __('What visitors read above the password field, for example where they got the password or whom to ask for it. Empty is a sentence of Event Gallery.', 'svenbluege-event-gallery')
                }
            ]
        }
    ];

    /** What a block cannot be rendered without, in the order it is chosen. */
    var NEEDED = {};
    NEEDED[EVENTS] = [];
    NEEDED[CATEGORIES] = [];
    NEEDED[EVENT] = ['event'];
    NEEDED[IMAGE] = ['event', 'file'];
    NEEDED[ACCESS] = [];

    // ---- what the site has: its events, and the images of an event ------------------------------
    //
    // Asked once per editor (the events) and once per event (its images). null while the
    // answer is on its way, false when the site did not answer - the field is then a text
    // field, in which the folder name or the file name is typed.
    //
    // The list of the events is for who may edit the posts of others: an editor, an
    // administrator (Rest\EventsRoute of the plugin). The page says whether its user is one
    // (window.eventgalleryBlocks.listsEvents, written by Frontend\Blocks); where he is not,
    // the list is not asked for - a refused request is an error in the console - and the
    // event is a folder name he types.

    var LISTS_EVENTS = !window.eventgalleryBlocks || window.eventgalleryBlocks.listsEvents !== false;

    var requests = {};

    function ask(path) {
        if (!requests[path]) {
            requests[path] = wp.apiFetch({ path: path }).then(
                function (list) { return Array.isArray(list) ? list : false; },
                function () { delete requests[path]; return false; }
            );
        }
        return requests[path];
    }

    function useList(path) {
        var state = useState(null);
        useEffect(function () {
            var alive = true;
            state[1](null);
            if (path) {
                ask(path).then(function (list) { if (alive) { state[1](list); } });
            }
            return function () { alive = false; };
        }, [path]);
        return state[0];
    }

    // ---- a name which the comment of a block carries as a number ----------------------------------
    //
    // A folder name is a text, also where it is nothing but digits: `2024`, the id of an album
    // on Flickr. The editor writes it into the comment of a block as one, {"event":"2024"}. A
    // script or a person may write the number, {"event":2024}: the server shows such a block
    // (Frontend\Blocks), and WordPress hands the editor no value of another kind than the
    // block declares - the block came up without its event, and was written without it by the
    // next save. So the editor reads a whole number where a block takes a text of any words as
    // the text of its digits, as the server does.
    //
    // A browser holds a whole number exactly up to 2^53, sixteen digits; the id of an album
    // has seventeen, and has lost its last digits when a script first sees it. So the digits
    // are taken as they were written: from the text the editor read its blocks from - the
    // content of the post -, where the number stands in the comment of the block. Where that
    // text is not at hand (a block which was pasted, an editor without a post) a number a
    // browser holds exactly is its digits; a longer one cannot be read at all: the block says
    // so, asks for its event again, and the post cannot be saved until it has one - saved as
    // it is, the block would lose its event, or name another one.
    //
    // The editor reads the blocks of a post before it says which post it edits: the first
    // time the blocks are read, the content is not to be found yet. A number is kept as one
    // which waits (PENDING) then, and read when its block is shown - by a change which is none
    // for the post: nothing waits to be saved because a page was opened.

    /** What stands in front of a number the editor could not read. No folder name holds a control character. */
    var UNREADABLE = '\u0001';

    /** What stands in front of a number which waits for the content of its post. */
    var PENDING = '\u0002';

    /** The largest whole number the server reads: beyond it a number of a comment is no name there (PHP_INT_MAX). */
    var LARGEST = '9223372036854775807';

    function isUnreadable(value) {
        return typeof value === 'string' && value.charAt(0) === UNREADABLE;
    }

    function isPending(value) {
        return typeof value === 'string' && value.charAt(0) === PENDING;
    }

    /** Whether an attribute names nothing the block could show: no value, or a number which is not read (yet). */
    function namesNothing(value) {
        return !value || isUnreadable(value) || isPending(value);
    }

    /**
     * The texts the editor reads its blocks from: the content of the post as it is edited and
     * as it is stored. null while the editor has not said which post it edits.
     */
    function textsOfTheEditor() {
        var texts = null;
        try {
            var editor = wp.data.select('core/editor');
            var type = editor && editor.getCurrentPostType && editor.getCurrentPostType();
            var id = editor && editor.getCurrentPostId && editor.getCurrentPostId();
            if (type && id) {
                texts = [];
                [wp.data.select('core').getEditedEntityRecord('postType', type, id), editor.getCurrentPost()].forEach(function (record) {
                    var content = record && record.content;
                    if (typeof content === 'string') {
                        texts.push(content);
                    } else if (content && typeof content.raw === 'string') {
                        texts.push(content.raw);
                    }
                });
            }
        } catch (none) {
            // an editor without a post: the widgets, a block which is parsed before the post is there
        }
        return texts;
    }

    /** Whether a text of digits is a whole number the server reads as one. */
    function isReadByTheServer(digits) {
        var plain = digits.replace(/^-?0*(?=[0-9])/, '');
        return plain.length < LARGEST.length || (plain.length === LARGEST.length && plain <= LARGEST);
    }

    /**
     * The text of a number a comment carries for an attribute which takes a text.
     *
     * @param {string} block     the name of the block
     * @param {string} attribute the name of the attribute
     * @param {number} value     the number as the browser read it: a whole number, maybe not the one which was written
     * @param {boolean} mayWait  whether the answer may be "not yet": the block is not shown yet
     * @returns {string} the digits as they were written; '' for a number which is no name (`1e5`,
     *   `2024.0`, one beyond what the server reads); behind UNREADABLE the number as the
     *   browser holds it, where the digits cannot be told; and behind PENDING the same, where
     *   the editor does not hold the content of its post yet and the answer may wait
     */
    function textOfTheNumber(block, attribute, value, mayWait) {
        var written = [];
        var otherwise = false;
        var texts = textsOfTheEditor();
        if (texts === null && mayWait) {
            return PENDING + String(value);
        }
        (texts || []).forEach(function (text) {
            var comment = new RegExp('<!--\\s+wp:' + block.replace('/', '\\/') + '\\s+(\\{[\\s\\S]*?\\})\\s+\\/?-->', 'g');
            var number = new RegExp('"' + attribute + '"\\s*:\\s*(-?[0-9][0-9.eE+-]*)', 'g');
            var found;
            var token;
            while ((found = comment.exec(text)) !== null) {
                number.lastIndex = 0;
                while ((token = number.exec(found[1])) !== null) {
                    if (Number(token[1]) !== value) {
                        continue;
                    }
                    if (!/^-?[0-9]+$/.test(token[1])) {
                        // a fraction or an exponent: no name for the server either
                        otherwise = true;
                    } else if (written.indexOf(token[1]) === -1) {
                        written.push(token[1]);
                    }
                }
            }
        });

        if (written.length === 1) {
            return isReadByTheServer(written[0]) ? written[0] : '';
        }
        if (written.length === 0 && otherwise) {
            return '';
        }
        if (written.length === 0 && Number.isSafeInteger(value)) {
            // the text is not at hand; the browser holds this number exactly
            return String(value);
        }
        // two numbers of the text which a browser cannot tell apart, or a long one whose text is not at hand
        return UNREADABLE + String(value);
    }

    wp.hooks.addFilter('blocks.getBlockAttributes', 'eventgallery/names-written-as-numbers', function (attributes, type, innerHTML, written) {
        if (!type || [EVENTS, CATEGORIES, EVENT, IMAGE, ACCESS].indexOf(type.name) === -1 || !written) {
            return attributes;
        }
        var read = null;
        Object.keys(written).forEach(function (name) {
            var kind = type.attributes && type.attributes[name];
            var value = written[name];
            // a text of any words, as Frontend\Blocks reads it: not an attribute which takes a few words
            if (!kind || kind.type !== 'string' || kind.enum || typeof value !== 'number' || !isFinite(value) || Math.floor(value) !== value) {
                return;
            }
            var text = textOfTheNumber(type.name, name, value, true);
            if (text !== '') {
                read = read || Object.assign({}, attributes);
                read[name] = text;
            }
        });
        return read || attributes;
    });

    /**
     * Reads the numbers of a block which waited for the content of the post, now that the
     * block is shown and the editor knows its post. The change is none for the post: no step
     * of the history, and nothing which waits to be saved.
     */
    function useNumbersRead(props) {
        var attributes = props.attributes;
        var waiting = Object.keys(attributes).filter(function (name) { return isPending(attributes[name]); });
        useEffect(function () {
            if (waiting.length === 0) {
                return;
            }
            var read = {};
            waiting.forEach(function (name) {
                read[name] = textOfTheNumber(props.name, name, Number(attributes[name].slice(1)), false);
            });
            try {
                var blockEditor = wp.data.dispatch('core/block-editor');
                if (blockEditor && typeof blockEditor.__unstableMarkNextChangeAsNotPersistent === 'function') {
                    blockEditor.__unstableMarkNextChangeAsNotPersistent();
                }
            } catch (none) {
                // an editor which keeps no history of its own
            }
            props.setAttributes(read);
        }, [waiting.join(',')]);
    }

    /**
     * While a block holds a number the editor could not read, the post is not saved: the
     * button is locked, and so is the autosave. An editor without a post has nothing to lock.
     */
    function useSavingLockedWhile(locked, clientId) {
        useEffect(function () {
            var editor = null;
            try {
                editor = locked ? wp.data.dispatch('core/editor') : null;
            } catch (none) {
                editor = null;
            }
            if (!editor || typeof editor.lockPostSaving !== 'function') {
                return undefined;
            }
            var lock = 'eventgallery-unreadable-' + clientId;
            editor.lockPostSaving(lock);
            if (typeof editor.lockPostAutosaving === 'function') {
                editor.lockPostAutosaving(lock);
            }
            return function () {
                editor.unlockPostSaving(lock);
                if (typeof editor.unlockPostAutosaving === 'function') {
                    editor.unlockPostAutosaving(lock);
                }
            };
        }, [locked, clientId]);
    }

    // ---- the controls ---------------------------------------------------------------------------

    function common(field, more) {
        var props = {
            key: field.key || field.name,
            label: field.label,
            help: field.help,
            __nextHasNoMarginBottom: true,
            __next40pxDefaultSize: true
        };
        Object.keys(more).forEach(function (name) { props[name] = more[name]; });
        return props;
    }

    /**
     * A name which is typed: the folder name of an event, the file name of an image. What
     * was typed is taken when the field is left or Enter is pressed. A block asks the server
     * for its preview with every change of an attribute, and the block which waits for its
     * event is replaced by that preview with the first change - half a name is no event.
     */
    function Typed(props) {
        var draft = useState(props.value || '');
        useEffect(function () { draft[1](props.value || ''); }, [props.value]);
        function take() {
            var typed = draft[0].trim();
            if (typed !== (props.value || '')) {
                props.onTake(typed);
            }
        }
        return el(components.TextControl, common(props.field, {
            value: draft[0],
            onChange: draft[1],
            onBlur: take,
            onKeyDown: function (event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    take();
                }
            }
        }));
    }

    /** The pictures of the layouts, by their names: <svg> markup of the server (Form\LayoutPreviewField), never of a user. */
    var PICTURES = (window.eventgalleryBlocks && window.eventgalleryBlocks.pictures) || {};

    /**
     * A layout: a button per choice with the picture of the layout, as the options of the site
     * show them. A click selects the layout; the button of the selected layout is pressed. A
     * choice without a picture - "Default (from Settings)" - is a button with its words.
     */
    function layouts(field, value, set, id) {
        return el(components.BaseControl, { key: field.key || field.name, id: id, help: field.help, __nextHasNoMarginBottom: true },
            el(components.BaseControl.VisualLabel, { id: id + '-label' }, field.label),
            el('div', {
                id: id,
                role: 'group',
                'aria-labelledby': id + '-label',
                'aria-describedby': field.help ? id + '__help' : undefined,
                className: 'eventgallery-block-layouts',
                style: { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' }
            }, field.options.map(function (option) {
                var picture = PICTURES[field.pictures[option.value]];
                var pressed = option.value === value;
                return el(components.Button, {
                    key: option.value,
                    isPressed: pressed,
                    onClick: function () { set(option.value); },
                    __next40pxDefaultSize: true,
                    style: {
                        gridColumn: picture ? undefined : '1 / -1',
                        height: 'auto',
                        flexDirection: 'column',
                        alignItems: 'stretch',
                        gap: '4px',
                        padding: '8px',
                        whiteSpace: 'normal',
                        textAlign: 'center',
                        // the frame of a choice; the pressed one is filled
                        boxShadow: pressed ? undefined : 'inset 0 0 0 1px #ddd'
                    }
                }, picture ? el('span', { style: { display: 'block' }, dangerouslySetInnerHTML: { __html: picture } }) : null, el('span', null, option.label));
            })));
    }

    /** A select of what the site has - or, while it has not answered or where it does not, a text field. */
    function chosenFrom(field, list, value, set, words) {
        if (!Array.isArray(list) || list.length === 0) {
            return el(Typed, {
                key: field.key || field.name,
                field: { name: field.name, label: words.label, help: list === null ? words.loading : words.typed },
                value: value,
                onTake: set
            });
        }
        var options = [{ value: '', label: words.choose }].concat(list.map(words.option));
        if (value && !list.some(function (entry) { return words.option(entry).value === value; })) {
            // what the block names and the site does not have (any more): kept, and said
            options.push({ value: value, label: words.unknown.replace('%s', value) });
        }
        return el(components.SelectControl, common({ name: field.name, label: words.label, help: words.help }, {
            value: value || '',
            options: options,
            onChange: set
        }));
    }

    function control(field, props, lists) {
        var attributes = props.attributes;
        var value = field.read ? field.read(attributes) : attributes[field.name];
        if (isUnreadable(value) || isPending(value)) {
            // a number the editor could not read, or has not read yet, names nothing: the field asks anew
            value = '';
        }
        function set(to) {
            var change = {};
            change[field.name] = to;
            props.setAttributes(field.write ? field.write(to, attributes) : change);
        }

        switch (field.kind) {
            case 'event':
                return chosenFrom(field, lists.events, value, function (folder) {
                    var change = { event: folder };
                    if (NEEDED[props.name].indexOf('file') !== -1 && folder !== attributes.event) {
                        // another event has other images
                        change.file = '';
                    }
                    props.setAttributes(change);
                }, {
                    label: __('Event', 'svenbluege-event-gallery'),
                    help: __('The events of this site, by their names.', 'svenbluege-event-gallery'),
                    loading: __('Loading the events …', 'svenbluege-event-gallery'),
                    typed: LISTS_EVENTS
                        ? __('The folder name of the event, as the command "wp eventgallery events" lists it.', 'svenbluege-event-gallery')
                        : __('Type the folder name of the event and press Enter. The list of the events of this site is shown to users who may edit the posts of others, like editors: ask one of them for the folder name.', 'svenbluege-event-gallery'),
                    choose: __('— Choose an event —', 'svenbluege-event-gallery'),
                    /* translators: %s: the folder name of an event */
                    unknown: __('%s (no event of this site)', 'svenbluege-event-gallery'),
                    option: function (event) {
                        return { value: event.folder, label: event.name && event.name !== event.folder ? event.name + ' (' + event.folder + ')' : event.folder };
                    }
                });
            case 'file':
                return chosenFrom(field, attributes.event ? lists.files : [], value, set, {
                    label: __('Image', 'svenbluege-event-gallery'),
                    help: __('The published images of the event, in its order.', 'svenbluege-event-gallery'),
                    loading: __('Loading the images …', 'svenbluege-event-gallery'),
                    typed: __('The file name of the image with its ending, like image.jpg.', 'svenbluege-event-gallery'),
                    choose: __('— Choose an image —', 'svenbluege-event-gallery'),
                    /* translators: %s: the file name of an image */
                    unknown: __('%s (no published image of this event)', 'svenbluege-event-gallery'),
                    option: function (file) {
                        return { value: file.file, label: file.title ? file.title + ' (' + file.file + ')' : file.file };
                    }
                });
            case 'select':
                var options = field.options;
                if (field.keepsOtherValues && value && !options.some(function (option) { return option.value === value; })) {
                    options = options.concat([{ value: value, label: value }]);
                }
                return el(components.SelectControl, common(field, { value: value === undefined ? '' : value, options: options, onChange: set }));
            case 'layout':
                return layouts(field, value === undefined ? '' : value, set, 'eventgallery-' + props.clientId + '-' + (field.key || field.name));
            case 'typed':
                // a path of slugs: taken when the field is left, so the preview asks for no half path
                return el(Typed, { key: field.key || field.name, field: field, value: value, onTake: set });
            case 'toggle':
                return el(components.ToggleControl, common(field, { checked: !!value, onChange: set }));
            case 'textarea':
                return el(components.TextareaControl, common(field, { value: value || '', onChange: set }));
            case 'number':
                return el(components.TextControl, common(field, {
                    type: 'number',
                    min: field.min,
                    step: 1,
                    value: value === undefined || value === null ? '' : String(value),
                    onChange: function (typed) {
                        var number = parseInt(typed, 10);
                        // an empty field: the default of the block, or the setting of the site
                        set(isNaN(number) ? undefined : Math.max(field.min, number));
                    }
                }));
            default:
                return el(components.TextControl, common(field, { value: value || '', onChange: set }));
        }
    }

    function shown(part, attributes) {
        return !part.shownIf || part.shownIf(attributes);
    }

    function fieldOf(name, attribute) {
        var found = null;
        SETTINGS[name].forEach(function (panel) {
            panel.fields.forEach(function (field) { if (field.name === attribute) { found = field; } });
        });
        return found;
    }

    // ---- the block in the editor ----------------------------------------------------------------

    /**
     * The ref of the block: when the preview in it changes, the script of the page in the
     * canvas (Blocks::enqueueForTheCanvas()) is told so with the event a list which arrives
     * later sends. It stacks the tiles and fills the rows of an image list as on the page.
     */
    function useLaidOutPreview() {
        var ref = wp.element.useRef(null);
        useEffect(function () {
            var node = ref.current;
            if (!node || typeof MutationObserver === 'undefined') {
                return undefined;
            }
            var doc = node.ownerDocument;
            var observer = new MutationObserver(function () {
                doc.dispatchEvent(new doc.defaultView.CustomEvent('eventgallery-images-added'));
            });
            observer.observe(node, { childList: true, subtree: true });
            return function () { observer.disconnect(); };
        }, []);
        return ref;
    }

    function edit(name) {
        var needsAnEvent = NEEDED[name].indexOf('event') !== -1;
        var needsAFile = NEEDED[name].indexOf('file') !== -1;

        return function (props) {
            var attributes = props.attributes;
            var preview = useLaidOutPreview();
            var lists = {
                events: useList(needsAnEvent && LISTS_EVENTS ? '/eventgallery/v1/events' : ''),
                files: useList(needsAFile && !namesNothing(attributes.event) ? '/eventgallery/v1/events/' + encodeURIComponent(attributes.event) + '/files' : '')
            };
            if (!LISTS_EVENTS) {
                // not asked for: the site would refuse, and the event is typed
                lists.events = false;
            }
            var type = wp.blocks.getBlockType(name);
            var unreadable = NEEDED[name].filter(function (attribute) { return isUnreadable(attributes[attribute]); });
            var missing = NEEDED[name].filter(function (attribute) { return namesNothing(attributes[attribute]); });
            useNumbersRead(props);
            useSavingLockedWhile(unreadable.length > 0, props.clientId);

            var sidebar = el(
                wp.blockEditor.InspectorControls,
                { key: 'settings' },
                SETTINGS[name].filter(function (panel) { return shown(panel, attributes); }).map(function (panel) {
                    return el(
                        components.PanelBody,
                        { key: panel.title, title: panel.title, initialOpen: panel.initialOpen !== false },
                        panel.fields.filter(function (field) { return shown(field, attributes); }).map(function (field) {
                            return el('div', { key: field.key || field.name, className: 'eventgallery-block-setting', style: { marginBottom: '16px' } }, control(field, props, lists));
                        })
                    );
                })
            );

            var body;
            if (missing.length > 0) {
                // nothing to render yet: the choice stands where the gallery will stand
                body = el(
                    components.Placeholder,
                    {
                        key: 'placeholder',
                        icon: type && type.icon && type.icon.src ? type.icon.src : 'format-gallery',
                        label: type ? type.title : name,
                        instructions: needsAFile
                            ? __('Choose an event and one of its images.', 'svenbluege-event-gallery')
                            : __('Choose the event this block shows.', 'svenbluege-event-gallery')
                    },
                    el('div', { style: { width: '100%', maxWidth: '420px' } }, NEEDED[name].map(function (attribute) {
                        return el('div', { key: attribute, style: { marginBottom: '12px' } }, control(fieldOf(name, attribute), props, lists));
                    }))
                );
            } else {
                // the preview is the page's markup: its links and its lightbox are not the editor's
                body = el(components.Disabled, { key: 'preview' }, el(wp.serverSideRender, {
                    block: name,
                    attributes: attributes,
                    skipBlockSupportAttributes: true,
                    EmptyResponsePlaceholder: function () {
                        return el(components.Placeholder, {
                            icon: 'hidden',
                            label: type ? type.title : name,
                            instructions: __('With these settings the block shows nothing on the page.', 'svenbluege-event-gallery')
                        });
                    }
                }));
            }

            var said = null;
            if (name === ACCESS) {
                // the preview is the form; what it does is the page's
                said = el(components.Notice, { key: 'page', status: 'info', isDismissible: false, className: 'eventgallery-block-page-note' },
                    __('This block makes the page the event access page of your site: visitors enter the password of an event here and are taken to that event - or to a list to choose from, when the password opens more than one. Hand out the address of this page together with a password.', 'svenbluege-event-gallery'));
            }
            if (name === EVENT && missing.length === 0 && isThePage(attributes)) {
                // the preview is the first images of the event; the page is more than that
                said = el(components.Notice, { key: 'page', status: 'info', isDismissible: false, className: 'eventgallery-block-page-note' },
                    __('This block is the page of the event. On the published page visitors get the name of the event as the heading, its text and all its images - cut into pages where the settings say so - and, for an event with a password, the form which takes the password. Below: its first images in the layout of the page.', 'svenbluege-event-gallery'));
            }

            if (unreadable.length > 0) {
                said = el(components.Notice, { key: 'unreadable', status: 'error', isDismissible: false, className: 'eventgallery-block-unreadable-note' },
                    /* translators: %s: a number, as a browser holds it */
                    __('This block names its event by a number with more digits than a browser holds exactly (it reads about %s), so the editor cannot tell which event it is. Choose the event again. Until then this page cannot be saved here: the block would lose its event. To keep the number as it is, write it between quotes in the code editor.', 'svenbluege-event-gallery').replace('%s', String(attributes[unreadable[0]]).slice(1)));
            }

            return el('div', wp.blockEditor.useBlockProps({ ref: preview }), sidebar, said, body);
        };
    }

    function register(name) {
        // the type itself is the one PHP registered: this adds how it is edited
        wp.blocks.registerBlockType(name, {
            edit: edit(name),
            save: function () { return null; }
        });
    }

    [EVENTS, CATEGORIES, EVENT, IMAGE, ACCESS].forEach(register);

    // ---- a block of another script ----------------------------------------------------------------
    //
    // A unit of the plugin which is not in every zip brings its block with an editor script of
    // its own, which WordPress loads after this one: it hands over the panels of the block - the
    // fields of SETTINGS - and what the block cannot be rendered without, and gets the sidebar,
    // the placeholder and the preview of the blocks of this script.
    window.eventgalleryBlocks = Object.assign(window.eventgalleryBlocks || {}, {
        add: function (name, panels, needed) {
            SETTINGS[name] = panels;
            NEEDED[name] = needed || [];
            register(name);
        }
    });
})(window.wp);
