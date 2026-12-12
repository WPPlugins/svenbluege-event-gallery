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
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\FlickrAccountFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\ImageTypeSetFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\S3AccountFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\FlickrFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\GooglePhotosSharedPageFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\LocalFolder;
use Svenbluege\Component\Eventgallery\Site\Library\Folder\S3Folder;
use Svenbluege\Component\Eventgallery\Site\Library\Port\TaxonomyStoreInterface;

defined('ABSPATH') || exit;

/**
 * The options a filter of the event list and of the image list adds to the options of its XML
 * (the type `eventsfilter` with its `kind`), as data: a value with a language key and its
 * arguments, or a value with a text which is printed as it is (the name of a format set).
 *
 * - `source`: the sources of an event by the words of their badges, as the column foldertypeid
 *   stores them (SOURCES) - only those whose folder class the platform has;
 * - `formatset`: the format sets in the order of the set list;
 * - `account`: the S3 and Flickr accounts as "S3: name" / "Flickr: name" with the values
 *   `s3:<id>` / `flickr:<id>`, which Event\EventListQuery reads - only where the platform has
 *   the factories of the accounts; the WordPress plugin does without them;
 * - `category`: the categories of the taxonomy store, published or not, in the order of the tree,
 *   each with "- " per level below the top, as the category field of Joomla writes them;
 * - `tag`: the published tags of the taxonomy store in the order of the tree, written the same way.
 *
 * The form engine (Form\EventsfilterField) and the field of Joomla (Field\EventsfilterField) ask
 * this class, so both print the same options; the field of Joomla keeps Joomla's own list for the
 * kind `tag`. A test hands its own sets, accounts and terms in through the container. See documentation_internal/architecture/form-engine.md,
 * "The controls".
 */
final class ListFilterOptions
{
    /**
     * The sources of an event as the column foldertypeid stores them (the ids of LocalFolder,
     * S3Folder, FlickrFolder and GooglePhotosSharedPageFolder) => the word of the badge. The
     * numbers are the stored ones: the classes of the sources load only with the libraries of
     * the platform, and a platform without a source still names the rows which have it.
     */
    public const SOURCES = [
        0 => 'COM_EVENTGALLERY_EVENTS_SOURCE_LOCAL',
        3 => 'COM_EVENTGALLERY_EVENTS_SOURCE_S3',
        2 => 'COM_EVENTGALLERY_EVENTS_SOURCE_FLICKR',
        5 => 'COM_EVENTGALLERY_EVENTS_SOURCE_GOOGLEPHOTOS',
    ];

    /** The folder class of every source of SOURCES: a platform without the class offers no filter for it. */
    private const SOURCE_CLASSES = [
        0 => LocalFolder::class,
        3 => S3Folder::class,
        2 => FlickrFolder::class,
        5 => GooglePhotosSharedPageFolder::class,
    ];

    /** The kinds this class answers. */
    public const KINDS = ['source', 'formatset', 'account', 'category', 'tag'];

    /** The states of a category the kind `category` lists: published and unpublished, not trashed or archived. */
    private const CATEGORY_STATES = [0, 1];

    /** The sources of the accounts: the word of the value => the key of "S3: name". */
    private const ACCOUNT_KEYS = [
        's3' => 'COM_EVENTGALLERY_EVENTS_FILTER_ACCOUNT_S3',
        'flickr' => 'COM_EVENTGALLERY_EVENTS_FILTER_ACCOUNT_FLICKR',
    ];

    /** @var callable(): array<int|string, string> */
    private $sets;

    /** @var array<string, callable(): array<int|string, string>> */
    private array $accounts;

    /** the taxonomy store of the terms; null: the one of the container, asked when a kind needs it */
    private ?TaxonomyStoreInterface $taxonomy;

