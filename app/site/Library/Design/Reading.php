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
 * What reading a theme found: the theme, if every part passed, the problems which kept it from
 * passing and the notes about what was carried over from an older release. A problem and a
 * note are the key of a language string and the values its %s stand for.
 */
final class Reading
{
    /** @var array<int, array{key: string, args: string[]}> */
    public array $problems = [];

    /** @var array<int, array{key: string, args: string[]}> */
    public array $notes = [];

    public ?Theme $theme = null;

    public function problem(string $key, string ...$args): void
    {
        $this->problems[] = ['key' => $key, 'args' => $args];
    }

    public function note(string $key, string ...$args): void
    {
        $this->notes[] = ['key' => $key, 'args' => $args];
    }
}
