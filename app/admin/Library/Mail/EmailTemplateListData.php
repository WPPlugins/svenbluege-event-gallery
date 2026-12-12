<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Administrator\Library\Mail;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\QueryInterface;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Mail\EmailTemplateRecord;
use Svenbluege\Component\Eventgallery\Site\Library\Manager\EmailTemplateManager;

defined('ABSPATH') || exit;

/**
 * What the page of the email templates shows, on every platform: the overview "Which mail is sent"
 * per mail and language of the site, the own templates grouped by mail, and which of them are
 * published but not sent. The view of Joomla and the screen of the WordPress plugin ask it. See
 * documentation_internal/concepts/mails.md, "The back end".
 */
final class EmailTemplateListData
{
    /**
     * The own templates as the list shows them: grouped by mail in the view; within a mail by
     * language, then as the mail picks them.
     */
    public static function query(DatabaseInterface $db): QueryInterface
    {
        return $db->getQuery(true)
            ->select('*')
            ->from(EmailTemplateRecord::TABLE)
            ->order([$db->quoteName('key'), $db->quoteName('language'), $db->quoteName('ordering'), $db->quoteName('id')]);
    }

    /** @return object[] the own templates in the order of query() */
    public static function rows(): array
    {
        $db = Container::get(DatabaseInterface::class);

        return (array) $db->setQuery(self::query($db))->loadObjectList();
    }

    /**
     * Which mail a buyer gets, for every mail purpose in every language of the site (the languages
     * port): the own template of that language, the own template for all languages, or the mail we
     * ship.
     *
     * The list below shows the rows which exist. It cannot show what is sent when there is no row,
     * and that is the normal case - so without this overview the mails of a shop are invisible
     * until somebody orders.
     *
     * Templates which are not published are part of it as well. They are not sent, but whoever
     * looks at "New Order, de-DE" has to see that a template for it already exists before starting
     * a second one.
     *
     * A template which cannot be rendered - one written for Smarty with something the template
     * engine of 7.0.0 does not know, a mistake nobody noticed - is marked: the mail sends the
     * standard mail in its place (EmailTemplateManager::sendMail()), and nobody would know why.
     *
     * @return array[] key => [
     *     'label'     => language key of the purpose,
     *     'all'       => templates for all languages ("*"), each ['id' => int, 'published' => bool,
     *                    'problem' => what the template engine says about it, or null],
     *     'allSent'   => the template for all languages which is sent, or null,
     *     'allCompeting' => how many templates for all languages are published,
     *     'languages' => [tag => [
     *         'state'           => own|all|default, what is sent,
     *         'id'              => the template which is sent (own, all),
     *         'defaultLanguage' => the language of the shipped mail which is sent (default),
     *         'templates'       => the templates of exactly this language, like 'all'
     *         'competing'       => how many of them are published: from 2 on only 'id' is sent
     *     ]]
     * ]
     */
    public static function overview(): array
    {
        $emailtemplateMgr = EmailTemplateManager::getInstance();

        $db = Container::get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'key', 'language', 'published', 'subject', 'body']))
            ->from($db->quoteName(EmailTemplateRecord::TABLE))
            ->order($db->quoteName('ordering') . ', ' . $db->quoteName('id'));
        $db->setQuery($query);

        $templates = [];
        $sent = [];
        foreach ($db->loadObjectList() as $row) {
            $templates[$row->key][$row->language][] = [
                'id' => (int)$row->id,
                'published' => $row->published == 1,
                'problem' => $emailtemplateMgr->getTemplateProblem($row->key, $row->language === '*' ? null : $row->language, $row->subject, $row->body),
            ];

            // like the mail does: of the published ones the first by ordering wins
            if ($row->published == 1 && !isset($sent[$row->key][$row->language])) {
                $sent[$row->key][$row->language] = (int)$row->id;
            }
        }

        // the languages of the site, sorted by their tag
        $languages = array_map('strval', array_keys(Container::languages()->all()));

        $overview = [];
        foreach ($emailtemplateMgr->getEmailtemplateKeys() as $key => $label) {
            $entries = [];

            foreach ($languages as $language) {
                if (isset($sent[$key][$language])) {
                    $entry = ['state' => 'own', 'id' => $sent[$key][$language]];
                } elseif (isset($sent[$key]['*'])) {
                    $entry = ['state' => 'all', 'id' => $sent[$key]['*']];
                } else {
                    $entry = ['state' => 'default', 'defaultLanguage' => $emailtemplateMgr->getDefaultBodyLanguage($key, $language)];
                }

                $entry['templates'] = $templates[$key][$language] ?? [];
                $entry['competing'] = count(array_filter($entry['templates'], static fn($template) => $template['published']));
                $entries[$language] = $entry;
            }

            $all = $templates[$key]['*'] ?? [];
            $overview[$key] = [
                'label' => $label,
                'all' => $all,
                'allSent' => $sent[$key]['*'] ?? null,
                'allCompeting' => count(array_filter($all, static fn($template) => $template['published'])),
                'languages' => $entries,
            ];
        }

        return $overview;
    }

    /**
     * The own templates per mail, in the order of the overview; a template of a mail the installed
     * version no longer knows still shows, in a group of its own named by its key. A mail without
     * templates has no group.
     *
     * @param array[]  $overview see overview()
     * @param iterable $items    the own templates in the order of query()
     * @return array<string, array{label: string, items: object[]}>
     */
    public static function groups(array $overview, iterable $items): array
    {
        $groups = [];
        foreach ($overview as $key => $purpose) {
            $groups[$key] = ['label' => $purpose['label'], 'items' => []];
        }
        foreach ($items as $item) {
            if (!isset($groups[$item->key])) {
                $groups[$item->key] = ['label' => (string)$item->key, 'items' => []];
            }
            $groups[$item->key]['items'][] = $item;
        }

        return array_filter($groups, static fn($group) => $group['items'] !== []);
    }

    /**
     * The templates which are sent: per mail the one for all languages and the own one of each
     * language.
     *
     * @param array[] $overview see overview()
     * @return array<int, true>
     */
    public static function sentIds(array $overview): array
    {
        $sentIds = [];
        foreach ($overview as $purpose) {
            if ($purpose['allSent'] !== null) {
                $sentIds[(int)$purpose['allSent']] = true;
            }
            foreach ($purpose['languages'] as $entry) {
                if ($entry['state'] === 'own') {
                    $sentIds[(int)$entry['id']] = true;
                }
            }
        }

        return $sentIds;
    }

    /**
     * Whether a template is published and still not sent: another published one of its mail and
     * language comes first.
     *
     * @param array<int, true> $sentIds see sentIds()
     */
    public static function isNotSent(object $item, array $sentIds): bool
    {
        return (int)$item->published === 1 && !isset($sentIds[(int)$item->id]);
    }
}
