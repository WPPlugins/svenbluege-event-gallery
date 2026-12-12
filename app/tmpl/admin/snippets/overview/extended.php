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
 * The banner for Event Gallery Extended, the first thing on the overview page of the
 * free version. eventgallery/default.php decides whether it is shown.
 *
 * The snippet snippets/eventgallery_extended_hint.php is a different thing: the frontend
 * upload view shares it and site owners may have overridden it.
 *
 * Each benefit is a sentence with its lead in bold where the sentence has its placeholder
 * (overview/sentence). The view names the benefits: what the paid edition adds on its platform.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var string $this->extendedCompareUrl the comparison of the versions on svenbluege.de
 * @var string[] $this->extendedBenefits the keys of the benefits, each with its `_LEAD`
 */

$eventgallery_benefits = (array) $this->extendedBenefits;

?>

<div class="card border-start border-5 border-success mb-4" id="eg-extended-banner">
    <div class="card-body">
        <div class="row align-items-center">
            <div class="col-12 col-lg">
                <h2 class="h3">
                    <span class="icon-star text-success" aria-hidden="true"></span>
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_BANNER_TITLE')); ?>
                </h2>
                <p><?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_BANNER_INTRO')); ?></p>
                <ul class="list-unstyled mb-3 mb-lg-0">
                    <?php foreach ($eventgallery_benefits as $eventgallery_benefit): ?>
                        <li>
                            <span class="icon-check text-success" aria-hidden="true"></span>
                            <?php $this->show('overview/sentence', ['sentence' => $this->t($eventgallery_benefit), 'parts' => [1 => ['kind' => 'strong', 'text' => $this->t($eventgallery_benefit . '_LEAD')]]]); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="col-12 col-lg-auto text-lg-end">
                <a class="btn btn-success btn-lg" target="_blank" rel="noopener"
                    href="<?php echo esc_url($this->extendedCompareUrl); ?>">
                    <?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_BANNER_BUTTON')); ?>
                </a>
                <div class="small text-muted mt-2"><?php echo esc_html($this->t('COM_EVENTGALLERY_EXTENDED_BANNER_SUPPORT')); ?></div>
            </div>
        </div>
    </div>
</div>
