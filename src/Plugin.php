<?php

declare(strict_types=1);

namespace thefacereport\faceshapestylefinder;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\web\twig\variables\CraftVariable;
use thefacereport\faceshapestylefinder\twig\StyleFinderTwigExtension;
use thefacereport\faceshapestylefinder\variables\StyleFinderVariable;
use yii\base\Event;

/**
 * Face Shape Style Finder plugin for Craft CMS 4 & 5.
 *
 * Registers the `craft.faceShapeStyleFinder` Twig variable (.shapes(),
 * .questions(), .guide('oval'), .classify([1, 1, 1, 1]), .render()) and
 * companion Twig functions backed by a bundled offline dataset.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = false;

    public bool $hasCpSection = false;

    public function init(): void
    {
        parent::init();

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('faceShapeStyleFinder', StyleFinderVariable::class);
            }
        );

        Craft::$app->view->registerTwigExtension(new StyleFinderTwigExtension());
    }
}
