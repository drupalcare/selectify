# Changelog

All notable changes to the Selectify module will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.1.3] — 2027-01-01

### Fixed

- Opening a page no longer sends change events from the widgets. A Views filter that submits itself could reload the page without a choice. One choice now sends one `change` and one `input` event on the select, also with Clear All, and a choice refused at the maximum, or the option already chosen in a single select, sends none. Before, some choices sent them two or three times.
- Clear All, closing the list and choosing an option that then leaves the list no longer leave the widget pointing at that option for screen readers. The announced number of selected options no longer counts "- Any -" or "- None -".
- The tags and searchable widgets no longer show a remove button next to "- Any -" or "- None -".

## [2.1.2] — 2026-12-31

### Added

- Support for Default Admin, the administration theme added to Drupal core in 11.5. Selectify fields take the height, corners, chevron and focus ring of the theme's own fields. With the Neutral accent they also use the theme's colors, including its dark mode. Another Selectify accent, if one is chosen, stays.
- Views exposed filters: a "Maximum choices" setting for filters that allow many values, per filter or one number site-wide. Visitors see the same "You can only select up to" message as on content forms. Empty means no limit, so existing sites do not change. The limit works in the browser; it does not check values typed into the page address.

### Fixed

- Drupal 11.5 and 12: a dropdown list opened at the edge of the page, not under its field, in every theme. These versions order stylesheets only by declared dependencies, and the shared dropdown stylesheet did not declare that it needs the base one. The order on Drupal 10 does not change.
- A click on a field's label could open the browser's own list next to the widget. It now moves focus to the Selectify field. On content forms the label was not linked to the field at all, so a click did nothing.
- Dual list on content forms: screen readers announce the field's label. The widget pointed to an element that was not on the page.
- The Clear All bar and the search field no longer cover the option that has keyboard focus.
- Dropdown with checkbox, one value, in a Views filter: Clear All reset the filter to "- Any -" but left the old option ticked. Choosing another option also left the old row marked as selected.
- Dropdown with checkbox: a click anywhere in an option's row, and Enter or Space on it, now ticks the option. Only the text and the checkbox responded before.
- Dropdown with checkbox: the toggles no longer show through the Clear All bar while the list scrolls.
- Dropdown with checkbox, limited number of values: the "You can only select up to" message shows when someone tries to pick one more, as in the other widgets. It showed on the last allowed choice, and then not at all. The limit also applies as soon as a saved form opens, and Clear All lifts it fully.
- The widget templates no longer use the Twig `spaceless` filter, which is deprecated since Twig 3.12. The HTML does not change.
- Dropdown with search and Dual list, one value, in a Views filter: Clear All also clears the search text, so every option shows again.
- A list opened again right after it closed no longer disappears.
- Pages with a Views exposed form follow a change of the Selectify settings without a manual cache clear.
- Settings: setting a view display back to "None" is saved. The old widget stayed before.
- Keyboard: the search fields accept a space, so "New York" can be found.
- Keyboard: the arrow keys move through the options that a search leaves in the list. They stopped at hidden options before.
- Keyboard: moving through a list no longer announces the focused option to screen readers as selected.
- Keyboard: Escape closes the list and keeps focus on the field. It no longer collapses Drupal's admin sidebar or closes a dialog around the field at the same time.
- Keyboard: after an option is chosen or a tag is removed, focus stays in the widget. The arrow keys also open a closed list, and both sides of the dual list work without a mouse.
- The search icon is centered in the search field at every field height.
- When a search finds nothing, the message is text only. The second, crossed search icon is gone.
- Views exposed filters: the dropdown, tags, checkbox and searchable widgets no longer print `class` and `data-drupal-selector` twice on the widget, which is invalid HTML. Browsers already used only the first copy, so nothing changes on the page.

### Changed

- `Drupal.selectify.closeDropdown()` takes one argument, the list. The second one, the element to focus, is ignored: focus returns to the widget, and only when it was inside the list.
- Browser tests cover the five widgets on a content form, with a mouse and with a keyboard.

## [2.1.1] — 2026-11-27

Covers everything since 2.1.0, the last published release.

- Admin pages: checked radios and checkboxes were invisible on sites upgraded from before 2.0.2, which never got the admin color settings. An update sets them to the install defaults (neutral, light), and the checked color now falls back to the text color when no palette is loaded.
- Select, button and toggle fallbacks: three `var()` chains that ended in a comma list now nest properly and end in their literal color (`#999`, `#f8f8f8`, `currentColor`).
- Styles read the current Solo region color names (`--r-background`, `--r-text`, `--r-border`, button names) first and the 1.x short names second.
- Extend and Appearance pages: every module and theme description is a short, professional statement that begins with a verb; credits, links and version notes moved out of the info files.
- New Selectify logo in the settings page header.

