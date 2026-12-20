#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-3.0-or-later
"""Compare-only normalization of one documented redundant MySQL column declaration.

COLLATE utf8mb4_unicode_ci already determines CHARACTER SET utf8mb4. No data,
collation, explicit charset, counter, whitespace or other schema clause is removed.
Raw backup files must remain the restoration input and must never be overwritten.
"""

import os
from pathlib import Path
import re
import sys

TABLE = re.compile(rb"^CREATE TABLE `glpi_[A-Za-z0-9_]+` \(")
COLUMN = re.compile(rb"^  `[A-Za-z0-9_]+` (varchar|char|tinytext|text|mediumtext|longtext|enum|set)\b")
COLLATION = b" COLLATE utf8mb4_unicode_ci"


def type_end(line: bytes, start: int, kind: bytes) -> int | None:
    if kind in (b"char", b"varchar"):
        length = re.match(rb"\([0-9]+\)", line[start:])
        return start + length.end() if length else None
    if kind not in (b"enum", b"set"):
        return start
    if line[start:start + 1] != b"(":
        return None
    index = start + 1
    while index < len(line):
        if line[index:index + 1] != b"'":
            return None
        index += 1
        while index < len(line):
            character = line[index:index + 1]
            if character in (b"\r", b"\n"):
                return None
            if character == b"\\":
                index += 2
                continue
            if character == b"'":
                if line[index + 1:index + 2] == b"'":
                    index += 2
                    continue
                index += 1
                break
            index += 1
        else:
            return None
        while line[index:index + 1] == b" ":
            index += 1
        if line[index:index + 1] == b")":
            return index + 1
        if line[index:index + 1] != b",":
            return None
        index += 1
        while line[index:index + 1] == b" ":
            index += 1
    return None


def canonicalize(data: bytes) -> tuple[bytes, int]:
    inside = False
    result = []
    replacements = 0
    for line in data.splitlines(keepends=True):
        if TABLE.match(line):
            inside = True
        column = COLUMN.match(line) if inside else None
        if column:
            end = type_end(line, column.end(), column.group(1))
            if end is not None and line[end:].startswith(COLLATION):
                following = line[end + len(COLLATION):end + len(COLLATION) + 1]
                if following in (b"", b" ", b",", b"\r", b"\n"):
                    line = line[:end] + b" CHARACTER SET utf8mb4" + line[end:]
                    replacements += 1
        result.append(line)
        if inside and line.startswith(b") ENGINE="):
            inside = False
    return b"".join(result), replacements


def main(arguments: list[str]) -> int:
    try:
        if len(arguments) != 2:
            raise ValueError()
        source_argument, target_argument = map(Path, arguments)
        if source_argument.is_symlink() or target_argument.is_symlink():
            raise ValueError()
        source = source_argument.resolve(strict=True)
        target = target_argument.resolve(strict=False)
        parent = source.parent
        if (source.name not in ("original.sql", "restored.sql") or target.parent != parent
                or target.name != source.stem + ".canonical.sql"
                or not (parent.name == "rotation-private" or parent.name.startswith("devopsbridge-rotation-private-"))
                or not source.is_file() or source.stat().st_size > 100 * 1024 * 1024
                or (os.name == "posix" and parent.stat().st_mode & 0o077)):
            raise ValueError()
        result, count = canonicalize(source.read_bytes())
        with os.fdopen(os.open(target, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), "wb") as output:
            output.write(result)
        print(f"Canonicalized {count} redundant utf8mb4 column declarations; raw backup retained.")
        return 0
    except (OSError, ValueError):
        print("Refused SQL canonicalization: protected original/restored dump and fresh matching output required.", file=sys.stderr)
        return 2


if __name__ == "__main__":
    sys.exit(main(sys.argv[1:]))
