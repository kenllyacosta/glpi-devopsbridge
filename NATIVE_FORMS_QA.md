# Native form and icon qualification

Decision: development increment PASS for the evidence below; stable 1.0.0 remains HOLD.

Source: `8519a0ebd740893b137224791e8bfaf6c5229476`. GLPI 12.0.3, PHP 8.3.6,
MariaDB 10.11.14, Ubuntu 24.04.5 in the authorized traditional VM. The exact CI package
was installed with native deactivate/install/activate commands after a coordinated
private database and matching encryption-key backup. All 165 installed files match.

Archive SHA-256: `1d37e60c9d6aff47928fddc145ff0e339c5836943b294c78aa12e20452f49e3b`.
Runtime manifest SHA-256: `604e8d757cfe0ba950af1a88c409c52ccd36b1de524b39ee4f705c7ee5bc683d`.
The archive, checksums, runtime manifest and SBOM match an independent Windows build.
CI artifact run: https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50802066809.

The QA artifact names the CI merge revision `16d1b8f5bb0c4c7e90ce2349622066e567d1ce2d`.
The initial head-only revision assertion rejected extraction. GitHub commit inspection
then proved that this merge has the expected head as a parent and the identical tree
`84bc2cb4f2139c148cf4e8f06cc5f8b93a95cd62`. Bounded extraction accepted that verified
revision; no differing source was silently admitted.

## Visual and interaction checks

The original SVG now depicts a bridge above a ticket and a development branch. A
512px preview was rendered from this SVG alone; no GLPI screenshot or user data was
exported for the artwork review. The native interface consumes the lightweight SVG.

The complete browser matrix passed **36 page/language/theme combinations**, each at
1440px desktop, 390px portrait and 844px landscape: **108 page/viewport combinations**.
It covers global settings, connections, task templates, ticket drafts, associations and
observations in English, Spanish and French under both native light and dark themes.
Checks include visible/loadable decorative branding, native label association, aligned
control containers, readable legends and no control/page horizontal overflow. Rich
Work Item controls were actually present; empty or disabled pages did not substitute
for editor qualification. Original user language/palette preferences were restored.
This is targeted UI qualification, not a complete WCAG or browser compatibility audit.

Private VM evidence: `ui-8519a0e-install-attempt-01.log`,
`ui-layout-matrix-attempt-03.log`, plus retained results in the lab evidence directory.
The dedicated synthetic layout ticket is 14. No Work Items were created by these tests.
The original Entra connection was preserved; only the dedicated QA connection was used.

## Preserved failure and correction

The first two browser attempts on source `0fe7f76` found an actual label/control ID
mismatch for dotted Azure field references such as Microsoft.VSTS.Common.Priority.
GLPI 12.0.3's array-dropdown wrapper and Dropdown builder apply different ID transforms.
The plugin now composes the verified native Dropdown builder and horizontal-field macro
with the actual ID, preserving POST names, native Select2 and escaping. Core files and
generated scripts were not modified. The full corrected matrix passed, not just the
previously failing control. Failed attempts and captures remain private lab evidence.

Offline evidence: **895 checks PASS**, PHPStan domain level 6, code style and 10
reproducible packaging tests PASS. The CI artifact passed PHP 8.3–8.5, native lifecycle,
all four MariaDB/MySQL and plugins/marketplace layout cells, dependency/secret checks,
translation validation, checksum and SBOM gates. These results do not qualify the
unimplemented synchronization, hooks, delivery gates, Zabbix or dashboard roadmap.
Six native browser access/credential-switching/profile tests passed on the corrected
artifact, including anonymous, denied-role, sibling-entity and cross-origin boundaries.
Evidence: ui-8519a0e-permissions-attempt-01.log.