## [2.1.0] - 2026-11-03

### Changed
- **The widgets have a modern look.** Dropdown, searchable, tags, dropdown
  checkbox and dual list get rounded option rows with an accent bar on the
  selected option, pill chips with a 24px remove button, a soft open animation,
  one focus ring style, forced-colors and reduced-motion support. Every
  `--selectify-*` variable keeps its name, so theme and site overrides keep
  working. On Olivero the gray box around each widget is gone.
- **Better accent colors, for every site.** All 14 accent palettes (7 colors,
  light and dark) and the default colors were retuned for comfort and
  readability: solid fields, soft two-stop gradients, clearer focus rings and
  lines. Each color stays in its own family, so the accent a site picked still
  looks like itself, only more polished, with nothing to configure. No variable
  was added, renamed or removed, and any color a site overrides stays exactly as
  it is.
- **Radio and checkbox toggles move smoothly ("Glide").** The knob is one solid
  color and slides without the overshoot bounce; the accent fills the track as
  it moves; the check mark rides the knob and draws in after it lands, in the
  accent color instead of a fixed green. No grow on hover. Focus shows a ring
  with a soft halo. Traditional (box) style gets the same check mark, drawn
  in. Works right-to-left, in forced colors, and with reduced motion (instant).
  The toggle no longer reads `--selectify-checkbox-check-circle`,
  `--selectify-checkbox-checked-circle`, the `--selectify-*-transition-easing`
  curve or the `--selectify-*-icon-left-unchecked` and
  `--selectify-*-icon-right-checked` offsets; they are still defined.
- The settings form is regrouped into three chapters (Look, Where Selectify
  runs, Select widgets) with a header band and a live preview. Accent swatches
  show their color name and can be reached by keyboard and screen reader.
  Widget options use short names ("Dropdown", "Tags", ...) with a description
  list; "Page Control Settings" is now "Pages". No setting, key or value
  changed.
- Settings form help texts and descriptions were reworded. Sites that
  translate the admin interface need to translate the changed strings again.

### Removed
- The hover-only accent tooltip script (`js/selectify-settings-script.js`);
  color names are now visible text.

### Added
- The dropdown checkbox field stays on one line: it names the first two
  choices and counts the rest in a "+N" chip. Hovering the chip lists the
  hidden choices, and screen readers hear "and N more".
- Opt out per checkbox or radio: add `data-selectify-skip` to the element's
  `#attributes` and Selectify leaves the input and its wrapper unstyled, for
  modules that draw their own control (see `selectify.api.php`).

### Fixed
- The CSS passes the project's own stylelint configuration, which had never
  been run. The property-order list now puts `all` first, so a fix can no
  longer move `all: unset` below the declarations it would erase.

## [2.0.3] - 2026-02-22

### Added
- **Documentation (README and project page):**
  - "Who is this for?" note for site builders, themers, and developers.
  - Clear All button behavior: when shown (typically 4+ options), hidden for
    small lists (e.g. Sort by, Order, Items per page), reset-to-"All" or
    deselect-all, and hide-after-clear.
  - RTL and LTR support: CSS logical properties for correct layout in both
    directions.
  - Form API per-element targeting: optional CSS selector rules documented.
  - Modular JavaScript: helper, accessibility, render, and search scripts
    described under Developer Features.
- **Module description** (`selectify.info.yml`): expanded to mention five
  dropdown widgets, RTL/LTR support, and WCAG 2.1 AA.
- **Drupal project page** (`homepage-drupal.html`): in line with README (who
  it’s for, Key Features including RTL/LTR, Clear All, modular JS; Form API
  per-element targeting; Theme Integration RTL/LTR).

### Changed
- README.md: removed duplicate/junk content from the top so the file starts
  with the main project heading.

## [2.0.2] - 2026-02-17

### Added
- `SelectifyWidgetBase` abstract class: single source of truth for all widget
  constructor, dependency injection, and `formElement()` logic (~553 lines
  removed across the five widget classes).
- `SelectifyHelper` service with per-request config caching, replacing ~15
  redundant `\Drupal::` static calls per request.
- `SelectifyHelperInterface` and `SelectifyStyleServiceInterface` for
  testability and service decoration support.
- Shared Twig partials (`_selectify-base.html.twig`,
  `_selectify-widget-footer.html.twig`) via `{% embed %}` / `{% include %}`,
  eliminating duplicated wrapper markup across all five templates.
