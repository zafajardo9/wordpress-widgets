#!/usr/bin/env python3
"""Package the Omni Widget Pack plugin into a distributable ZIP archive.

Run it from anywhere; paths are resolved relative to this file:

    python3 build.py

Standard library only. No network access, no external tools required (the PHP
CLI is used for a syntax check when available).
"""

from __future__ import annotations

import argparse
import fnmatch
import os
import re
import shutil
import subprocess
import sys
import zipfile
from dataclasses import dataclass
from pathlib import Path
from typing import Iterable, List, Optional, Sequence, Tuple

ROOT = Path(__file__).resolve().parent

EXCLUDED_DIRS = {
    ".git",
    ".github",
    ".idea",
    ".vscode",
    ".playwright-mcp",
    "node_modules",
    "vendor",
    "dist",
    "build",
    "__pycache__",
    ".venv",
    "venv",
    ".mypy_cache",
    ".pytest_cache",
    ".ruff_cache",
}

# Individual files that are development-only.
EXCLUDED_FILES = {
    ".DS_Store",
    "Thumbs.db",
    ".gitignore",
    ".gitkeep",
    ".gitattributes",
    ".editorconfig",
    "concepts_brief.md",
}

# Filename patterns that should never ship.
EXCLUDED_PATTERNS = (
    "*.pyc",
    "*.pyo",
    "*.log",
    "*.zip",
    "*.tmp",
    "*.swp",
    "*.bak",
    "*~",
)

# Runtime paths that must exist for the package to be usable.
REQUIRED_PATHS = ("includes", "assets", "readme.txt")

HEADER_PLUGIN_NAME = re.compile(
    r"^[\s/*#@]*Plugin Name:\s*(.+?)\s*$", re.MULTILINE | re.IGNORECASE
)
HEADER_VERSION = re.compile(
    r"^[\s/*#@]*Version:\s*(.+?)\s*$", re.MULTILINE | re.IGNORECASE
)
HEADER_TEXT_DOMAIN = re.compile(
    r"^[\s/*#@]*Text Domain:\s*(.+?)\s*$", re.MULTILINE | re.IGNORECASE
)

FilePair = Tuple[Path, Path]


@dataclass(frozen=True)
class PluginInfo:
    """Metadata read from the main plugin file."""

    main_file: Path
    name: str
    version: str
    slug: str
    text_domain: Optional[str]


class BuildError(Exception):
    """Raised for expected, user-facing build failures."""


def read_header(path: Path, pattern: "re.Pattern[str]") -> Optional[str]:
    """Return the first value matching a WordPress plugin header field."""
    try:
        # WordPress itself only scans the first 8 KB for headers.
        text = path.read_text(encoding="utf-8", errors="replace")[:8192]
    except OSError as exc:
        raise BuildError(f"cannot read {path}: {exc}") from exc

    match = pattern.search(text)
    return match.group(1).strip() if match else None


def find_main_plugin_file(root: Path) -> Path:
    """Locate the single root-level PHP file containing a Plugin Name header."""
    candidates: List[Path] = []
    for path in sorted(root.glob("*.php")):
        if read_header(path, HEADER_PLUGIN_NAME):
            candidates.append(path)

    if not candidates:
        raise BuildError(
            f"no main plugin file found in {root} (expected a root-level *.php "
            "file with a 'Plugin Name:' header)"
        )

    if len(candidates) > 1:
        names = ", ".join(path.name for path in candidates)
        raise BuildError(
            f"multiple main plugin files found ({names}); keep exactly one "
            "root-level PHP file with a 'Plugin Name:' header"
        )

    return candidates[0]


def discover_plugin(root: Path) -> PluginInfo:
    """Read plugin metadata and derive the archive slug."""
    main_file = find_main_plugin_file(root)

    name = read_header(main_file, HEADER_PLUGIN_NAME)
    version = read_header(main_file, HEADER_VERSION)

    if not name:
        raise BuildError(f"{main_file.name} has no 'Plugin Name:' header")
    if not version:
        raise BuildError(f"{main_file.name} has no 'Version:' header")

    text_domain = read_header(main_file, HEADER_TEXT_DOMAIN)
    slug = safe_component(main_file.stem)
    version = safe_component(version)

    return PluginInfo(
        main_file=main_file,
        name=name,
        version=version,
        slug=slug,
        text_domain=text_domain,
    )


def safe_component(value: str) -> str:
    """Make a string safe for use in a file or folder name."""
    cleaned = re.sub(r"[^A-Za-z0-9._-]+", "-", value).strip("-")
    return cleaned or "plugin"


def validate_plugin(root: Path, info: PluginInfo) -> None:
    """Check that the files WordPress needs are present."""
    missing = [name for name in REQUIRED_PATHS if not (root / name).exists()]
    if missing:
        raise BuildError("plugin is incomplete; missing: " + ", ".join(missing))

    if not info.main_file.is_file():
        raise BuildError(f"main plugin file is missing: {info.main_file}")


def should_exclude(rel: Path, script_name: str) -> bool:
    """Decide whether a project-relative path belongs in the archive."""
    parent_parts = rel.parts[:-1]
    if any(part in EXCLUDED_DIRS for part in parent_parts):
        return True

    name = rel.name
    if name in EXCLUDED_FILES or name == script_name:
        return True

    return any(fnmatch.fnmatch(name, pattern) for pattern in EXCLUDED_PATTERNS)


def collect_files(root: Path, script_name: str) -> List[FilePair]:
    """Return (absolute path, relative path) pairs in deterministic order."""
    collected: List[FilePair] = []

    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = sorted(
            name for name in dirnames if name not in EXCLUDED_DIRS
        )

        current = Path(dirpath)
        for filename in sorted(filenames):
            path = current / filename
            rel = path.relative_to(root)
            if should_exclude(rel, script_name):
                continue
            collected.append((path, rel))

    collected.sort(key=lambda pair: pair[1].as_posix())
    return collected


