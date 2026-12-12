<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

/**
 * The footer of a list on a platform without Joomla's pagination (the WordPress plugin; Joomla
 * prints the footer of its pagination, Common\View::showListFooter()): where the page stands -
 * "Page 2 of 5" and the rows it shows - and the pages as links with Joomla's classes: first,
 * previous, the numbers around the current page, next, last. A link keeps the search, the
 * filters and the sort of the list; a step which leads nowhere is shown without a link.
 *
 *   $this->show('list/pagination', [
 *       'counter' => 'Page 2 of 5',
 *       'results' => 'Results 21 - 40 of 95',
 *       'pages'   => [
 *           // text: what the item shows; label: what it says to a screen reader; url: '' for none;
 *           // current: the page shown; icon: the icon of a step ('' for a number)
 *           ['text' => '1', 'label' => 'Go to page 1', 'url' => $address, 'current' => false, 'icon' => ''],
 *       ],
 *   ]);
 *
 * Every value through its context. See documentation_internal/architecture/wordpress-backend-view.md,
 * "The view context".
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values
 */

$eventgallery_pages = (array)($values['pages'] ?? []);
?>
<div class="eg-list-footer" data-eg-list-footer>
    <?php if ($eventgallery_pages !== []): ?>
        <nav class="pagination__wrapper" aria-label="<?php echo esc_attr($this->t('JLIB_HTML_PAGINATION')); ?>">
            <ul class="pagination ms-0 mb-4">
                <?php foreach ($eventgallery_pages as $eventgallery_page):
                    $eventgallery_url = (string)$eventgallery_page['url'];
                    $eventgallery_icon = (string)$eventgallery_page['icon'];
                    $eventgallery_classes = 'page-item' . (!empty($eventgallery_page['current']) ? ' active' : '') . ($eventgallery_url === '' && empty($eventgallery_page['current']) ? ' disabled' : ''); ?>
                    <li class="<?php echo esc_attr($eventgallery_classes); ?>">
                        <?php if ($eventgallery_url !== ''): ?>
                            <a class="page-link" href="<?php echo esc_url($eventgallery_url); ?>" aria-label="<?php echo esc_attr((string)$eventgallery_page['label']); ?>"<?php if (!empty($eventgallery_page['current'])): ?> aria-current="page"<?php endif; ?>>
                                <?php if ($eventgallery_icon !== ''): ?><span class="<?php echo esc_attr($eventgallery_icon); ?>" aria-hidden="true"></span><?php else: ?><?php echo esc_html((string)$eventgallery_page['text']); ?><?php endif; ?>
                            </a>
                        <?php else: ?>
                            <span class="page-link" aria-hidden="true">
                                <?php if ($eventgallery_icon !== ''): ?><span class="<?php echo esc_attr($eventgallery_icon); ?>"></span><?php else: ?><?php echo esc_html((string)$eventgallery_page['text']); ?><?php endif; ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
    <div class="pagination__counter text-muted"><?php echo esc_html((string)$values['counter']); ?></div>
    <div class="pagination__results text-muted"><?php echo esc_html((string)$values['results']); ?></div>
</div>
