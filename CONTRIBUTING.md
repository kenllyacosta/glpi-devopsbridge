# Contributing

Read AGENTS.md, docs/ARCHITECTURE.md and docs/TESTING.md. Discuss API or schema changes
in an issue before implementation. Use synthetic fixtures and disposable services.
Submit focused changes with requirement IDs, tests, permission/entity implications,
migration/rollback notes and evidence. Do not submit tokens or production screenshots.

Contributions are licensed GPL-3.0-or-later. Preserve upstream notices when reusing code.
English is the source language; use the `devopsbridge` gettext domain and update Spanish
and French catalogs. Prefer GLPI components, Twig escaping and DB APIs.

Compile changed PO catalogs with GNU gettext before committing the MO files:

```sh
for language in es_ES fr_FR; do
  msgfmt --check --check-format -o "locales/$language.mo" "locales/$language.po"
done
```

CI requires byte-for-byte equality with GNU gettext output. A different compiler
can preserve translations while producing an incompatible reproducibility result.

Commit messages should state intent. Pull requests must disclose unexecuted checks.
Review is required before merge; stable publication always requires owner authorization.
