<?php

declare(strict_types=1);

namespace thefacereport\faceshapestylefinder\variables;

use craft\helpers\Template;
use thefacereport\faceshapestylefinder\services\StyleFinderService;
use Twig\Markup;

/**
 * Twig variable exposed as `craft.faceShapeStyleFinder`.
 *
 * Example usage:
 *   {{ craft.faceShapeStyleFinder.render() }}
 *   {% set shapes = craft.faceShapeStyleFinder.shapes() %}
 *   {% set oval = craft.faceShapeStyleFinder.guide('oval') %}
 *   {% set match = craft.faceShapeStyleFinder.classify([1, 1, 1, 1]) %}
 */
class StyleFinderVariable
{
    private StyleFinderService $service;

    public function __construct(?StyleFinderService $service = null)
    {
        $this->service = $service ?? new StyleFinderService();
    }

    /**
     * Return all 6 face shapes in canonical display order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function shapes(): array
    {
        return $this->service->getShapes();
    }

    /**
     * Return all 4 proportion questions and options.
     *
     * @return array<int, array<string, mixed>>
     */
    public function questions(): array
    {
        return $this->service->getQuestions();
    }

    /**
     * Look up the eyewear, hairstyle, and beard style guide for a single face shape.
     *
     * @return array<string, mixed>|null
     */
    public function guide(string $shape): ?array
    {
        return $this->service->getGuide($shape);
    }

    /**
     * Resolve 4 proportion answers (each 0, 1, or 2) against all 81 canonical paths.
     *
     * @param array<int, int|string> $answers
     *
     * @return array<string, mixed>|null
     */
    public function classify(array $answers): ?array
    {
        return $this->service->classify($answers);
    }

    /**
     * Render the self-contained offline interactive Face Shape Style Finder widget.
     *
     * @param array{
     *     title?: string,
     *     theme?: string,
     *     mode?: string,
     *     shape?: string,
     *     showTitle?: bool
     * } $options
     */
    public function render(array $options = []): Markup
    {
        $html = $this->service->renderHtml($options);

        if (class_exists(Template::class)) {
            return Template::raw($html);
        }

        return new Markup($html, 'UTF-8');
    }
}
