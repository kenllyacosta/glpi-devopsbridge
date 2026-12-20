# Process discovery and permissions qualification

Date: 2026-12-20. Development version: 0.1.0-dev. Schema: 0.1.2.
Decision: HOLD for stable release; remaining roadmap and compatibility gates are open.

The native administrative page now imports and displays actual provider work-item types,
field constraints/defaults/allowed values and states. A scoped one-hour cache is bound to
connection identity, credentials and configured parent/child types. Eight separately managed
native profile rights guard plugin actions; unimplemented actions remain unavailable.
Ticket transfer defaults to denied. Inactive or unsaved connection tests have specific local
messages, and secret values remain blank in the form.

Observed qualification for native candidate `catalog-stage-02`:

- 193 PHP assertions; domain PHPStan; PSR-12; pinned-core adapter analysis: PASS.
- Packaging tests: 8 PASS. Secret scan: no leaks reported in the current source tree.
- Native browser suite: 12 PASS, including real Azure metadata import and profile matrix.
- Isolated native upgrade/repeat install/uninstall/reinstall: PASS on the cloned QA database.
  Encrypted credentials survived upgrade unchanged, fresh reinstall had no connections and
  native user count was unchanged. The original active connection remains in the main lab.

Native archive SHA-256:
`3e05f98d0792358ec484a1bb4968679abc32a0de37e9f8d1919247167338889d`

Native runtime-manifest SHA-256:
`7cab3099ac580669fc724356cbe7e3d31b847bb5c8429ec5458361ad8857826d`

Evidence remains private in the VM: `catalog-source-qa.log`,
`catalog-e2e-attempt-02.log`, `catalog-isolated-lifecycle-attempt-03.log` and the
restricted pre-migration database backup. Earlier failed attempts were retained:

1. The official release archive omits development controllers expected by GLPI's testing
   environment. The harness now uses the normal kernel with verified isolated configuration
   and variable-directory overrides plus an explicit separate database binding.
2. Schema metadata remained cached after DROP in one PHP process. An independent native
   SQL read confirmed the table was removed. Installer and harness now explicitly bypass
   stale table-existence caches, and the complete lifecycle passed after restoring the clone.
3. Azure's type field list contains derived area/iteration-level fields absent from global
   definitions. They are retained as unknown and non-writable by plugin policy instead of
   fabricating types or dropping the whole project catalog.

The authenticated sandbox supports User Story and Task, with 65 and 64 field entries.
Discovery performed reads only; no Work Items, ticket bodies, comments or attachments were
sent. Conditional work-item rules, actual writes, hierarchy, durable execution and subsequent
roadmap features are not accepted by these results. Live Entra qualification remains pending.

Text line endings and documentation subsequently changed in the development worktree for
version control reproducibility. Rebuild and qualify exact archive bytes before distributing
that worktree; this record identifies the native candidate above, not all later source edits.
No stable release, catalog approval or Marketplace acceptance is claimed.
