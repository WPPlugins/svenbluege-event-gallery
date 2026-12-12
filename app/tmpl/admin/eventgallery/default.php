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
 * The overview page: alerts, then one card per group of links, the statistics among
 * them. Stock Bootstrap/Atum markup only - see concepts/backend-overview.md in the
 * internal documentation before adding CSS.
 *
 * On the view context of the backend, shared with the WordPress plugin: every value through its
 * context, the parts as the snippets overview/*, the token as a snippet. The groups hold only the
 * items the platform offers; the banner of Extended stands where the platform offers it.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $this->groups the groups of links (Library\Overview\OverviewGroups)
 * @var bool $this->showExtendedOffer the free version advertises Event Gallery Extended
 * @var string[] $this->shopPages the pages of the shop the site lacks (WordPress); the card stands first while there are any
 */

// the statistics follow the third group, so the long "selling" group starts a new row
// on a wide screen; on a platform with fewer groups they follow the last one
$eventgallery_statisticsAfterGroup = min(2, count($this->groups) - 1);

?>

<div id="j-main-container" class="eg-overview">

    <?php if ($this->showExtendedOffer && $this->offers('extended offer')): ?>
        <?php $this->show('overview/extended'); ?>
    <?php endif; ?>

    <?php $this->show('overview/alerts'); ?>

    <div class="row">
<?php if ($this->shopPages !== []): ?>
        <div class="col-12 col-lg-6 col-xxl-4 mb-4">
<?php $this->show('overview/shoppages'); ?>
        </div>
<?php endif; ?>
        <?php foreach ($this->groups as $eventgallery_index => $eventgallery_group): ?>
            <div class="col-12 col-lg-6 col-xxl-4 mb-4">
                <?php
                $this->group = $eventgallery_group;
                $this->show('overview/group');
                ?>
            </div>
            <?php if ($eventgallery_index === $eventgallery_statisticsAfterGroup): ?>
                <div class="col-12 col-lg-6 col-xxl-4 mb-4">
                    <?php $this->show('overview/statistics'); ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>

</div>

<form action="<?php echo esc_url($this->url('index.php')); ?>" method="post" id="adminForm" name="adminForm">
    <input type="hidden" name="option" value="com_eventgallery" />
    <input type="hidden" name="task" value="" />
    <?php IF ($this->offers('formtoken')) { $this->show('form/token'); } ?>
</form>
