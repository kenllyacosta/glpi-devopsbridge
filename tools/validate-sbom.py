#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-3.0-or-later
"""Validate CycloneDX 1.6 against locally cached official schemas, without network resolution."""
import json
import pathlib
import sys

from jsonschema import Draft7Validator, FormatChecker, RefResolver

if len(sys.argv) != 3:
    raise SystemExit("Usage: validate-sbom.py BOM.json OFFICIAL_SCHEMA_DIRECTORY")
directory = pathlib.Path(sys.argv[2])
schemas = {}
for name in ("bom-1.6.schema.json", "spdx.schema.json", "jsf-0.82.schema.json"):
    with (directory / name).open(encoding="utf-8") as handle:
        document = json.load(handle)
    for scheme in ("http", "https"):
        schemas[f"{scheme}://cyclonedx.org/schema/{name}"] = document
    if "$id" in document:
        schemas[document["$id"]] = document
schema = schemas["http://cyclonedx.org/schema/bom-1.6.schema.json"]


def deny_network(uri):
    raise RuntimeError(f"Uncached schema reference rejected: {uri}")


resolver = RefResolver.from_schema(schema, store=schemas, handlers={"http": deny_network, "https": deny_network})
with pathlib.Path(sys.argv[1]).open(encoding="utf-8") as handle:
    bom = json.load(handle)
Draft7Validator.check_schema(schema)
Draft7Validator(schema, resolver=resolver, format_checker=FormatChecker()).validate(bom)
print("PASS: CycloneDX 1.6 official JSON schema validation (offline reference resolution).")
