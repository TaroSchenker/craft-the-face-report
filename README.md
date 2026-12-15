# Face Shape Style Finder for Craft CMS

Add a 100% offline **Face Shape Style Finder** (4-question proportion quiz covering all 81 lookup paths + 6-shape eyewear, hairstyle, and beard guides) to any Craft CMS 4 or Craft CMS 5 site.

Built for eyewear boutiques, salons, barbershops, and editorial publications. The entire dataset (`src/data/style-finder-data.json`) is bundled locally inside the plugin — zero external API requests, zero photo uploads, zero third-party CDNs, and zero unsolicited frontend branding links.

## Requirements

- Craft CMS `^4.0` or `^5.0`
- PHP `>=8.0.2`

## Installation

```bash
composer require thefacereport/craft-face-shape-style-finder
php craft plugin/install face-shape-style-finder
```

## Twig Usage (`craft.faceShapeStyleFinder`)

### 1. Render the Interactive Widget

```twig
{# Default Paper (light) theme starting on the 4-question finder #}
{{ craft.faceShapeStyleFinder.render() }}

{# Dark Obsidian theme starting on the 6-shape quick switcher #}
{{ craft.faceShapeStyleFinder.render({
    title: 'Eyewear & Hair Style Finder',
    theme: 'dark',
    mode: 'browse',
    shape: 'oval'
}) }}
```

### 2. Query Shapes, Guides, and Classify Proportions in Server-Side Twig

```twig
{# List all 6 face shapes in canonical order #}
{% set shapes = craft.faceShapeStyleFinder.shapes() %}
{% for item in shapes %}
  <h3>{{ item.label }}</h3>
  <p>{{ item.description }}</p>
{% endfor %}

{# Look up a single shape guide #}
{% set oval = craft.faceShapeStyleFinder.guide('oval') %}
{% if oval %}
  <p>Best eyewear frames: {{ oval.eyewear.best|join(', ') }}</p>
  <p>Hairstyle balance: {{ oval.hairstyles.principle }}</p>
  <p>Beard balance: {{ oval.beards.goal }}</p>
{% endif %}

{# Classify a 4-question answer tuple (indices 0..2 for each question) #}
{% set match = craft.faceShapeStyleFinder.classify([1, 1, 1, 1]) %}
{% if match %}
  <p>Primary match: {{ match.label }}</p>
  {% if match.runnerUpLabel %}
    <p>Close secondary match: {{ match.runnerUpLabel }}</p>
  {% endif %}
{% endif %}
```

## Documentation & Resources

- Maintainer: [The Face Report](https://thefacereport.com/)
- Interactive Face Shape Tool: https://thefacereport.com/tools/face-shape
- Developer API & Documentation: https://thefacereport.com/developers
- Source Repository: https://github.com/TaroSchenker/craft-the-face-report
- License: MIT (`LICENSE.md`)
