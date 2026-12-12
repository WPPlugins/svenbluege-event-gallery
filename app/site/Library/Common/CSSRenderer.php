<?php

namespace Svenbluege\Component\Eventgallery\Site\Library\Common;

use Svenbluege\Component\Eventgallery\Site\Library\Common\Css\Breakpoint;

defined('ABSPATH') || exit;

class CSSRenderer
{

    /**
     * The style tag of the breakpoints of a list as a snippet of the component prints it:
     * scoped to the container of the page part which renders the list (the wrapper of a
     * component page, the container of a content tag), so the columns set for the page never
     * reach a module of the same layout beside it; nothing without a scope, which is a module
     * - a module prints its own rules with a class of its own (mod_eventgallery_event,
     * mod_eventgallery_events). Until 7.0.0 the snippets printed the rules of the page
     * unscoped, and they hit every module of the layout on the page.
     *
     * @param string|null $scope the selector of the container, null in a module
     * @param string|null $json the breakpoints of the breakpoint editor
     * @param string $context the selector of the list wrapper the columns are written on
     */
    public static function renderStyleTagIn(?string $scope, ?string $json, string $context): string {
        $rules = self::rulesIn($scope, $json, $context);

        return $rules === '' ? '' : "<style>$rules</style>";
    }

    /**
     * The rules of renderStyleTagIn() without their tag: what a template hands to the page with
     * $this->showBreakpoints() (concepts/output-contract.md), and where the page prints them is
     * the platform's (Port\PageStylesInterface). '' in a module, which has no scope, and
     * without breakpoints.
     *
     * @param string|null $scope the selector of the container, null in a module
     * @param string|null $json the breakpoints of the breakpoint editor
     * @param string $context the selector of the list wrapper the columns are written on
     */
    public static function rulesIn(?string $scope, ?string $json, string $context): string {
        if ($scope === null || $scope === '') {
            return '';
        }

        return self::rules($json, $scope . ' ' . $context);
    }

    /**
     * The style tag of the breakpoints of a list, or nothing when there are none: the
     * grid of the list then fits as many columns as --eg-tile-min allows.
     *
     * @param string|null $json the breakpoints of the breakpoint editor
     * @param string $context the selector of the list wrapper the columns are written on
     */
    public static function renderStyleTag(?string $json, string $context): string {
        $rules = self::rules($json, $context);

        return $rules === '' ? '' : "<style>$rules</style>";
    }

    /**
     * The rules of the breakpoints of a list as CSS, '' when there are none: whole numbers of
     * the breakpoint editor and the selector the caller wrote.
     *
     * @param string|null $json the breakpoints of the breakpoint editor
     * @param string $context the selector of the list wrapper the columns are written on
     */
    public static function rules(?string $json, string $context): string {
        $renderer = new CSSRenderer();

        if (empty($json)) {
            return '';
        }

        try {
            return $renderer->renderBreakpoints($renderer->parseJSON($json), $context);
        } catch (\InvalidArgumentException $e) {

        }
        return '';
    }
    /**
     * @param Breakpoint[] $breakpoints
     * @param string $context
     * @return string
     */
    public function renderBreakpoints(array $breakpoints, string $context): string {
        $css = [];

        foreach ($breakpoints as $breakpoint) {
            $css[] = $this->renderBreakpoint($breakpoint, $context);
        }

        return implode(PHP_EOL . PHP_EOL, $css);

    }

    /**
     * The media query of one breakpoint: from its width on, the list wrapper carries the
     * number of columns as --eg-columns and --eg-tile-min: 0px, which the grid of the list
     * reads (repeat(var(--eg-columns, auto-fill), minmax(min(100%, var(--eg-tile-min)), 1fr))
     * in components/tile.less) - so a configured breakpoint always wins over the auto-fill
     * default. Until 7.0.0 the rule wrote a width on every tile.
     *
     * @param Breakpoint $breakpoint the breakpoint
     * @param string $context the selector of the list wrapper
     * @return string the rule with its media query
     */
    public function renderBreakpoint(Breakpoint $breakpoint, string $context): string
    {
        return sprintf(
            '@media (min-width: %dpx) {%s {--eg-columns: %d; --eg-tile-min: 0px;}}',
            $breakpoint->width,
            $context,
            max(1, $breakpoint->itemsPerRow)
        );
    }


    /**
     * @param string $json
     * @return Breakpoint[]
     * @throws JsonException
     * @throws \InvalidArgumentException
     */
    public function parseJSON(string $json): array
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!isset($data['breakpoints'])) {
            throw new \InvalidArgumentException('JSON is valid, but there are no breakpoints');
        }

        return array_map(function(array $item) {
            if (!array_key_exists('width', $item) || !array_key_exists('itemsPerRow', $item)) {
                throw new \InvalidArgumentException('Missing required fields for width or itemsPerRow');
            }

            if ($item['width'] === null || $item['itemsPerRow'] === null) {
                throw new \InvalidArgumentException('Missing required fields values for width or itemsPerRow');
            }

            $breakpoint = new Breakpoint();
            $breakpoint->width = (int)$item['width'];
            $breakpoint->itemsPerRow = (int)$item['itemsPerRow'];
            return $breakpoint;
        }, $data['breakpoints']);
    }

}