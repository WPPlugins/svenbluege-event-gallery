<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


use Svenbluege\Component\Eventgallery\Site\Library\Database\Localizablestring;

defined('ABSPATH') || exit;

/**
 * @var \de\svenbluege\joomla\eventgallery\ObjectWithConfiguration $this
 */


// the greetings of the menu item, a text of an editor in the language of the visitor, as a page
// shows it: the platform prepares it (the text filter port; on Joomla the content plugins run
// over it, with the context the template handed them before)
$eventgallery_ls = new Localizablestring($this->config->getEventsList()->getGreetings());
$eventgallery_greetings = $this->prepared($eventgallery_ls->get(), 'com_eventgallery.event');

?>

<?php IF ($this->config->getMenuItem()->doShowPageHeading()) : ?>
    <div class="eg-page-head">
        <h1 class="eg-title"><?php echo esc_html($this->config->getMenuItem()->getPageHeading()); ?></h1>
    </div>
<?php ENDIF; ?>

<?php IF (!empty($eventgallery_greetings)): ?>
    <p class="greetings"><?php echo wp_kses_post($eventgallery_greetings); ?></p>
<?php ENDIF; ?>
