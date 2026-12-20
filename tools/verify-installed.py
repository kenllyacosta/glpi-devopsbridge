#!/usr/bin/env python3
# SPDX-License-Identifier: GPL-3.0-or-later
"""Read-only exact-file verification; never extracts an archive or repairs an installation."""
import hashlib
import os
from pathlib import Path, PurePosixPath
import sys
import tarfile


def link(path):
    return path.is_symlink() or (hasattr(path, "is_junction") and path.is_junction())


def verify(root, archive):
    if root.name != "devopsbridge" or link(root) or not root.is_dir():
        raise ValueError("Expected a real devopsbridge directory")
    if not archive.is_file() or archive.stat().st_size > 10 * 1024 * 1024:
        raise ValueError("Candidate archive is missing or exceeds its budget")
    expected = {}
    total = 0
    with tarfile.open(archive, "r:gz") as candidate:
        for member in candidate:
            path = PurePosixPath(member.name)
            if not member.isfile() or member.name != path.as_posix() or "\\" in member.name:
                raise ValueError("Only canonical regular archive files are allowed")
            if path.is_absolute() or len(path.parts) < 2 or path.parts[0] != "devopsbridge" or ".." in path.parts:
                raise ValueError("Unsafe archive path")
            relative = PurePosixPath(*path.parts[1:]).as_posix()
            total += member.size
            if relative in expected or len(expected) >= 10000 or member.size > 10 * 1024 * 1024 or total > 50 * 1024 * 1024:
                raise ValueError("Duplicate archive path or exceeded archive budget")
            content = candidate.extractfile(member)
            if content is None:
                raise ValueError("Archive file cannot be read")
            with content:
                expected[relative] = hashlib.file_digest(content, "sha256").hexdigest()
    if "setup.php" not in expected or "RUNTIME-SHA256SUMS" not in expected:
        raise ValueError("Candidate lacks required plugin metadata")
    actual = {}
    for directory, dirs, files in os.walk(root, followlinks=False):
        for name in dirs + files:
            if link(Path(directory) / name):
                raise ValueError("Installed symbolic links or junctions are not allowed")
        for name in files:
            file = Path(directory) / name
            if not file.is_file():
                raise ValueError("Installed special file is not allowed")
            relative = file.relative_to(root).as_posix()
            if file.stat().st_size > 10 * 1024 * 1024:
                raise ValueError("Installed file exceeds verification budget")
            with file.open("rb") as content:
                actual[relative] = hashlib.file_digest(content, "sha256").hexdigest()
    if actual.keys() != expected.keys():
        raise ValueError("Installed file inventory differs from candidate (extra or missing files)")
    if actual != expected:
        raise ValueError("Installed file bytes differ from candidate")
    print(f"PASS: {len(expected)} installed files match the candidate exactly; no extra files or links.")


if __name__ == "__main__":
    try:
        if sys.version_info < (3, 11):
            raise ValueError("Python 3.11 or later is required for this QA tool")
        if len(sys.argv) != 3:
            raise ValueError("Usage: verify-installed.py PLUGIN_DIRECTORY CANDIDATE_ARCHIVE")
        verify(Path(sys.argv[1]).absolute(), Path(sys.argv[2]).absolute())
    except (ValueError, OSError, tarfile.TarError) as error:
        # Diagnostic categories only; never print file content or embedded archive data.
        print(f"FAIL: {type(error).__name__}: installation/candidate verification failed", file=sys.stderr)
        sys.exit(1)
