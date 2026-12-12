<?php

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Factory;
use Svenbluege\Component\Eventgallery\Site\Library\Container;

defined('ABSPATH') || exit;

/**
 * The tags of the events, asked of the platform once per request (Port\TaxonomyInterface).
 *
 * @extends AbstractFactory<TagsFactory>
 */
class TagsFactory extends AbstractFactory
{
    /**
     * @var array<int|string, object[]> the tags by the id of their event; an event without a
     *      tag has an empty list, so it is not asked again
     */
    protected $_tags = [];

    /**
     * Searches and caches the tags for a folder
     *
     * @param $id
     * @return object[] the tags, each with the property tag_id
     */
    public function getTagsForFolderId($id) {
        if (!isset($this->_tags[$id])) {
            $this->_tags[$id] = Container::taxonomy()->tagsOfEvents([$id])[(int) $id] ?? [];
        }
        return $this->_tags[$id];
    }

    /*
     * We can prefill the cache for this class. This is helpful to prevent many small queries
     * if we call @getTagsForFolderId for many folders.
     */
    public function prefillCache($ids) {
        if ($ids == null || empty($ids)) {
            return;
        }

        $ids = array_diff($ids, array_keys($this->_tags));
        if (empty($ids)) {
            return;
        }

        foreach (Container::taxonomy()->tagsOfEvents($ids) as $id => $tags) {
            $this->_tags[$id] = $tags;
        }
    }

    public static function clear() {

        /**
         * @var TagsFactory $tagsFactory
         */
        $tagsFactory = self::getInstance();
        $tagsFactory->_tags = [];

        parent::clear();
    }
}
