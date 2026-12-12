<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Configuration;

/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('ABSPATH') || exit;

class General extends Configuration
{
    public function getAdminUserGroupId() {
        return $this->get('admin_usergroup', '8');
    }

    public function getDefaultUsergroup() {
        return $this->get('eventgallery_default_usergroup', [1]);
    }

    public function doShowUserGroupProtectedEventsInList() {
        return $this->get('show_usergroup_protected_events_in_list', 0) ==1;
    }

    public function doHideUserGroupProtectedEventsInList() {
        return !$this->doShowUserGroupProtectedEventsInList();
    }

    public function doUseCaching() {
        return $this->get('use_caching', 0) == 1;
    }

    /**
     * The colour scheme of the frontend: "template" (follow the template, the default), "light",
     * "dark" or "auto" (the visitor's preference). See MediaLoader::colorSchemeStyle().
     */
    public function getColorScheme(): string {
        return (string) $this->get('color_scheme', 'template');
    }

    /**
     * The share of the width of a list a row of an image list aims for at most, in percent: the
     * option "Height of a row on a narrow list" (concepts/frontend-lists.md). 10 to 100.
     */
    public function getNarrowRowShare(): int {
        return max(10, min(100, (int) $this->get('image_list_narrow_row_share', 50)));
    }

    public function isDownloadLogEnabled() {
        return $this->get('enable_downloadlog', 0) == 1;
    }

    public function getDefaultFolderTypeId() {
        return $this->get('default_folder_type_id', -1);
    }
}
