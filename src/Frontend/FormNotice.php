<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Frontend;

defined('ABSPATH') || exit;

/**
 * What a form of a page says about the last time it was sent: the sentence above the password
 * form of an event (EventDisplay) and above the form of the event access page (EventAccess).
 *
 * On Joomla such a sentence is a message of the message queue, which the template of the site
 * prints. WordPress has no queue: the form is answered with a redirect whose address carries
 * one word of the plugin (Addresses\Address::VAR_NOTE), and the page prints the sentence of
 * that word here - a notice of the design system with `role="alert"`, the first thing inside
 * the container of the page.
 */
final class FormNotice
{
    /**
     * The markup of a page with what a form about an image said in front of it, inside its
     * container: one notice of the design system for each sentence - `success` for a form
     * which was taken, `warning` for a field which is not right, `danger` for a refusal.
     *
     * @param string                                              $html      what the page rendered (PageView::render())
     * @param list<array{0: string, 1: string, 2: string}>        $sentences kind (`success`, `warning`, `danger`), the word of the plugin it is about, the sentence as plain text
     */
    public static function ofTheForm(string $html, array $sentences): string
    {
        $notices = '';
        foreach ($sentences as [$kind, $about, $sentence]) {
            $notices .= '<p class="eg-notice eg-notice--' . esc_attr($kind) . ' eventgallery-form-notice" role="' . ($kind === 'success' ? 'status' : 'alert') . '" data-eg-form-notice="' . esc_attr($about) . '">'
                . '<span class="eg-notice__body">' . esc_html($sentence) . '</span></p>';
        }
        $opens = '<div class="' . esc_attr(PageView::CONTAINER) . '">';

        return str_starts_with($html, $opens) ? $opens . $notices . substr($html, \strlen($opens)) : $notices . $html;
    }

    /**
     * The markup of a page with the sentence in front of it, inside its container.
     *
     * @param string $html     what the page rendered (PageView::render())
     * @param string $about    what the sentence is about, a word of the plugin: `wrong`, `attempts`
     * @param string $sentence the sentence, as plain text
     */
    public static function inFrontOf(string $html, string $about, string $sentence): string
    {
        $notice = '<p class="eg-notice eg-notice--danger eventgallery-password-notice" role="alert" data-eg-password-notice="' . esc_attr($about) . '">'
            . '<span class="eg-notice__body">' . esc_html($sentence) . '</span></p>';
        $opens = '<div class="' . esc_attr(PageView::CONTAINER) . '">';

        return str_starts_with($html, $opens) ? $opens . $notice . substr($html, \strlen($opens)) : $notice . $html;
    }
}
