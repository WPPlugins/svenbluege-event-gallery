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
 * The theme of a site: the preset it started from, the values of the sliders and the tokens the
 * site owner set by hand. A Theme is always checked: ThemeFile builds it from stored or
 * imported data only when every part passed (concepts/design-editor.md).
 */
final class Theme
{
    /**
     * @param array<string, int|string> $sliders every slider of Sliders::DEFAULTS
     * @param array<string, string|array{light: string, dark: string}> $overrides
     */
    public function __construct(
        public readonly string $preset,
        public readonly array $sliders,
        public readonly array $overrides
    ) {
    }

    /** The theme of a site which never saved one: the look of tokens.less. */
    public static function standard(): self
    {
        return new self(Presets::DEFAULT, Sliders::DEFAULTS, []);
    }

    /** Whether the theme changes nothing. */
    public function isStandard(): bool
    {
        return Derivation::tokens($this) === [];
    }
}
