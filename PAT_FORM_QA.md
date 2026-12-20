# PAT authentication form correction

Date: 2026-12-20. Development version 0.1.0-dev; stable release remains HOLD.

The previously generic credential form now responds to the native GLPI Select2
authentication selector. PAT displays a dedicated translated token label and disables
tenant/client identifiers. Entra displays a client-secret label and requires those
identifiers. The credential remains editable in both modes. Switching methods clears
an unsaved credential, preventing accidental submission to a different token endpoint.
The unsupported native Clear checkbox was removed; server-side blank-edit preservation
and identity-change validation remain unchanged. Autocomplete uses the native input
macro's supported additional_attributes option.

The external script uses the inspected GLPI ADD_JAVASCRIPT hook. Packaging permits
only the reviewed public/js/connections.js script, not arbitrary JavaScript files.
The runtime manifest includes its exact bytes. The browser test uses the visible
Select2 dropdown and checks PAT editability, identifier states and credential clearing.
It uses only synthetic input and sends no credential to Azure.

Observed qualification:

- 159 PHP assertions, domain PHPStan and PSR-12: PASS.
- Native analysis against GLPI 12.0.3: PASS.
- JavaScript syntax and 8 packaging tests: PASS.
- 10 native browser cases including the new authentication switching regression: PASS.
- Windows/Linux candidate equality, installed runtime checksums and official CycloneDX
  schema validation: PASS.
- Temporary QA users disabled again; QA password environment variables unset.

Candidate: dist/pat-form-fix/glpi-devopsbridge-0.1.0-dev.tar.gz

Archive SHA-256:
`43e696fa442d7512b9d92ff902f3eab3d0120c3205d5ae9a5d68448cf3937570`

Runtime manifest SHA-256:
`3082950d30356d5df7f5a489857f0ea118e79f2f35be1629ef45be7f2f3c7077`

Private VM evidence: evidence/pat-form-qa.log, pat-form-package-tests.log,
pat-form-e2e-attempt-01.log and pat-form-installed-manifest.log. Source CI additionally
checks the new script's syntax; GitHub Actions has not run. Live Azure authentication
remains unqualified. No stable release or Marketplace approval is claimed.

Microsoft setup references consulted:

- https://learn.microsoft.com/en-us/entra/fundamentals/how-to-find-tenant
- https://learn.microsoft.com/en-us/entra/identity-platform/quickstart-register-app
- https://learn.microsoft.com/en-us/azure/devops/integrate/get-started/authentication/service-principal-managed-identity

This review record is outside the runtime package allowlist.
