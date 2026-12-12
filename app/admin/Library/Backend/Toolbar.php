<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Backend;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Quoted;

defined('ABSPATH') || exit;

/**
 * The toolbar of a screen of the backend as data: its title with an icon, and its buttons by
 * kind, each with its task, and the group *Actions* for the buttons which act on the checked rows
 * of a list. A view builds the definition and hands it to the platform
 * (Common\BackendViewContextInterface::setToolbar()), which makes its own toolbar of it: Joomla the
 * toolbar of the document with the calls a view made before (Platform\Joomla\JoomlaToolbar). So
 * the toolbar of a screen is shared code, and a platform needs no class per screen.
 *
 * The title, the labels and the question of a delete are language keys, the address of a link
 * an internal address (index.php?option=com_eventgallery&view=...); the platform translates and
 * routes them. A definition holds what the user may use: a view leaves out the buttons a user
 * without the permission would only be refused for (canChange). See
 * documentation_internal/architecture/component-backend.md, "Lists and toolbars".
 */
final class Toolbar
{
    /**
     * The kinds of button: a new record, the actions on the checked rows (edit, publish,
     * unpublish, delete), a plain button which posts its task with its own label and icon
     * (standard: In the shop of the events), the button which opens the batch dialog of the page
     * (batch), a link to another page, the options of the component, the buttons of a form (apply
     * is Save, save is Save & Close, save2copy, cancel is Close), a task which asks before it runs,
     * with or without a checked row (confirm), a button which copies the text of an element of the page
     * (copy), and the help of the screen (help).
     */
    public const KINDS = ['new', 'edit', 'publish', 'unpublish', 'delete', 'standard', 'batch', 'link', 'options', 'apply', 'save', 'save2copy', 'cancel', 'confirm', 'copy', 'help'];

    /**
     * The kinds which need no task: a link and the help have an address, the options are the
     * platform's, the batch dialog posts its own task, a copy runs in the page.
     */
    private const WITHOUT_TASK = ['link', 'options', 'batch', 'copy', 'help'];

    /** What a button may say besides its kind and its task. */
    private const OPTIONS = ['label', 'icon', 'url', 'message', 'listCheck', 'messageArgs', 'count', 'danger', 'name', 'id', 'target', 'describedby', 'done', 'header', 'width', 'height'];

    /** A language key: the question of a delete or a confirm, the words of a copy. */
    private const KEY = '/^[A-Z][A-Z0-9_]+$/';

    /** @var array<int, array<string, mixed>> */
    private array $items = [];

    /**
     * @param string   $title     the language key of the title
     * @param string[] $titleArgs what the title names ("Watermark: %s")
     * @param string   $icon      the icon of the title
     */
    public function __construct(
        private readonly string $title,
        private readonly array $titleArgs = [],
        private readonly string $icon = 'generic.png'
    ) {
    }

    public function title(): string
    {
        return $this->title;
    }

    /** @return string[] */
    public function titleArgs(): array
    {
        return $this->titleArgs;
    }

    public function icon(): string
    {
        return $this->icon;
    }

    /**
     * Adds a button at the end.
     *
     * @param string               $kind    one of KINDS
     * @param string               $task    the task the button posts, e.g. watermark.add
     * @param array<string, mixed> $options label (a key; the platform's word for the kind when
     *                                      left out), icon and url (a link; the help has a web
     *                                      address), name (a link or a confirm whose name in the
     *                                      toolbar is not its icon: edit-event with the icon edit,
     *                                      reset-hits with the icon refresh; a standard button
     *                                      whose name is not its task: mainimage of
     *                                      files.ismainimage), message (the
     *                                      question of a delete or a confirm, a key) with
     *                                      messageArgs (what the question names), listCheck (the
     *                                      button needs a checked row); a confirm also count (the
     *                                      number its question names: the platform translates
     *                                      it as a plural, the key with _1 for one) and danger
     *                                      (red, a task which deletes); a copy: name and id of the
     *                                      button, target (the id of the element whose text it
     *                                      copies), describedby (the id of the sentence which says
     *                                      what it copies) and done (a key, what it says when it
     *                                      has copied); the batch dialog: header (the key of its
     *                                      heading), target (the id of the template of its content,
     *                                      `#joomla-dialog-batch`), width and height (CSS lengths)
     */
    public function add(string $kind, string $task = '', array $options = []): self
    {
        $this->items[] = self::button($kind, $task, $options);

        return $this;
    }

    /**
     * Adds the group *Actions*: the buttons which act on the checked rows of a list, behind one
     * button which needs a checked row.
     *
     * @param array<int, array<string, mixed>> $buttons made by button()
     * @param string                           $label   the language key of the group
     */
    public function addActions(array $buttons, string $label = 'JTOOLBAR_CHANGE_STATUS'): self
    {
        foreach ($buttons as $button) {
            if (!\is_array($button) || !\in_array($button['kind'] ?? null, self::KINDS, true)) {
                throw new \InvalidArgumentException('The group Actions holds buttons made by Toolbar::button().');
            }
        }

        $this->items[] = ['kind' => 'actions', 'label' => $label, 'buttons' => array_values($buttons)];

        return $this;
    }

