# DevOps Bridge 1.0.1

Ticket connection selection now explains the ticket's entity and why a parent-entity
connection is absent, even when visible in the integration dashboard.

- Show five local transfer preparation checks with corrective guidance.
- Clarify draft saving, preview, explicit approval and creation results.
- Preserve GLPI's full-structure selection during fresh permission checks, including revocation.
- Update English/Spanish guides and Spanish/French catalogs; remove the obsolete development banner.
- Preserve exact-entity connection ownership, encrypted credentials and uncertain-result reconciliation.

Qualified for GLPI 12.0.3, PHP 8.3–8.5, MySQL 8.4 and MariaDB 10.11. The exact package
passed all four database/location cells, 44 browser cases and the hosted quality/security/
distribution gates. See the attached acceptance report for preserved failures and limits.

This patch adds no schema migration, automatic transfer, connection inheritance or new
Azure write operation. PATs and Entra client secrets remain encrypted with GLPI's native
key; descriptive connection settings are ordinary configuration.

Download `glpi-devopsbridge-1.0.1.tar.gz`, verify `SHA256SUMS`, and use the documented
backup/update procedure. No runtime Composer installation is required. The repository
remains private; catalog/Marketplace approval remains separate.

Archive SHA-256: `afa1a9b4a1a0948c31a897ee2f8dd9f1c17dd3acd76ee096035e5502f7df3868`.
