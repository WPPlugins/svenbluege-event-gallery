<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Form;

use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\ImageTypeSet;

defined('ABSPATH') || exit;

/**
 * The format set of an event, and with showforfile="true" of an image (type imagetypeset): a list
 * after the options of its XML. The first option of an event is 0, "Default set (Expensive Image
 * Set)": the event has no set of its own and sells whichever set is the default (Folder,
 * ImageTypeSetFactory). The first option of an image is -1, the set of the event, named by the
 * attribute parentset the view sets. Then the published sets. With keepcurrent="true" a set the
 * record names which is not published any more stays in the select as "<name> (unpublished)", so
 * that saving the record does not replace it without being asked. The Joomla field of the
 * component is a shell over choices().
 */
final class ImagetypesetField extends ListField
{
    protected $type = 'imagetypeset';

    protected function options(): array
    {
        return array_merge(parent::options(), self::asOptions(self::choices(
            (string) $this->element['showforfile'] === 'true',
            (string) $this->element['parentset'],
            (string) $this->element['keepcurrent'] === 'true',
            $this->value
        )));
    }

    /**
     * @param bool   $forFile     the set of an image, not of an event
     * @param string $parentSet   the name of the set of the event of the image; '' for none
     * @param bool   $keepCurrent an unpublished set the record names stays in the list
     * @param mixed  $value       the id of the set the record names
     *
     * @return array<int, array{0: string, 1: string}> the value and the text of each option the
     *         list adds to the options of its XML
     */
    public static function choices(bool $forFile, string $parentSet, bool $keepCurrent, $value): array
    {
        $translator = Container::translator();
        $factory = ImageTypeSetFactory::getInstance();

        $choices = [];
        if ($forFile) {
            $choices[] = ['-1', $parentSet !== ''
                ? $translator->t('COM_EVENTGALLERY_FILE_IMAGETYPESET_USE_EVENT_SET', $parentSet)
                : $translator->t('COM_EVENTGALLERY_FILE_IMAGETYPESET_USE_PARENT')];
        } else {
            $default = $factory->getDefaultImageTypeSet(true);
            if ($default instanceof ImageTypeSet) {
                $choices[] = ['0', $translator->t('COM_EVENTGALLERY_EVENT_FORMATSET_DEFAULT_OPTION', (string) $default->getName())];
            }
        }

        $published = $factory->getImageTypeSets(true);
        foreach ($published as $set) {
            /** @var ImageTypeSet $set */
            $choices[] = [(string) (int) $set->getId(), (string) $set->getName()];
        }

        $current = is_scalar($value) ? (int) $value : 0;
        if ($keepCurrent && $current > 0 && !isset($published[$current])) {
            $all = $factory->getImageTypeSets(false);
            if (isset($all[$current])) {
                $choices[] = [(string) $current, $translator->t(
                    $forFile ? 'COM_EVENTGALLERY_FILE_FORMATSET_UNPUBLISHED_OPTION' : 'COM_EVENTGALLERY_EVENT_FORMATSET_UNPUBLISHED_OPTION',
                    (string) $all[$current]->getName()
                )];
            }
        }

        return $choices;
    }
}
