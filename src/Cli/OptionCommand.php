<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Cli;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Security;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Form\ComponentlayoutField;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Field;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Eventgallery\WordPress\Admin\OptionsScreen;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressSettings;
use Svenbluege\Eventgallery\WordPress\Platform\WordPressTranslator;
use Svenbluege\Eventgallery\WordPress\Plugin;

defined('ABSPATH') || exit;

/**
 * Reads and sets the options of Event Gallery.
 *
 * `wp eventgallery option`: the options of the screen Event Gallery - Options (Admin\OptionsScreen),
 * by the names they have on Joomla, from the same form: the names, the defaults and the meanings
 * (the label and the help of a field, in the language of the site) are those of the screen, and a
 * value goes through the filter of its field and the checks of the screen (the rule of the field
 * among them) before it is stored. The options are one option of WordPress which holds them all
 * (Platform\WordPressSettings); a set merges the one value into it. An option the screen leaves
 * out is no option of the command either. The texts of the command are English and not
 * translated, as those of WP-CLI itself.
 */
final class OptionCommand
{
    /**
     * Lists the options of the screen of the options, with their values.
     *
     * ## OPTIONS
     *
     * [--format=<format>]
     * : How to print the options.
     * ---
     * default: table
     * options:
     *   - table
     *   - json
     *   - csv
     *   - yaml
     * ---
     *
     * ## EXAMPLES
     *
     *     wp eventgallery option list
     *
     * @subcommand list
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function list_(array $args, array $assoc): void
    {
        $rows = self::inTheBackend(static function (): array {
            $form = OptionsScreen::form();
            $stored = self::stored();
            $rows = [];
            foreach (OptionsScreen::fields($form) as $name => $field) {
                $rows[] = [
                    'option' => $name,
                    'value' => self::value($form, $name, $stored),
                    'set' => \array_key_exists($name, $stored) ? 'yes' : 'no (default)',
                    'meaning' => self::meaning($field),
                ];
            }

            return $rows;
        });

        \WP_CLI\Utils\format_items($assoc['format'] ?? 'table', $rows, ['option', 'value', 'set', 'meaning']);
    }

    /**
     * Prints the value of an option.
     *
     * The value the site set, or the default of a site which never set it. A list of several
     * values is printed with commas between them.
     *
     * ## OPTIONS
     *
     * <name>
     * : The name of the option. "wp eventgallery option list" lists the names.
     *
     * ## EXAMPLES
     *
     *     wp eventgallery option get use_precalculated_thumbnails_for_local_files
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function get(array $args, array $assoc): void
    {
        $form = OptionsScreen::form();
        $name = self::known($form, (string) ($args[0] ?? ''));

        \WP_CLI::line(self::value($form, $name, self::stored()));
    }

    /**
     * Sets an option.
     *
     * The options are those of the screen Event Gallery - Options, by the names
     * they have on Joomla; "wp eventgallery option list" lists them with what
     * each means. The value takes the same filter, rules and checks as on the
     * screen: a switch takes 0 or 1, a list one of its values, a number its
     * range. A list of several values (the roles, the tags) takes them with
     * commas between them. An empty value ("") sets an option which takes a
     * text to its default, as on the screen: "wp eventgallery option list"
     * shows the defaults.
     *
     * use_precalculated_thumbnails_for_local_files (0 or 1, default 0): with 0
     * a thumbnail is sent by Event Gallery, which asks who may see the image,
     * and the web server is kept out of the folder of the thumbnails; with 1 a
     * thumbnail is a file the web server hands out - faster, and readable by
     * everybody who knows its address, also for an event with a password. The
     * change applies at once: the files .htaccess and web.config of the folder
     * eventgallery_generated deny the folder with 0; with 1 web.config is
     * removed and .htaccess hands a browser which accepts WebP the WebP copy
     * of a thumbnail. A file of that name which Event Gallery did not write
     * stays, and the command says so. nginx reads neither file: see
     * "wp eventgallery status".
     *
     * use_htacces_to_protect_original_files (0 or 1, default 1): with 1 the
     * sync writes the files .htaccess and web.config into the folders of the
     * images, which keep Apache, LiteSpeed and IIS from handing out an image
     * as it was uploaded. nginx reads neither: "wp eventgallery status" says
     * whether the images of this site can be read by their address. Run
     * "wp eventgallery sync" after switching it on. After switching it off,
     * remove the files yourself - also the one in the folder "eventgallery"
     * itself.
     *
     * ## OPTIONS
     *
     * <name>
     * : The name of the option. "wp eventgallery option list" lists the names.
     *
     * <value>
     * : Its new value.
     *
     * ## EXAMPLES
     *
     *     wp eventgallery option set use_precalculated_thumbnails_for_local_files 1
     *
     * @param string[]              $args
     * @param array<string, string> $assoc
     */
    public function set(array $args, array $assoc): void
    {
        $form = OptionsScreen::form();
        $name = self::known($form, (string) ($args[0] ?? ''));
        $value = (string) ($args[1] ?? '');
        $field = OptionsScreen::fields($form)[$name];

        // a list of several values takes them with commas between them, as the form posts a list
        $posted = $field->multiple ? array_values(array_filter(array_map('trim', explode(',', $value)), 'strlen')) : $value;
        $filtered = $form->filter([$name => $posted])[$name] ?? null;
        // the form reads an empty value as the default of its field: an empty value is checked
        // as it was given, so a switch or a currency code is not set back to its default by ""
        $emptyRefused = $value === '' && OptionsScreen::refusals([$name => '']) !== [];
        if ($emptyRefused || OptionsScreen::refusals([$name => $filtered]) !== []) {
            \WP_CLI::error('The option ' . $name . ' takes ' . self::takes($form, $field, $name) . ', not "' . $value . '".');
        }

        $stored = self::stored();
        $before = self::value($form, $name, $stored);
        $stored[$name] = $filtered;
        // Storing is followed by what depends on an option (WordPressSettings::changed()): the
        // web server is let into the folder of the thumbnails, or kept out of it, now. Setting
        // an option to what it was repairs a deny file which went missing.
        $denyFiles = WordPressSettings::store($stored);
        $now = self::value($form, $name, $stored);
        $asFiles = self::value($form, 'use_precalculated_thumbnails_for_local_files', $stored) === '1';
        if ($denyFiles[Security::FAILED] !== []) {
            \WP_CLI::warning('The files which keep the web server out of the folder of the thumbnails could not be ' . ($asFiles ? 'removed' : 'written') . ': ' . implode(', ', $denyFiles[Security::FAILED]) . '. Check the rights of the folder eventgallery_generated.');
        }
        if ($denyFiles[Security::FOREIGN] !== []) {
            \WP_CLI::warning('The folder eventgallery_generated holds ' . implode(', ', $denyFiles[Security::FOREIGN]) . ' with a content Event Gallery did not write. It stays as it is: check whether it ' . ($asFiles ? 'lets the web server hand out the thumbnails' : 'keeps the web server from handing out the thumbnails') . ', or delete it and set the option again.');
        }
        if ($name === 'use_htacces_to_protect_original_files' && $before !== $now) {
            \WP_CLI::line($now === '1'
                ? 'Run "wp ' . Plugin::COMMAND . ' sync" now: it writes the files into the folders of the images.'
                : 'The files .htaccess and web.config which are in the folders of the images stay: remove them yourself, also those in the folder "eventgallery" itself.');
        }

        \WP_CLI::success($name . ' is ' . $now . ($before === $now ? ', as it was.' : ' (it was ' . $before . ').'));
    }

