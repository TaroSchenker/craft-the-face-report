<?php

declare(strict_types=1);

namespace thefacereport\faceshapestylefinder\twig;

use craft\helpers\Template;
use thefacereport\faceshapestylefinder\services\StyleFinderService;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * Registers convenience Twig functions backed by the same offline StyleFinderService.
 */
class StyleFinderTwigExtension extends AbstractExtension
{
    private StyleFinderService $service;

    public function __construct(?StyleFinderService $service = null)
    {
        $this->service = $service ?? new StyleFinderService();
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('faceShapeStyleFinder', [$this, 'renderWidget']),
            new TwigFunction('faceShapeList', [$this, 'getShapes']),
            new TwigFunction('faceShapeGuide', [$this, 'getGuide']),
            new TwigFunction('faceShapeClassify', [$this, 'classify']),
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderWidget(array $options = []): Markup
    {
        $html = $this->service->renderHtml($options);

        if (class_exists(Template::class)) {
            return Template::raw($html);
        }

        return new Markup($html, 'UTF-8');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getShapes(): array
    {
        return $this->service->getShapes();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getGuide(string $shape): ?array
    {
        return $this->service->getGuide($shape);
    }

    /**
     * @param array<int, int|string> $answers
     *
     * @return array<string, mixed>|null
     */
    public function classify(array $answers): ?array
    {
        return $this->service->classify($answers);
    }
}