    /**
     * A button as data: kind, task, label, name, icon, url, message, listCheck; a confirm also
     * messageArgs, count and danger, a copy also id, target, describedby and done, the batch dialog also header,
     * target, width and height.
     *
     * @param array<string, mixed> $options see add()
     * @return array<string, mixed>
     */
    public static function button(string $kind, string $task = '', array $options = []): array
    {
        if (!\in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException('A toolbar has no button of the kind ' . json_encode($kind, Quoted::FLAGS) . '.');
        }
        $unknown = array_diff(array_keys($options), self::OPTIONS);
        if ($unknown !== []) {
            throw new \InvalidArgumentException('A button of a toolbar says nothing of ' . json_encode(array_values($unknown), Quoted::FLAGS) . '.');
        }
        if ($task === '' && !\in_array($kind, self::WITHOUT_TASK, true)) {
            throw new \InvalidArgumentException('A button ' . json_encode($kind, Quoted::FLAGS) . ' posts a task.');
        }
        // the question is a language key, never a literal and never empty: an empty one deletes
        // without asking (component-backend.md, "Lists and toolbars")
        if (\in_array($kind, ['delete', 'confirm'], true) && !preg_match(self::KEY, (string) ($options['message'] ?? ''))) {
            throw new \InvalidArgumentException('A button ' . json_encode($kind, Quoted::FLAGS) . ' asks its question with a language key.');
        }
        if ($kind === 'link' && (($options['icon'] ?? '') === '' || ($options['label'] ?? '') === '' || ($options['url'] ?? '') === '')) {
            throw new \InvalidArgumentException('A link of a toolbar has an icon, a label and an address.');
        }
        if ($kind === 'standard' && (($options['icon'] ?? '') === '' || ($options['label'] ?? '') === '')) {
            throw new \InvalidArgumentException('A standard button of a toolbar has an icon and a label.');
        }
        // the dialog shows the content of a template of the page, named by its id
        if ($kind === 'batch' && (($options['label'] ?? '') === '' || !preg_match(self::KEY, (string) ($options['header'] ?? ''))
                || !preg_match('/^#[a-z][a-z0-9-]*$/', (string) ($options['target'] ?? '')))) {
            throw new \InvalidArgumentException('A batch button has a label, the key of its heading and the id of its template.');
        }
        if ($kind === 'confirm' && (($options['icon'] ?? '') === '' || ($options['label'] ?? '') === '')) {
            throw new \InvalidArgumentException('A confirm button has an icon and a label.');
        }
        if ($kind === 'help' && !preg_match('~^https?://~', (string) ($options['url'] ?? ''))) {
            throw new \InvalidArgumentException('The help of a toolbar is a web address.');
        }
        if ($kind === 'copy') {
            foreach (['name', 'id', 'target', 'describedby'] as $name) {
                if (!preg_match('/^[a-z][a-z0-9-]*$/', (string) ($options[$name] ?? ''))) {
                    throw new \InvalidArgumentException('A copy button names its ' . json_encode($name, Quoted::FLAGS) . ' as an id of the page.');
                }
            }
            if (!preg_match(self::KEY, (string) ($options['label'] ?? '')) || !preg_match(self::KEY, (string) ($options['done'] ?? ''))) {
                throw new \InvalidArgumentException('A copy button says its label and what it did with language keys.');
            }
        }

        $button = [
            'kind' => $kind,
            'task' => $task,
            'label' => isset($options['label']) ? (string) $options['label'] : null,
            'name' => isset($options['name']) ? (string) $options['name'] : null,
            'icon' => isset($options['icon']) ? (string) $options['icon'] : null,
            'url' => isset($options['url']) ? (string) $options['url'] : null,
            'message' => isset($options['message']) ? (string) $options['message'] : null,
            'listCheck' => (bool) ($options['listCheck'] ?? false),
        ];
        // what only a confirm, a copy and the batch dialog say: the other buttons keep the shape they had
        if ($kind === 'batch') {
            foreach (['header', 'target', 'width', 'height'] as $name) {
                $button[$name] = isset($options[$name]) ? (string) $options[$name] : null;
            }
        }
        if ($kind === 'confirm') {
            $button['messageArgs'] = array_map('strval', array_values((array) ($options['messageArgs'] ?? [])));
            $button['count'] = isset($options['count']) ? (int) $options['count'] : null;
            $button['danger'] = (bool) ($options['danger'] ?? false);
        }
        if ($kind === 'copy') {
            foreach (['name', 'id', 'target', 'describedby', 'done'] as $name) {
                $button[$name] = (string) $options[$name];
            }
        }

        return $button;
    }

    /**
     * The buttons and groups in their order: a button as button() gives it, the group as
     * ['kind' => 'actions', 'label' => ..., 'buttons' => [...]].
     *
     * @return array<int, array<string, mixed>>
     */
    public function items(): array
    {
        return $this->items;
    }
}