def lint_php_files(root: Path, files: Iterable[Path]) -> int:
    """Run `php -n -l` on every PHP file. Return the number of files checked."""
    php = shutil.which("php")
    if php is None:
        print(
            "warning: PHP CLI not found; skipping PHP syntax check",
            file=sys.stderr,
        )
        return 0

    failures: List[Tuple[Path, str]] = []
    checked = 0

    for path in files:
        if path.suffix.lower() != ".php":
            continue
        checked += 1
        result = subprocess.run(
            [php, "-n", "-l", str(path)],
            capture_output=True,
            text=True,
        )
        if result.returncode != 0:
            output = (result.stdout + result.stderr).strip()
            failures.append((path.relative_to(root), output))

    if failures:
        lines = [f"PHP syntax check failed in {len(failures)} file(s):"]
        for rel, output in failures:
            lines.append(f"\n{rel.as_posix()}:\n{output}")
        raise BuildError("\n".join(lines))

    return checked


def create_archive(
    info: PluginInfo, files: Iterable[FilePair], output_dir: Path
) -> Path:
    """Write the ZIP atomically and return its path."""
    output_dir.mkdir(parents=True, exist_ok=True)

    zip_path = output_dir / f"{info.slug}-{info.version}.zip"
    temp_path = output_dir / f".{zip_path.name}.tmp"

    try:
        with zipfile.ZipFile(
            temp_path,
            "w",
            compression=zipfile.ZIP_DEFLATED,
            strict_timestamps=False,
        ) as archive:
            for path, rel in files:
                archive.write(path, f"{info.slug}/{rel.as_posix()}")
        temp_path.replace(zip_path)
    finally:
        if temp_path.exists():
            temp_path.unlink()

    return zip_path


def verify_archive(zip_path: Path, info: PluginInfo, expected: int) -> int:
    """Re-open the archive and confirm it is complete and readable."""
    try:
        with zipfile.ZipFile(zip_path, "r") as archive:
            corrupt = archive.testzip()
            if corrupt is not None:
                raise BuildError(f"archive is corrupt at {corrupt}")
            names = archive.namelist()
    except zipfile.BadZipFile as exc:
        raise BuildError(f"cannot read back {zip_path.name}: {exc}") from exc

    main_entry = f"{info.slug}/{info.main_file.name}"
    if main_entry not in names:
        raise BuildError(f"archive is missing the main plugin file ({main_entry})")

    if len(names) != expected:
        raise BuildError(
            f"archive contains {len(names)} entries but {expected} were expected"
        )

    return len(names)


def format_size(num_bytes: int) -> str:
    """Human-readable byte count."""
    size = float(num_bytes)
    for unit in ("B", "KB", "MB", "GB"):
        if size < 1024 or unit == "GB":
            if unit == "B":
                return f"{int(size)} B"
            return f"{size:.1f} {unit}"
        size /= 1024
    return f"{size:.1f} TB"


def parse_args(argv: Optional[Sequence[str]]) -> argparse.Namespace:
    parser = argparse.ArgumentParser(
        prog="build.py",
        description=(
            "Validate the Omni Widget Pack plugin and package it into a "
            "WordPress-ready ZIP archive."
        ),
        formatter_class=argparse.RawDescriptionHelpFormatter,
        epilog=(
            "examples:\n"
            "  python3 build.py\n"
            "  python3 build.py -o releases\n"
            "  python3 build.py --no-lint --quiet\n"
        ),
    )
    parser.add_argument(
        "-o",
        "--output-dir",
        default="dist",
        metavar="DIR",
        help="directory for the archive; relative paths resolve from the "
        "plugin root (default: dist)",
    )
    parser.add_argument(
        "--no-lint",
        action="store_true",
        help="skip the PHP syntax check",
    )
    parser.add_argument(
        "-q",
        "--quiet",
        action="store_true",
        help="print only errors",
    )
    return parser.parse_args(argv)


def main(argv: Optional[Sequence[str]] = None) -> int:
    args = parse_args(argv)
    script_name = Path(__file__).name

    def log(message: str) -> None:
        if not args.quiet:
            print(message)

    try:
        info = discover_plugin(ROOT)
        validate_plugin(ROOT, info)

        if info.text_domain and info.text_domain != info.slug:
            print(
                "warning: Text Domain "
                f"({info.text_domain}) differs from the archive folder "
                f"({info.slug}); translations load by text domain",
                file=sys.stderr,
            )

        files = collect_files(ROOT, script_name)
        if not files:
            raise BuildError("no files matched the packaging rules")

        if args.no_lint:
            log("Skipping PHP syntax check (--no-lint).")
        else:
            log("Checking PHP syntax...")
            checked = lint_php_files(ROOT, (path for path, _ in files))
            if checked:
                log(f"Checked {checked} PHP file(s).")

        output_dir = Path(args.output_dir)
        if not output_dir.is_absolute():
            output_dir = ROOT / output_dir
        output_dir = output_dir.resolve()

        log(f"Packaging {info.name} {info.version}...")
        zip_path = create_archive(info, files, output_dir)
        entry_count = verify_archive(zip_path, info, len(files))

        if not args.quiet:
            print()
            print(f"  Plugin:  {info.name} {info.version}")
            print(f"  Entries: {entry_count}")
            print(f"  Size:    {format_size(zip_path.stat().st_size)}")
            print(f"  Output:  {zip_path}")

        return 0
    except KeyboardInterrupt:
        print("interrupted", file=sys.stderr)
        return 130
    except (BuildError, OSError) as exc:
        print(f"error: {exc}", file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
