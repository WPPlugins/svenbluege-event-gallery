<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\View;

defined('ABSPATH') || exit;

/**
 * The icons of the frontend: an inline <svg class="eg-icon"> which uses a symbol of the
 * sprite media/com_eventgallery/dist/icons.svg (built from media/frontend/icons by webpack,
 * see architecture/frontend.md). Every template prints an icon through $this->icon() of the
 * view context, every script through icon() of common/js/icon.js, so the page draws them
 * the same way. The sprite replaced the Font Awesome subset of 6.5.0 (concepts/frontend-design.md,
 * "Icons").
 */
class Icons
{
    /**
     * The address of the sprite (PageAssets::SPRITE), set once per request by the shell which
     * loads the bundle - Helper\MediaLoader on Joomla, Frontend\Assets of the WordPress
     * plugin; '' points at the page.
     */
    private static string $spriteUrl = '';

    public static function setSpriteUrl(string $url): void
    {
        self::$spriteUrl = $url;
    }

    public static function spriteUrl(): string
    {
        return self::$spriteUrl;
    }

    /**
     * @param string $name the name of the glyph (cart, cart-plus, close, share, ...)
     * @param string $classes further classes of the svg, e.g. eg-icon--sm
     * @param string|null $label a name for a screen reader when the icon stands alone;
     *                           without one the icon is hidden from it, because the text
     *                           next to it names the control
     */
    public static function svg(string $name, string $classes = '', ?string $label = null): string
    {
        return '<svg' . Attributes::render(self::attributes($classes, $label)) . '><use href="' . Attributes::escape(self::href($name)) . '"></use></svg>';
    }

    /**
     * The attributes of the svg of an icon, name => value in the order they are printed: what
     * svg() returns as markup and what the snippet "icon" prints for $this->showIcon()
     * (concepts/output-contract.md) - both from this one list.
     *
     * @return array<string, string>
     */
    public static function attributes(string $classes = '', ?string $label = null): array
    {
        return ['class' => 'eg-icon' . ($classes !== '' ? ' ' . $classes : '')]
            + ($label !== null && $label !== '' ? ['role' => 'img', 'aria-label' => $label] : ['aria-hidden' => 'true'])
            + ['focusable' => 'false'];
    }

    /**
     * The address of a glyph: its symbol in the sprite.
     */
    public static function href(string $name): string
    {
        return self::$spriteUrl . '#eg-' . $name;
    }
}
