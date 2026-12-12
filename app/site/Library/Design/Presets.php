<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Design;

defined('ABSPATH') || exit;

/**
 * The presets of the design editor. A preset is where a theme starts: it sets the sliders,
 * which the site owner may move on, and a few tokens of its own, which the sliders do not
 * reach; an override of the site owner wins over both. "default" is the look of tokens.less
 * and sets nothing. No preset changes the size of the images (concepts/design-editor.md).
 */
final class Presets
{
    public const DEFAULT = 'default';

    /** id => ['sliders' => values which differ from Sliders::DEFAULTS, 'tokens' => tokens] */
    public const LIST = [
        'default' => ['sliders' => [], 'tokens' => []],
        'high-contrast' => [
            'sliders' => ['accent' => '#000000', 'round' => 'square', 'shadow' => 'none'],
            'tokens' => [
                'border' => ['light' => '#5b6067', 'dark' => '#a2a6ad'],
                'border-strong' => ['light' => '#000000', 'dark' => '#ffffff'],
                'text-muted' => ['light' => '#303236', 'dark' => '#d6d8dc'],
            ],
        ],
        'soft' => [
            'sliders' => ['accent' => '#a23b5a', 'tone' => 45, 'round' => 'soft', 'density' => 'airy'],
            'tokens' => [],
        ],
        'clear' => [
            'sliders' => ['accent' => '#1f5fa8', 'tone' => -25],
            'tokens' => [],
        ],
        'editorial' => [
            'sliders' => ['accent' => '#7a2e1f', 'tone' => 10, 'round' => 'square', 'shadow' => 'none', 'headingFont' => 'serif'],
            'tokens' => [],
        ],
        'contact-sheet' => [
            'sliders' => ['round' => 'square', 'density' => 'compact', 'shadow' => 'none', 'gap' => '2px'],
            'tokens' => ['tile-radius' => '0'],
        ],
    ];

    public static function has(string $id): bool
    {
        return isset(self::LIST[$id]);
    }

    /** The sliders of a preset, every one of them. */
    public static function sliders(string $id): array
    {
        return array_merge(Sliders::DEFAULTS, self::LIST[$id]['sliders']);
    }

    public static function tokens(string $id): array
    {
        return self::LIST[$id]['tokens'];
    }
}
