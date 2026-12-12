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
 * A translated sentence with a word in bold, in italics or as a link where the sentence has its
 * placeholder (%s, or %1$s, %2$s ...). The translation holds no markup: the parts are printed
 * here, each through its context (concepts/output-contract.md, "Converting a template"). A
 * placeholder without its part, or a language override without the placeholder, prints the
 * sentence without the part. Prints no white space of its own: it stands inside a line of its
 * caller.
 *
 * @var \Svenbluege\Component\Eventgallery\Administrator\Library\Common\BackendViewContextInterface $this
 * @var array $values sentence: the translated sentence; parts: by the number of their
 *            placeholder (1 for %s), each with kind (strong, em or a), text and for a link its url
 */

$eventgallery_sentenceParts = preg_split('~%(\d?)\$?s~', (string) $values['sentence'], -1, PREG_SPLIT_DELIM_CAPTURE);

?>
<?php foreach ($eventgallery_sentenceParts as $eventgallery_index => $eventgallery_piece): $eventgallery_part = $eventgallery_index % 2 === 1 ? ($values['parts'][$eventgallery_piece === '' ? 1 : (int) $eventgallery_piece] ?? null) : null; ?><?php IF ($eventgallery_index % 2 === 0): ?><?php echo esc_html($eventgallery_piece); ?><?php ELSEIF (($eventgallery_part['kind'] ?? '') === 'strong'): ?><strong><?php echo esc_html($eventgallery_part['text']); ?></strong><?php ELSEIF (($eventgallery_part['kind'] ?? '') === 'em'): ?><em><?php echo esc_html($eventgallery_part['text']); ?></em><?php ELSEIF (($eventgallery_part['kind'] ?? '') === 'a'): ?><a href="<?php echo esc_url($eventgallery_part['url']); ?>"><?php echo esc_html($eventgallery_part['text']); ?></a><?php ENDIF ?><?php endforeach ?>