    /**
     * @param null|callable(): array<int|string, string>                $sets     the format sets, id => name, in the
     *                                                                            order of the set list; null: the factory
     * @param null|array<string, callable(): array<int|string, string>> $accounts the accounts by source (`s3`,
     *                                                                            `flickr`), id => name; null: the
     *                                                                            factories the platform has
     * @param TaxonomyStoreInterface|null                               $taxonomy the categories and the tags; null: the
     *                                                                            taxonomy store of the container
     */
    public function __construct(?callable $sets = null, ?array $accounts = null, ?TaxonomyStoreInterface $taxonomy = null)
    {
        $this->taxonomy = $taxonomy;
        $this->sets = $sets ?? static function (): array {
            $names = [];
            foreach (ImageTypeSetFactory::getInstance()->getImageTypeSets(false) as $set) {
                $names[$set->getId()] = (string) $set->getName();
            }

            return $names;
        };
        $this->accounts = $accounts ?? self::accountsOfThePlatform();
    }

    /** The options of the request: the ones a test put into the container, else the platform's. */
    public static function current(): self
    {
        return Container::has(self::class) ? Container::get(self::class) : new self();
    }

    /**
     * The options of a kind, in their order.
     *
     * @return array<int, array{value: string, key?: string, args?: string[], text?: string}>
     *         key and args: a language key with what it names; text: printed as it is
     */
    public function options(string $kind): array
    {
        $options = [];
        switch ($kind) {
            case 'source':
                foreach (self::SOURCES as $id => $key) {
                    if (!class_exists(self::SOURCE_CLASSES[$id])) {
                        continue;
                    }
                    $options[] = ['value' => (string) $id, 'key' => $key, 'args' => []];
                }
                break;

            case 'formatset':
                foreach (($this->sets)() as $id => $name) {
                    $options[] = ['value' => (string) $id, 'text' => (string) $name];
                }
                break;

            case 'account':
                foreach (self::ACCOUNT_KEYS as $source => $key) {
                    if (!isset($this->accounts[$source])) {
                        continue;
                    }
                    foreach (($this->accounts[$source])() as $id => $name) {
                        $options[] = ['value' => $source . ':' . (int) $id, 'key' => $key, 'args' => [(string) $name]];
                    }
                }
                break;

            case 'category':
                foreach ($this->taxonomy()->categories() as $category) {
                    if (\in_array((int) $category['published'], self::CATEGORY_STATES, true)) {
                        $options[] = ['value' => (string) $category['id'], 'text' => self::indented($category)];
                    }
                }
                break;

            case 'tag':
                foreach ($this->taxonomy()->tags() as $tag) {
                    if ((int) $tag['published'] === 1) {
                        $options[] = ['value' => (string) $tag['id'], 'text' => self::indented($tag)];
                    }
                }
                break;

            default:
                throw new \InvalidArgumentException('A filter of a list has no options of the kind ' . json_encode($kind, Quoted::FLAGS) . '.');
        }

        return $options;
    }

    private function taxonomy(): TaxonomyStoreInterface
    {
        return $this->taxonomy ??= Container::taxonomyStore();
    }

    /**
     * The title of a term with "- " per level below the top, as Joomla's options of the categories
     * and of the tags write it.
     *
     * @param array{title: string, level: int} $term
     */
    private static function indented(array $term): string
    {
        return str_repeat('- ', max(0, (int) $term['level'] - 1)) . (string) $term['title'];
    }

    /**
     * The accounts of the factories the platform has: Joomla has both, the WordPress plugin
     * neither (build-manifest.json, "expectedMissing").
     *
     * @return array<string, callable(): array<int|string, string>>
     */
    private static function accountsOfThePlatform(): array
    {
        $accounts = [];
        foreach (['s3' => S3AccountFactory::class, 'flickr' => FlickrAccountFactory::class] as $source => $factory) {
            if (!class_exists($factory)) {
                continue;
            }
            $accounts[$source] = static function () use ($factory): array {
                $names = [];
                foreach ($factory::getInstance()->getAccounts() as $account) {
                    $names[(int) $account->getId()] = (string) $account->getName();
                }

                return $names;
            };
        }

        return $accounts;
    }
}
