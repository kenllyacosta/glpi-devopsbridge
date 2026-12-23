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
original deterministic SVG `public/pics/devopsbridge.svg`, a bridge above a service
ticket and a development branch. The navy tile and white/cyan strokes keep the mark
legible on both native themes. It includes no external resources, scripts, fonts or
third-party product marks. The same 40px mark accompanies connection, template,
ticket, association, authorization and observation page headings.
It is consumed through GLPI's native `asset_path` helper, with explicit 40×40 dimensions
and decorative alternative semantics beside the visible product name. Source artwork
is code-native; no AI raster asset or third-party brand logo is claimed.

The root `logo.png` is a 512px PNG rendered from the original SVG, with no text,
EXIF or ancillary metadata. GLPI 12.0.3's Marketplace View prefers this local filename
and its native `LogoController` serves it through `/Plugin/devopsbridge/Logo` with
administrator access. The package allowlist, runtime manifest and SBOM include it.
This enables native plugin-list branding; it does not imply catalog submission or
Marketplace approval. The editable SVG remains the source for subsequent variants.

Installed-plugin navigation uses the verified GLPI 12 `homepage` metadata and the
native JavaScript-file hook. The classic list has only a native homepage column;
the installed Marketplace card obtains its four links exclusively from catalog API
data. A narrowly scoped script adds missing links only to DevOps Bridge's installed
card or its classic homepage cell. It uses core gettext labels and Tabler icons,
preserves official catalog destinations and handles Ajax refresh without duplicates.
No core file, remote catalog cache or other plugin card is changed. Navigation creates
no requests until a link is followed and grants no additional authorization.

The destinations are the existing project repository, Issues, README and Changelog.
While the repository is private, GitHub access is required. Before official catalog
registration, the supplemental links require the plugin to be active; GLPI does not
load scripts from inactive plugins. The native homepage remains in local metadata.
Catalog publication must provide all four URLs for native inactive-plugin support.
The install hook refreshes only this plugin's homepage through the native Plugin
model. GLPI's scanner otherwise refreshes metadata only when its version changes,
which would leave an existing same-version development installation without a homepage.

Connection settings are grouped into semantic General, Project, Authentication and
Security fieldsets. Each group uses the same label/control grid; do not change field
widths between sections. Native macro rows sit inside a Bootstrap row so their gutters
line up with the card body. Selector forms place actions in a distinct, wrapping card
footer. Ticket and template fields retain the same 4/8 grid inside each bordered
Work Item group, with the rich editor aligned to ordinary text controls. Administration
uses a 5/7 grid to accommodate longer translated labels. Both grids stack at the same
mobile breakpoint. No custom global CSS is needed.

The native GLPI 12.0.3 array-dropdown wrapper applies `safe_dom_id` to its label,
while `Dropdown::showFromArray` uses `Html::cleanId` for the actual select. These
transformations disagree on dots in Work Item reference names. For these controls,
the plugin composes the verified native `Dropdown::showFromArray` output with
`fields.horizontalField` and the actual bracket-cleaned ID. This preserves the POST
field name, native Select2 behavior and native label markup without changing core
or rewriting generated scripts. The browser matrix checks label targets directly.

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
