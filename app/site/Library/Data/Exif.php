<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2019 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Svenbluege\Component\Eventgallery\Site\Library\Data;

defined('ABSPATH') || exit;

/**
 * What the camera wrote down about an image, as the row of the image keeps it (the column
 * exif, JSON): the model, the focal length, the aperture, the exposure time, the ISO speed
 * and the date. Every image of a page has one (File\File), so this class only holds the
 * values; reading them from an image file is the work of ExifReader, when an image is
 * uploaded or synchronised.
 */
class Exif
{
    public $model = null;
    public $focallength = null;
    public $focallength35mm = null;
    public $fstop = null;
    public $exposuretime = null;
    public $iso = null;
    public $creation_date = null;
    public $has90DegreeRotation = false;
    public $orientation = null;

    public $hasError = false;

    public function __construct($jsonStringData = null) {
        if (isset($jsonStringData)) {
            $data = json_decode($jsonStringData);
            if (json_last_error() == JSON_ERROR_NONE) {
                $this->model = isset($data->model)?$data->model : null;
                $this->focallength = isset($data->focallength)?$data->focallength : null;
                $this->focallength35mm = isset($data->focallength35mm)?$data->focallength35mm : null;
                $this->fstop = isset($data->fstop)?$data->fstop : null;
                $this->exposuretime = isset($data->exposuretime)?$data->exposuretime : null;
                $this->iso = isset($data->iso)?$data->iso : null;
                $this->creation_date = isset($data->creation_date)?$data->creation_date : null;
                $this->hasError = isset($data->hasError)?$data->hasError : false;
            }
        }
    }

    public function toJson() {
        return json_encode($this);
    }
}
