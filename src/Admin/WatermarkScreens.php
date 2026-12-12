<?php
/**
 * @package     Sven.Bluege
 * @subpackage  eventgallery
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Svenbluege\Eventgallery\WordPress\Admin;

use Svenbluege\Eventgallery\Vendor\Joomla\Database\DatabaseInterface;
use Svenbluege\Eventgallery\Vendor\Joomla\Database\ParameterType;
use Svenbluege\Component\Eventgallery\Administrator\Library\Watermark\WatermarkListData;
use Svenbluege\Component\Eventgallery\Administrator\Library\Watermark\WatermarkPreview;
use Svenbluege\Component\Eventgallery\Administrator\Library\Watermark\WatermarkToolbars;
use Svenbluege\Component\Eventgallery\Site\Library\Container;
use Svenbluege\Component\Eventgallery\Site\Library\Factory\WatermarkFactory;
use Svenbluege\Component\Eventgallery\Site\Library\Form\Form;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark;
use Svenbluege\Component\Eventgallery\Site\Library\Watermark\WatermarkRecord;

defined('ABSPATH') || exit;

/**
 * What the views of the two watermark screens hand their templates on WordPress - what
 * View\Watermarks\HtmlView and View\Watermark\HtmlView of the component hand them on Joomla:
 * the watermarks in their order, whether the user may change the state, the form of a watermark
 * with its previews, and the toolbar as the definition of the shared code
 * (Watermark\WatermarkToolbars). concepts/watermarks.md.
 */
final class WatermarkScreens
{
    /**
     * The list: every watermark in its order (by position, then id), as Model\WatermarksModel
     * reads them.
     */
    public static function list(BackendView $view): void
    {
        $db = Container::get(DatabaseInterface::class);
        $ids = (array) $db->setQuery($db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName(WatermarkRecord::TABLE))
            ->order([$db->quoteName('ordering'), $db->quoteName('id')]))
            ->loadColumn();

        $factory = WatermarkFactory::getInstance();
        $view->items = array_values(array_filter(
            array_map(static fn ($id) => $factory->getWatermarkById((int) $id), $ids),
            static fn ($watermark): bool => $watermark instanceof Watermark
        ));
        $view->state = null;
        // the toggles, the star, the arrows and Publish and Unpublish for who may change the state
        $view->canChange = Screens::may('core.edit.state');
        $view->setToolbar(WatermarkToolbars::list($view->canChange));
    }

    /**
     * The form: the form engine over admin/forms/watermark.xml with Joomla's form control `jform`,
     * bound with the stored row - or with the posted fields of a save which was refused -, the
     * previews of the saved watermark on both samples and the task which renders them again from
     * the fields. An id nobody has leads back to the list with the note `notfound`.
     *
     * @param array<string, mixed>|null $posted the fields of a refused save
     * @param int|null                  $id     the watermark; null: the id of the address
     */
    public static function form(BackendView $view, ?array $posted = null, ?int $id = null): void
    {
        $id = $id ?? Screens::idOfTheRequest();
        $row = $id > 0 ? self::row($id) : null;
        if ($id > 0 && $row === null) {
            Screens::redirect(Notes::address('watermarks', 'notfound'));
        }

        $form = self::engineForm('watermark');
        $form->bind($posted ?? ($row ?? []));
        $form->setValue('id', null, $id);

        $view->form = $form;
        $view->item = $row ?? (object) ['id' => 0, 'name' => ''];
        $view->isNew = $id < 1;
        $view->state = null;

        $urls = Container::urlBuilder();
        $saved = $view->isNew ? null : WatermarkFactory::getInstance()->getWatermarkById($id);
        $view->previews = [];
        foreach (['landscape', 'portrait'] as $orientation) {
            $url = $saved instanceof Watermark
                ? WatermarkListData::previewUrl($saved)
                : $urls->url('index.php?option=com_eventgallery&view=watermarkpreview&mode=landscape&id=0', false);
            $view->previews[$orientation] = str_replace('mode=landscape', 'mode=' . $orientation, $url);
        }
        $view->previewTask = $urls->url('index.php?option=com_eventgallery&task=watermark.preview&id=' . $id, false);

        $view->setToolbar(WatermarkToolbars::form($view->isNew, (string) ($row->name ?? '')));
    }

    /**
     * What a save of a watermark refuses beside the rules of its form: an image which is no picture
     * below the upload folder (WatermarkPreview::safeImage(), the rule of the preview), since the
     * stored path is read later wherever a watermark is laid on an image (Paths::mediaFile()). The
     * image the record has stored already is kept as it is - an imported watermark whose picture
     * is not there yet is saved with its other fields.
     *
     * @param array<string, mixed> $data the filtered fields
     * @param int                  $id   the watermark; 0 for a new one
     *
     * @return string[] the sentences of what is refused
     */
    public static function refusals(array $data, int $id): array
    {
        $image = (string) ($data['image'] ?? '');
        if ($image === '' || WatermarkPreview::safeImage($image) !== null) {
            return [];
        }
        $row = $id > 0 ? self::row($id) : null;
        if ($row !== null && (string) $row->image === $image) {
            return [];
        }

        // the sentence of the transfer for a watermark without its picture: choose it in the form
        return [Container::translator()->t('COM_EVENTGALLERY_TRANSFER_NOTE_WATERMARK_IMAGE', (string) ($data['name'] ?? ''))];
    }

    /**
     * Save as Copy of a watermark: the posted fields named, unpublished and placed by the rules of
     * the record (WatermarkRecord::copy()).
     *
     * @param array<string, mixed> $data the filtered fields
     *
     * @return array<string, mixed>
     */
    public static function copy(array $data, int $id): array
    {
        return WatermarkRecord::copy($data, WatermarkRecord::names());
    }

    /**
     * The preview of the posted fields of the watermark form (the `preview` hook of its entry): of
     * the saved watermark of the address with what the form changed, its image only when the
     * posted one is a picture below the upload folder (WatermarkPreview::safeImage()), else the
     * stored one.
     *
     * @param int $id the watermark of the address; 0 for a new one
     */
    public static function preview(int $id): never
    {
        $stored = $id > 0 ? WatermarkFactory::getInstance()->getWatermarkById($id) : null;
        $stored = $stored instanceof Watermark ? $stored : null;
        $watermark = WatermarkPreview::watermarkOf(
            FormTasks::posted(),
            $stored !== null ? $id : 0,
            $stored !== null ? WatermarkPreview::imagePathOf($stored) : ''
        );

        Preview::send($watermark, Preview::orientation());
    }

    /**
     * A form of the backend through the engine, with the form control of Joomla's backend forms.
     *
     * @param string $xml the form below app/forms/admin, without its ending
     */
    public static function engineForm(string $xml): Form
    {
        $form = new Form('com_eventgallery.' . $xml, ['control' => 'jform']);
        if (!preg_match('/^[a-z][a-z0-9]*$/', $xml) || !$form->loadFile(\dirname(EVENTGALLERY_PLUGIN_FILE) . '/app/forms/admin/' . $xml . '.xml')) {
            throw new \RuntimeException('Event Gallery has no form of the backend named ' . esc_html($xml) . '.');
        }

        return $form;
    }

    private static function row(int $id): ?object
    {
        $db = Container::get(DatabaseInterface::class);

        return $db->setQuery($db->getQuery(true)
            ->select('*')
            ->from($db->quoteName(WatermarkRecord::TABLE))
            ->where($db->quoteName(WatermarkRecord::KEY) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER))
            ->loadObject() ?: null;
    }
}
