<?php
/**
 * @package     Sven.Bluege
 * @subpackage  com_eventgallery
 *
 * @copyright   Copyright (C) 2005 - 2026 Sven Bluege All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace Svenbluege\Component\Eventgallery\Site\Library\Page;

use Svenbluege\Component\Eventgallery\Site\Library\Port\DocumentInterface;

defined('ABSPATH') || exit;

/**
 * What a page tells the document, written down: the title, the description, the meta tags,
 * the Open Graph properties, the canonical address and the steps of the breadcrumbs, in the
 * order the page said them. A page assembler writes into a Head where a view of Joomla wrote
 * into the document, and hands it over with its answer (Render::head()); the shell tells the
 * document of the platform when it applies the answer (applyTo()).
 *
 * It is a document port itself, so code which writes a head through the port
 * (Helper\OpenGraph) can write into it. The two questions of the port - the name of the site,
 * and the description as it stands now - are the platform's to answer: a page which asks them
 * makes its head over the document of the platform (the document port of the container), and
 * the description is then what the page said last, else what the platform knows for the page
 * of the request. A head without a document answers both with nothing.
 */
final class Head implements DocumentInterface
{
    /**
     * Every order in the order it came: ['setTitle', title], ['setMeta', name, content], ...
     *
     * @var array<int, array<int, string>>
     */
    private array $told = [];

    private ?string $description = null;

    /**
     * @param DocumentInterface|null $platform the document of the platform, for a page which
     *                                         asks for the name of the site or the description
     */
    public function __construct(private readonly ?DocumentInterface $platform = null)
    {
    }

    public function siteName(): string
    {
        return (string) $this->platform?->siteName();
    }

    public function setTitle(string $title): void
    {
        $this->told[] = ['setTitle', $title];
    }

    public function description(): string
    {
        return $this->description ?? (string) $this->platform?->description();
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
        $this->told[] = ['setDescription', $description];
    }

    public function setMeta(string $name, string $content): void
    {
        $this->told[] = ['setMeta', $name, $content];
    }

    public function setOpenGraph(string $property, string $content): void
    {
        $this->told[] = ['setOpenGraph', $property, $content];
    }

    public function setCanonical(string $url): void
    {
        $this->told[] = ['setCanonical', $url];
    }

    public function addBreadcrumb(string $name, string $url = ''): void
    {
        $this->told[] = ['addBreadcrumb', $name, $url];
    }

    /**
     * What the page said, in its order: each entry the name of the method of the document
     * port and its arguments.
     *
     * @return array<int, array<int, string>>
     */
    public function told(): array
    {
        return $this->told;
    }

    /**
     * Tells a document what the page said, order for order.
     */
    public function applyTo(DocumentInterface $document): void
    {
        foreach ($this->told as $order) {
            $method = array_shift($order);
            $document->$method(...$order);
        }
    }
}
