<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Platform;

use Svenbluege\Component\Eventgallery\Site\Library\Port\FeatureRegistryInterface;

defined('ABSPATH') || exit;

/**
 * The features on WordPress: the names it is built with. The free plugin gives none - a feature
 * of Extended is absent there, not locked (concepts/editions.md); the paid plugin gives the
 * features it brings.
 */
final class WordPressFeatures implements FeatureRegistryInterface
{
    /** @var string[] */
    private array $features;

    /**
     * @param string[] $features names of FeatureRegistryInterface::NAMES
     */
    public function __construct(array $features = [])
    {
        foreach ($features as $feature) {
            $this->check($feature);
        }
        $this->features = $features;
    }

    public function has(string $feature): bool
    {
        $this->check($feature);

        return \in_array($feature, $this->features, true);
    }

    public function extended(): bool
    {
        // the main file of the paid plugin defines it (eventgallery-extended.php)
        return \defined('EVENTGALLERY_EXTENDED_VERSION');
    }

    private function check(string $feature): void
    {
        if (!\in_array($feature, self::NAMES, true)) {
            throw new \InvalidArgumentException('Event Gallery knows no feature ' . esc_html($feature) . '.');
        }
    }
}
