<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The answer to a successful save of the inline editor of the image list: the messages of the save
 * as data (media/backend/js/FileList.js hands them to the backend host, which shows them where the
 * platform shows its messages) and the texts cell of the row. When the Position moved the image,
 * the address of the list page which shows it now instead; the messages are then the platform's
 * for that page (Joomla keeps them in the session, WordPress says them by a note in the address).
 *
 * On the view context of the backend, on Joomla and in the WordPress plugin. The view hands over
 * the row of the image (File\FileScreenData::row()), the messages ($messages: type => sentences),
 * and for a moved image its new position ($moved) and the address of its list page
 * ($movedAddress, plain).
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 */
?>
<?php if ($this->moved !== null): ?>
    <?php // the messages of the save are the list page's: the view left them to the platform ?>
    <div data-eg-file-quickedit-moved="<?php echo esc_url($this->movedAddress); ?>"></div>
<?php else: ?>
    <div data-eg-file-quickedit-messages="<?php echo esc_attr(json_encode((object)$this->messages)); ?>"></div>
    <div data-eg-file-quickedit-texts>
        <?php $this->show('files/texts', ['row' => $this->row]); ?>
    </div>
<?php endif; ?>
