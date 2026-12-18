# Release Notes for Face Shape Style Finder

## 1.0.1 - 2026-12-18

### Changed
- `extra.developer` and `extra.developerUrl` in `composer.json` now name the publishing Craft Console organization (Known by One, https://knownbyone.com), as the Plugin Store requires. No code changes.

## 1.0.0 - 2026-12-15

### Added
- Initial release supporting Craft CMS 4 (`^4.0`) and Craft CMS 5 (`^5.0`).
- Bundled 100% offline face-shape proportion dataset (`src/data/style-finder-data.json`) with 4 proportion questions, all 81 lookup paths, and 6 complete style guides (Oval, Round, Square, Heart, Diamond, Oblong).
- Registered `craft.faceShapeStyleFinder` Craft Twig variable with `.shapes()`, `.questions()`, `.guide(slug)`, `.classify([q1, q2, q3, q4])`, and `.render(options)`.
- Registered matching Twig functions (`faceShapeStyleFinder()`, `faceShapeGuide()`, `faceShapeClassify()`, `faceShapeList()`).
- Self-contained offline widget renderer supporting Paper (light) and Obsidian (dark) themes, 4-question proportion finder, 6-shape quick switcher, and Eyewear / Hairstyles / Beard / Avoid tabs with zero external requests.