    /** Ends the command for a name which is no option of the screen of the options. */
    private static function known(Form $form, string $name): string
    {
        if (!isset(OptionsScreen::fields($form)[$name])) {
            \WP_CLI::error('There is no option "' . $name . '" this command sets: it sets the options of the screen Event Gallery - Options. "wp ' . Plugin::COMMAND . ' option list" lists their names.');
        }

        return $name;
    }

    /** @return array<string, mixed> what the site stored, by name */
    private static function stored(): array
    {
        $stored = get_option(WordPressSettings::OPTION, []);

        return \is_array($stored) ? $stored : [];
    }

    /**
     * The value the site stored, else the default of the field; a list of several values with
     * commas between them.
     *
     * @param array<string, mixed> $stored
     */
    private static function value(Form $form, string $name, array $stored): string
    {
        if (\array_key_exists($name, $stored)) {
            $value = $stored[$name];
            if (\is_array($value)) {
                return implode(',', array_map(static fn ($item): string => is_scalar($item) ? (string) $item : '', $value));
            }

            return is_scalar($value) ? (string) $value : '';
        }

        return (string) $form->getFieldAttribute($name, 'default', '');
    }

    /** What an option means: the label of its field and its help, without markup, on one line. */
    private static function meaning(Field $field): string
    {
        $help = (string) $field->description;
        $words = (string) $field->title . ($help !== '' ? ': ' . Container::translator()->t($help) : '');

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($words), ENT_QUOTES, 'UTF-8')));
    }

    /**
     * What an option takes, in words: the words of the checks of the screen, the values of a
     * switch or a list, the range of a number, else "another value".
     */
    private static function takes(Form $form, Field $field, string $name): string
    {
        if (isset(OptionsScreen::CHECKED[$name])) {
            return OptionsScreen::CHECKED[$name]['takes'];
        }

        $type = strtolower((string) $field->getAttribute('type'));
        if ($type === 'componentlayout') {
            return implode(' or ', array_keys(ComponentlayoutField::LAYOUTS));
        }
        if ($type === 'integer') {
            return 'a whole number from ' . $field->getAttribute('first') . ' to ' . $field->getAttribute('last');
        }
        if ($type === 'number' && $field->getAttribute('min') !== null && $field->getAttribute('max') !== null) {
            return 'a number from ' . $field->getAttribute('min') . ' to ' . $field->getAttribute('max');
        }
        // the name is one of the form (known()), never a word of the request
        $values = [];
        foreach ($form->getXml()?->xpath('//field[@name="' . $name . '"]/option/@value') ?: [] as $option) {
            $values[] = (string) $option;
        }

        return $values !== [] ? implode(' or ', $values) : 'another value';
    }

    /**
     * Runs something whose words are keys of the backend - the labels and the help of the
     * options - with the language file of the backend answering first.
     *
     * @param callable(): array<int, array<string, string>> $callback
     *
     * @return array<int, array<string, string>>
     */
    private static function inTheBackend(callable $callback): array
    {
        $translator = Container::translator();

        return (array) ($translator instanceof WordPressTranslator ? $translator->withTheBackend($callback) : $callback());
    }
}
