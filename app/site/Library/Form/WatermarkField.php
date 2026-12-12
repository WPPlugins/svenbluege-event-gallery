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
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;

defined('ABSPATH') || exit;

/**
 * The watermark of a format or an event (type watermark): a list with the option -1 and every
 * watermark, after the options of the XML. For a format -1 is "No watermark". For an event
 * (defaultwatermark="true") -1 means the default watermark of the site, because the thumbnails
 * of an event without a published watermark of its own get the default one
 * (ImageProcessor::createThumbnail(), S3File); the option names it, or says that there is none.
 * The Joomla field of the component is a shell over choices().
 */
final class WatermarkField extends ListField
{
    protected $type = 'watermark';

    protected function options(): array
    {
        return array_merge(parent::options(), self::asOptions(self::choices((string) $this->element['defaultwatermark'] === 'true')));
    }

    /**
     * @param bool $forAnEvent whether -1 is the default watermark of the site
     *
     * @return array<int, array{0: string, 1: string}> the value and the text of each option the
     *         list adds to the options of its XML
     */
    public static function choices(bool $forAnEvent): array
    {
        $factory = WatermarkFactory::getInstance();
        $choices = [['-1', $forAnEvent ? self::defaultOptionText($factory->getDefaultWatermark()) : Container::translator()->t('COM_EVENTGALLERY_WATERMARK_NONE')]];
        foreach ($factory->getWatermarks(false) as $watermark) {
            /** @var Watermark $watermark */
            $choices[] = [(string) (int) $watermark->getId(), (string) $watermark->getName()];
        }

        return $choices;
    }

    /**
     * The words of the option -1 of an event: "Default watermark (Studio logo)", or "No watermark"
     * while the site has no published default watermark.
     */
    public static function defaultOptionText(?Watermark $default): string
    {
        $translator = Container::translator();
        if ($default === null || !$default->isPublished()) {
            return $translator->t('COM_EVENTGALLERY_WATERMARK_NONE');
        }

        return $translator->t('COM_EVENTGALLERY_EVENT_WATERMARK_DEFAULT_OPTION', (string) $default->getName());
    }
}
