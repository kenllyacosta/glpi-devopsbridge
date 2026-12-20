# Connection-test readiness improvement (source only)

Date: 2026-12-20. Status: development change; not deployed or packaged.

During the reported connection failure, the inspected VM contained seven inactive QA
connections with synthetic credentials. HTTPS access to the Azure project endpoint
was reachable and returned HTTP 302 without authentication. No real credential was
printed, exported or used during diagnosis. The user subsequently reported
`Connection successful`; no new authenticated request was needed to resolve that report.

Source now distinguishes unsaved settings/credentials and inactive connections before
making an outbound connection test. The check never saves submitted credentials.
Ten new readiness assertions pass, bringing the PHP assertion total to 169. Domain
PHPStan and PSR-12 also pass. Native browser expectations were updated but have not
been run for this change. This does not qualify a new runtime or replace PAT_FORM_QA.md,
which identifies the currently installed candidate. Native qualification and deployment
remain pending for the readiness-message change.
