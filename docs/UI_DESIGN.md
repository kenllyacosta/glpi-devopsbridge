# Native configuration UI

Use the existing GLPI 12 design system: Twig `pages/setup/general/base_form.html.twig`,
`components/form/fields_macros.html.twig`, Bootstrap/Tabler classes and the native Save action.
No external font, CSS framework, telemetry or application-wide style override is introduced.

All configuration rows share a single responsive grid: labels use
`col-12 col-md-5`, controls use `col-12 col-md-7`, and every row has
the same bottom spacing. Labels stack above full-width controls on narrow viewports.
Do not combine unrelated alignment rules or fixed pixel field widths. Use semantic
fieldset/legend groups, visible labels, native focus states and a reserved icon size.

The tab/navigation uses the native `ti ti-git-branch` icon. The project mark is the
original deterministic SVG `public/pics/devopsbridge.svg`, a bridge connecting two nodes.
It is consumed through GLPI's native `asset_path` helper, with explicit 40×40 dimensions
and decorative alternative semantics beside the visible product name. Source artwork
is code-native; no AI raster asset or third-party brand logo is claimed.

The configuration area currently stores bounded HTTP defaults only. It does not store
credentials, create connections or enable remote writes. Native Config UPDATE rights
are checked both when rendering and when accepting updates. Invalid submissions are
rejected atomically; unknown fields are not persisted by the plugin adapter.

UI/UX guidance was read from the local ui-ux-pro-max skill and its quick-reference
(system controls, explicit labels, responsive alignment, non-color-only status). The
search script could not be run because Python is unavailable locally; these are built-in
guidelines and source-inspected GLPI conventions, not claimed search-engine matches.

Required visual acceptance in the VM: desktop and narrow portrait/landscape, light/dark,
Spanish/French labels, keyboard traversal, aligned control left edges and widths,
no horizontal overflow, and real Save/error behavior. Native VM tests have exercised these
scenarios on GLPI 12.0.3 in both plugin directories. Static Twig/source checks and
isolated policy tests alone do not close visual or native HTTP gates. The label width was
increased after visual review so long translated labels keep their required marker together.
