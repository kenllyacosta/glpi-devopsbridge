#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-3.0-or-later
"""Narrow SQL dump comparison and private-file boundary checks; no database access."""

import importlib.util
import os
from pathlib import Path
import subprocess
import sys
import tempfile
import unittest

ROOT = Path(__file__).resolve().parent.parent
sys.dont_write_bytecode = True
TOOL = ROOT / "tools/canonicalize_sql.py"
SPECIFICATION = importlib.util.spec_from_file_location("canonical_sql", TOOL)
MODULE = importlib.util.module_from_spec(SPECIFICATION)
SPECIFICATION.loader.exec_module(MODULE)


def definition(column: bytes, row: bytes = b"INSERT INTO `glpi_fixture` VALUES (1,'literal');\n") -> bytes:
    return b"CREATE TABLE `glpi_fixture` (\n" + column + b"\n) ENGINE=InnoDB AUTO_INCREMENT=7;\n" + row


class CanonicalSqlTests(unittest.TestCase):
    def test_only_documented_redundancy_is_equal(self):
        for kind in (b"char(5)", b"varchar(255)", b"tinytext", b"text", b"mediumtext", b"longtext",
                     b"enum('a','b','')", b"set('a,b','x) COLLATE utf8mb4_unicode_ci')",
                     b"enum('it\\'s','doubled''quote')"):
            with self.subTest(kind=kind):
                before = definition(b"  `name` " + kind + b" COLLATE utf8mb4_unicode_ci,")
                after = definition(b"  `name` " + kind + b" CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,")
                value, count = MODULE.canonicalize(before)
                self.assertEqual(value, after)
                self.assertEqual(count, 1)
                self.assertEqual(MODULE.canonicalize(value), (after, 0))

    def test_rows_and_directives_are_preserved_byte_for_byte(self):
        data = (b"SET names utf8mb4;\nINSERT INTO `glpi_fixture` VALUES ('COLLATE utf8mb4_unicode_ci');\n"
                b"  `outside` text COLLATE utf8mb4_unicode_ci,\n")
        self.assertEqual(MODULE.canonicalize(data), (data, 0))

    def test_real_schema_and_data_changes_still_differ(self):
        original = definition(b"  `name` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,")
        canonical, _ = MODULE.canonicalize(original)
        for changed in (original.replace(b"varchar(20)", b"varchar(21)"),
                        original.replace(b"utf8mb4_unicode_ci", b"utf8mb4_bin"),
                        original.replace(b"COLLATE utf8mb4_unicode_ci", b"CHARACTER SET latin1 COLLATE latin1_bin"),
                        original.replace(b"DEFAULT NULL", b"NOT NULL"),
                        original.replace(b"AUTO_INCREMENT=7", b"AUTO_INCREMENT=8"),
                        original.replace(b"'literal'", b"'different'"),
                        original.replace(b"InnoDB", b"MyISAM")):
            with self.subTest(kind=changed[:60]):
                self.assertNotEqual(MODULE.canonicalize(changed)[0], canonical)

    def test_unknown_or_malformed_declarations_are_untouched(self):
        for column in (b"  `name` blob COLLATE utf8mb4_unicode_ci,",
                       b"  `name` varchar COLLATE utf8mb4_unicode_ci,",
                       b"  `name` enum('unterminated) COLLATE utf8mb4_unicode_ci,",
                       b"  `name` text COLLATE utf8mb4_unicode_ci_extra,",
                       b"  `name` text CHARACTER SET latin1 COLLATE utf8mb4_unicode_ci,"):
            value = definition(column)
            self.assertEqual(MODULE.canonicalize(value), (value, 0))

    def test_comma_space_and_crlf_boundaries_are_preserved(self):
        for ending in (b",\n", b" DEFAULT NULL,\n", b",\r\n"):
            data = b"CREATE TABLE `glpi_fixture` (\n  `name` text COLLATE utf8mb4_unicode_ci" + ending + b") ENGINE=InnoDB;\n"
            canonical, count = MODULE.canonicalize(data)
            self.assertEqual(count, 1)
            self.assertEqual(canonical.replace(b" CHARACTER SET utf8mb4", b""), data)

    def test_cli_retains_raw_source_and_refuses_overwrite_or_unrelated_file(self):
        with tempfile.TemporaryDirectory(prefix="devopsbridge-rotation-private-") as directory:
            parent = Path(directory)
            source = parent / "original.sql"
            target = parent / "original.canonical.sql"
            data = definition(b"  `name` text COLLATE utf8mb4_unicode_ci,")
            source.write_bytes(data)
            result = subprocess.run([sys.executable, str(TOOL), str(source), str(target)], capture_output=True)
            self.assertEqual(result.returncode, 0)
            self.assertEqual(source.read_bytes(), data)
            self.assertEqual(target.read_bytes(), MODULE.canonicalize(data)[0])
            if os.name == "posix":
                self.assertEqual(target.stat().st_mode & 0o777, 0o600)
            key = parent / "glpicrypt.key"
            key.write_bytes(b"synthetic-key-not-real")
            for arguments in ((str(source), str(target)), (str(source), str(source)),
                              (str(source), str(parent / "other.sql")),
                              (str(key), str(parent / "glpicrypt.canonical.sql"))):
                result = subprocess.run([sys.executable, str(TOOL), *arguments], capture_output=True)
                self.assertEqual(result.returncode, 2)
                self.assertNotIn(b"synthetic-key-not-real", result.stdout + result.stderr)
            self.assertFalse((parent / "glpicrypt.canonical.sql").exists())
            if os.name == "posix":
                link = parent / "restored.sql"
                link.symlink_to(source)
                result = subprocess.run([sys.executable, str(TOOL), str(link), str(parent / "restored.canonical.sql")], capture_output=True)
                self.assertEqual(result.returncode, 2)
                self.assertFalse((parent / "restored.canonical.sql").exists())
            self.assertEqual(source.read_bytes(), data)


if __name__ == "__main__":
    unittest.main()
