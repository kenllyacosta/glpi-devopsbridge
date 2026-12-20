# Manual Work Item observation

Schema 0.1.8 experimental manual observation increment. Native storage, HTTP role/entity,
exact VM runtime, independent sandbox reads, native theme/mobile alignment and measured
caption contrast passed for the tested runtime. See exact archive provenance and review
limits in the
[qualification report](https://github.com/kenllyacosta/glpi-devopsbridge/blob/main/OBSERVATIONS_QA.md).
Stable remains HOLD. This is an incoming read-only
observation increment, not completed bidirectional synchronization or scheduled polling.

Administrators can enable **Enable manual Work Item observation** on an exact-entity
connection after reviewing its project/types and imported metadata. The setting defaults
to No and is independent of approval to send GLPI ticket content. Observation reads titles,
states and remaining/completed work; it does not copy people, comments, descriptions or
attachments into snapshots. Azure rejects selected fields combined with expanded relations
in the verified sandbox. The connector bounds expanded GET responses and discards all
non-allowlisted fields before returning data to the observer.

From the ticket, open **Azure Work Item status** and select its connection. **Refresh Work
Item status** requires native ticket READ/UPDATE and VIEW/SYNC, an active reviewed connection,
a verified linked root and a current source owner in the same entity. CREATE, LINK and
configuration permissions are not inherited. Cache viewing requires native ticket READ and
VIEW. Detailed observation history requires the separate HISTORY right. A moved, deleted
or detached source owner holds further observations; references never acquire ownership.

The displayed Azure states are distinct from the creation queue's operation states.
Queue `Completed` means creation/read-back finished. Task completion comes from discovered
process categories, never a guessed Done/Closed label or the creation queue. Child revisions
are independent of parent revisions. Empty membership and absent work estimates remain
unknown rather than implying 100% progress. UTC observation time identifies retained data.

Parent membership is read before and after one bounded child batch. Missing, inaccessible,
unconfigured or changed children reject the observation. Maximum complete membership is
200 in this increment; larger or inconsistent hierarchies need review rather than partial
progress presented as complete. Native authorization runs before reads and return/commit.
No native ticket status is changed, even when all observed work is complete.

## Storage and failures

`observations` has one encrypted, versioned snapshot per canonical root, bound to its entity
and retained process definition. Each accepted check records minimal scoped history and
immediate native audit. Root ownership stays unchanged. Ticket-guard CAS and snapshot-version
CAS prevent stale/concurrent replacement. Older or conflicting item revisions and audit
failure roll back the snapshot, minimized root cache, history and guard together.

Refresh success redirects to GET. A failed read retains the prior cache. Disabling manual
observation preserves historical data. Uninstall removes local observation tables, never
remote Work Items. Back up the database and matching GLPI key first. The snapshot payload
is registered with GLPI's native key-rotation mechanism.

This candidate does not yet map states into GLPI, assign users, import comments, send
completion followups, process hooks, run scheduled polling or PATCH remote fields. Those
features retain their separate authority/privacy/authorization and stable acceptance gates.
