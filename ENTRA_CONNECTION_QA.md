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

## Pending candidate qualification

The unversioned connection guidance changes pass 835 offline checks, PHPStan and
PHP_CodeSniffer locally. The new diagnostics use only fixed translation keys,
HTTP/cURL numbers and fixed endpoint categories. They never display provider error
bodies. English, Spanish and French message catalogs are present; all original
compiled Spanish/French translations and metadata were verified preserved.

A browser baseline on the previously installed runtime failed the new 4.5 contrast
threshold: helper paragraphs measured 3.3379 in the native dark theme. The failure
is retained. Candidate changes use native body text and add keyboard-accessible
native helper controls. Their browser checks still require execution against the
exact new installed artifact; no corrected visual PASS is claimed here.

The generic `tests/native-entra-connection.php` requires explicit disposable-lab
authorization and expected connection/project identifiers supplied through the
environment. It is excluded from the installation archive. It must be rerun against
the final candidate before closing this candidate's native connectivity gate.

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
upload path. Successful evidence upload still requires confirmation in final CI.

CI, exact artifact installation, browser guidance/contrast tests and final-candidate
native Entra checks remain pending for these changes. Entra work-item writes require
separate permission authorization and live qualification. Broader roadmap and stable
Marketplace gates remain open. No stable release or Marketplace approval is asserted.