- `ENTITY_REFERENCE_TYPES` class constant for DRY entity-reference field type
  checks.
- `isApplicable()` guard on `SelectifyWidgetBase` to hide Selectify widgets for
  multi-bundle and all-bundle entity reference fields (including
  `entity_reference_revisions` / Paragraphs) that produce unsupported optgroups.
- PHPCS configuration (`phpcs.xml.dist`) for Drupal/DrupalPractice standards.
- PHPStan configuration (`phpstan.neon.dist`) at level 6.
- ESLint and Stylelint enabled in GitLab CI/CD pipeline.
- Choice constraints in config schema for `radio_style`, `radio_shape`,
  `radio_size`, `checkbox_style`, `checkbox_shape`, `checkbox_size`,
  `accent_color`, `accent_color_mode`, and `global_selectify_widget`.
- Missing config schema entries for `disabled_pages` and
  `disable_views_widgets`.
- Install/uninstall hooks in `selectify.install` for clean config removal.
- 150ms debounce on searchable dropdown filter input for large option lists.
- Independent admin and front-end color theme controls, separate
  `admin_accent_color` / `admin_accent_color_mode` config fields so admin pages
  and public pages can each use a different palette and mode.
- "None" color mode option per scope that strips all Selectify colors, letting
  form elements inherit the active theme's native styling.

### Changed
- All five widget classes now extend `SelectifyWidgetBase` and only declare
  their annotation plus three small methods (`getWidgetIdPrefix`,
  `getWidgetCssClass`, `getWidgetLibraries`).
- `.module` file reduced from ~948 to ~523 lines by delegating to
  `SelectifyHelper` service.
- `declare(strict_types=1)` added to all PHP class files.
- Inline CSS variables output minified to a single compact line in `<head>`.
- Color theme settings split into two independent scopes (admin / front-end),
  each offering light, dark, and none modes.
- Replaced hardcoded CSS error colors with custom properties
  (`--selectify-error-bg`, `--selectify-error-color`).
- `use` statements alphabetized per Drupal coding standards.

### Fixed
- Entity reference fields with multiple bundles showing empty values: options
  sharing `value=""` caused duplicate selections.
- Click-outside-to-close not working: `once()` on `document` (a Document node,
  not an Element) returned an empty array, so the listener was never bound.
- Dropdown open/close animation broken: `removeProperty()` requires kebab-case
  but was called with camelCase, making cleanup a no-op for multi-word
  properties. Also added missing `transitionTimingFunction` and `boxSizing` to
  cleanup lists.
- Toggle circle displaced in Claro/Gin admin themes. Admin themes set
  `top: 50%; left: 50%` on `.form-boolean::before`, leaking into Selectify
  toggle positioning. Added explicit `inset-block-start: 0` /
  `inset-inline-start: 0` resets with logical properties for RTL support.
- Checkbox rendering broken in admin themes: Claro/Gin `mask-image` on
  `.form-boolean::before` distorted toggle circles. Added `mask-image: none`,
  `-webkit-mask-image: none`, and `clip-path: none` resets.
- Duplicate `document.addEventListener('click')` in four JS files (already
  handled globally in `selectify-helper.js`).
- `MutationObserver` leak: previous observers not disconnected before creating
  new ones. Now stores and disconnects references.
- `console.error` calls removed from production JS.
- Type coercion bug in dual widget where `$max_selected === 1` (int vs string)
  caused `selectify-single` class to never be applied.
- GitLab CI invalid Docker image reference from `_TARGET_PHP` /_TARGET_CORE`
  comma-separated values interpolated literally into image name.
- Missing `ArrayAccess` fallback in `selectify_preprocess_container()`.
- Duplicate PHPDoc block in `SelectifyStyleService`.

### Removed
- Redundant optgroup flattening in preprocess: replaced by `isApplicable()`
  guard that prevents the unsupported configuration entirely.

## [1.0.0] - 2025-01-01

### Added
- Initial release of the Selectify module.
- Five field widgets: Dropdown, Tags, Searchable, Checkbox, and Dual List.
- Custom radio button and checkbox styling with toggle/checkbox, circle/square,
  and small/medium/large options.
- Seven accent color themes with light and dark modes.
- Views exposed filter integration with site-wide and per-view configuration.
- Theme integration for Claro, Gin, and Olivero.
- Page control settings with wildcard pattern matching.
- Comprehensive WCAG 2.1 Level AA accessibility support.
- Vanilla JavaScript implementation with zero jQuery dependency.
