# Entra connectivity and connection guidance qualification

Status: development candidate; stable release HOLD.

## Observed lab results

GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, disposable Ubuntu VM.
The installed runtime was the native mutex candidate from source
`3d810ff41fd3a748d1487c27100c1491401154a0`, with 162 installed files verified
against archive SHA-256
`30a51886ae7efd3798800445bf1ef6880601c3d8f4bf400c5d62f53b4b0ae0e7`.

The existing Entra client-credential implementation acquired a token, but Azure
DevOps initially rejected project access. A canonical Microsoft Graph lookup by
Client ID identified the enterprise application's service principal; its object
ID differed from the initially supplied object ID. No tokens or provider bodies
were exported as evidence.

Following explicit operator approval, one Azure DevOps registration request granted
Stakeholder access and Reader membership in the single authorized test project.
The initial response was treated as uncertain rather than retried. Independent
Graph/storage-key/entitlement readback confirmed the identity, access level, single
project and Reader role. No Basic license or write permissions were granted.

Native connectivity then passed 18 checks. Native discovery passed 20 checks,
including User Story and Task types, fields and states. Stored encrypted credentials
and transfer/synchronization policies were preserved. The operator independently
reported “Connection successful” in GLPI. This is operator evidence, not an automated
browser test or proof of write permissions.

The legacy PAT test connection was observed inactive. Its historical observation
fixture failed its active-connection prerequisite; it was not reactivated to obtain
a passing result. This does not establish a defect in Entra authentication.

## Local candidate validation

The connection guidance changes pass 835 offline checks, PHPStan and
PHP_CodeSniffer locally. The new diagnostics use only fixed translation keys,
HTTP/cURL numbers and fixed endpoint categories. They never display provider error
bodies. English, Spanish and French message catalogs are present; all original
compiled Spanish/French translations and metadata were verified preserved.

A browser baseline on the previously installed runtime failed the new 4.5 contrast
threshold: helper paragraphs measured 3.3379 in the native dark theme. The failure
is retained. Candidate changes use native body text and add keyboard-accessible
native helper controls. The corrected checks were subsequently run against the
exact installed artifact as recorded below; the failing baseline is retained.

The generic `tests/native-entra-connection.php` requires explicit disposable-lab
authorization and expected connection/project identifiers supplied through the
environment. It is excluded from the installation archive.

## Exact candidate qualification

Runtime source: `d90eddc85949402f4e29012769502482dac35815`.
CI push run [50705654996](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50705654996)
and PR run 50705660726 passed all 20 combined checks. The four container evidence
artifacts were successfully retained after correcting the hidden-directory setting.

Archive SHA-256:
`ef3d5e95d1e47f986f32562588c52b48fead525e1cfc8e5104a1cb556c476531`.
Runtime manifest SHA-256:
`dbcb51bc14d3ccf8cce3c198b468e81b447cbaecf506239a8efffe0b5616ae3d`.
The independently generated Windows archive matched CI. ZIP inventory/CRC, canonical
bounded TAR paths, embedded/outer manifest and SBOM equality passed before extraction.
The whole plugin directory was replaced after a private coordinated database/key
backup; native forced installation and activation passed. All 163 installed files
matched the exact archive, without extras or links.

The commit-bound generic native Entra probe passed 19 connectivity checks and 21
discovery checks, including a project scope check before remote requests. Credentials,
authentication selection and transfer/synchronization settings were preserved.
No remote Work Items were created or updated.

Two Playwright tests passed on the VM: translated native connection helpers/configuration
and actual Entra metadata import. The read-only metadata test explicitly selected
the authorized Entra fixture, verified authentication type, User Story/Task headings,
System.Title fields, empty credential input and disabled ticket transfer.

Spanish dark-theme helpers measured 11.0153 contrast; configuration paragraphs ranged
from 5.7452 to 11.0153. French light-theme helpers measured 14.6791; configuration
paragraphs ranged from 10.3074 to 14.6791. All exceeded 4.5. Desktop input alignment,
translated label associations, native keyboard tooltip access and 390px mobile bounds
passed. These are bounded checks, not a complete accessibility audit. Administrator
language/theme were restored to the standard QA preferences afterward.

Private logs remain on the VM under `evidence/entra-d90eddc-*`; browser results are
synthetic QA evidence and are not installation content. Later report/test-only commits
must repeat CI and compare all four artifact members with this qualified candidate.

## Remaining limits

The first candidate pipeline passed PHP, native lifecycle and all four container
matrices, but failed its exact GNU gettext comparison before artifact publication.
The Python-generated MO catalogs preserved translations but had a different binary
layout. Both catalogs were rebuilt with GNU gettext 0.21 from PO files whose hashes
matched the working source exactly. Original translations and all twelve added
messages were reverified. The initial failed pipeline remains part of the evidence.

Container evidence uploads also initially warned that the hidden `.qa-tmp` path
was excluded. The workflow now includes hidden files only within the scoped
`container-*/evidence/` path, retains them seven days, and fails if absent. Database
and key backups remain in the separate `rotation-private` directory outside that
upload path. Successful evidence upload was confirmed for all four matrix entries.

Entra work-item writes require
separate permission authorization and live qualification. Broader roadmap and stable
Marketplace gates remain open. No stable release or Marketplace approval is asserted.
