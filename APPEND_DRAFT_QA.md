# Save draft / append Task support investigation

2026-12-23 UTC (2026-12-22 local). Unversioned workspace; installed runtime remains
required-fields-v10, SHA-256 `3c131571fdc0468a0db445b1b0955380e9eb1db670bb80a8da4e9c810660b62d`.

The user clarified the reported generic operation error was seen around Save draft,
and that they had not found an Add task action to send the Task. The current runtime
uses Save draft for private storage and Add task for another row. Actual submission
requires Preview, transfer approval and Create approved Work Items.

Read-only lab inspection found one append draft on ticket 16, connection 15, actor 2,
revision 9. Its decrypted fields passed local approveTasks validation in memory without
printing authored content. It remained at revision 9 after the synthetic test. The
recent operation list had no append creation for ticket 16; original parent operation
20 is completed, remote parent 2361. No retry or remote mutation was performed.

PASS: genuine-browser Save draft -> Preview on synthetic ticket 17 / linked parent
2359 / connection 15. The test filled synthetic title/Description, saved, generated
the append review, asserted no confirm/step/advance requests, discarded only its own
synthetic draft and logged out. `evidence/append-save-preview.log`, 1/1 PASS.
The original generic failure was NOT reproduced; no runtime fix is claimed.

Diagnostic limitations: an initial standalone read-only query used an incorrect ORDER
shape and was corrected. Calling cachedMetadata without a session correctly returned
null due to native access checks, not proven expiration. Subsequent independent checks
showed fresh timestamps and matching fingerprints; pure field validation used raw
stored metadata in the guarded administrative CLI, without creating a caller capability
or bypass in the plugin. No permissions, connection flags or credentials changed.

Updated English/Spanish source manuals explain save/add/preview/confirm actions.
Documentation-only changes are not overlaid on the installed immutable candidate.
No GitHub Actions or publication performed. If the generic error recurs, the exact
ticket/button and fresh request result are still needed to establish its cause.
