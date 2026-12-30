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
PLUGIN_CONSTANTS = {
    "omni-widget-pack": "OWP_VERSION",
    "omni-file-manager": "OFM_VERSION",
    "omni-fonts": "OMF_VERSION",
    "omni-image-quality": "OIQ_VERSION",
}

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

# Source artwork kept in the repository but never used by a released plugin.
EXCLUDED_ARTWORK = (
    "assets/images/hero/skyline-walking-*.png",
)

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

# ---------------------------------------------------------------------------
# Packaging rules.
#
# These are enforced, not documented-and-hoped-for: every violation raises
# BuildError, so a bad archive is never produced. The rules are:
#
#   1. One archive name per release: <slug>.zip, never a version suffix.
#   2. Exactly one top-level folder inside the archive: <slug>/.
#   3. The plugin header Version, OWP_VERSION, readme.txt Stable tag, and the
#      newest changelog entry all carry the same version.
#   4. Development-only files never ship (EXCLUDED_DIRS / FILES / PATTERNS).
#   5. Every entry is byte-identical to its source file in the working tree,
#      so an archive can never contain an out-of-date copy.
#   6. The build is reproducible: sorted entries, fixed timestamps, fixed file
#      mode, and a fixed compression level. Two builds of the same tree are
#      byte-identical.
#   7. Already-compressed media is stored instead of being deflated again.
# ---------------------------------------------------------------------------

# A fixed timestamp is what makes two builds of the same tree byte-identical.
CANONICAL_TIMESTAMP = (1980, 1, 1, 0, 0, 0)
CANONICAL_FILE_MODE = 0o644
DEFLATE_LEVEL = 9

# Already-compressed containers: deflating them again gains almost nothing and
# only costs build time. Measured against this project's assets, PNG still
# deflates by ~8% and JPEG by ~1.4%, so images are deliberately NOT stored here.
STORE_EXTENSIONS = frozenset(
    {
        ".zip",
        ".gz",
        ".bz2",
        ".xz",
        ".7z",
        ".mp3",
        ".m4a",
        ".mp4",
        ".webm",
        ".ogv",
        ".ogg",
        ".pdf",
        ".avif",
        ".jxl",
        ".woff2",
    }
)

STABLE_TAG = re.compile(r"^Stable tag:\s*(.+?)\s*$", re.MULTILINE)
CHANGELOG_HEADING = "== Changelog =="
CHANGELOG_ENTRY = re.compile(r"^=\s*([0-9][0-9A-Za-z.\-]*)\s*=\s*$", re.MULTILINE)
MISSING = "<missing>"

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


def version_facts(root: Path, info: PluginInfo) -> List[Tuple[str, str]]:
    """Return every place that records the plugin version, in reading order."""
    main_text = info.main_file.read_text(encoding="utf-8", errors="replace")
    constant = PLUGIN_CONSTANTS[info.slug]
    pattern = rf"define\(\s*'{constant}'\s*,\s*'([^']+)'\s*\)"
    match = re.search(pattern, main_text)
    facts: List[Tuple[str, str]] = [
        ("plugin header Version", info.version),
        (f"{constant} constant", match.group(1).strip() if match else MISSING),
    ]

    readme = root / "readme.txt"
    if not readme.is_file():
        return facts + [
            ("readme.txt Stable tag", f"{MISSING} readme.txt"),
            ("newest changelog entry", f"{MISSING} readme.txt"),
        ]

    text = readme.read_text(encoding="utf-8", errors="replace")
    tag = STABLE_TAG.search(text)
    facts.append(
        ("readme.txt Stable tag", tag.group(1).strip() if tag else MISSING)
    )

    _head, _, changelog = text.partition(CHANGELOG_HEADING)
    entry = CHANGELOG_ENTRY.search(changelog) if changelog else None
    facts.append(
        ("newest changelog entry", entry.group(1).strip() if entry else MISSING)
    )
    return facts


def verify_version_consistency(root: Path, info: PluginInfo) -> str:
    """Refuse to build when the recorded versions disagree.

    A stale ``OWP_VERSION`` ships stale asset cache keys; a stale ``Stable tag``
    ships a readme that contradicts the plugin. Both are silent in WordPress, so
    they are checked here instead.
    """
    facts = version_facts(root, info)
    values = {value for _, value in facts}

    if len(values) == 1 and not any(value.startswith(MISSING) for value in values):
        return info.version

    lines = ["version numbers disagree; update all of these together:"]
    lines.extend(f"  {label}: {value}" for label, value in facts)
    raise BuildError("\n".join(lines))


def should_exclude(rel: Path, script_name: str) -> bool:
    """Decide whether a project-relative path belongs in the archive."""
    parent_parts = rel.parts[:-1]
    if any(part in EXCLUDED_DIRS for part in parent_parts):
        return True

    name = rel.name
    if name in EXCLUDED_FILES or name == script_name:
        return True

    if any(fnmatch.fnmatch(rel.as_posix(), pattern) for pattern in EXCLUDED_ARTWORK):
        return True

    return any(fnmatch.fnmatch(name, pattern) for pattern in EXCLUDED_PATTERNS)


def collect_files(
    root: Path, script_name: str, output_dir: Optional[Path] = None
) -> List[FilePair]:
    """Return (absolute path, relative path) pairs in deterministic order."""
    collected: List[FilePair] = []

    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = sorted(
            name for name in dirnames if name not in EXCLUDED_DIRS
        )

        current = Path(dirpath)
        for filename in sorted(filenames):
            path = current / filename
            # A custom --output-dir inside the project must not ship itself.
            if output_dir is not None and is_under(path, output_dir):
                continue
            rel = path.relative_to(root)
            if should_exclude(rel, script_name):
                continue
            collected.append((path, rel))

    collected.sort(key=lambda pair: pair[1].as_posix())
    return collected


def is_under(path: Path, parent: Path) -> bool:
    """True when path is parent or inside it (Path.is_relative_to needs 3.9)."""
    try:
        path.relative_to(parent)
    except ValueError:
        return False
    return True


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
    """Write a reproducible ZIP atomically and return its path.

    Rule 6: sorted entries, fixed timestamp, fixed mode, fixed compression level
    and no host-specific metadata, so two builds of the same tree produce
    byte-identical archives. Rule 7: media that is already compressed is stored
    instead of deflated again.
    """
    output_dir.mkdir(parents=True, exist_ok=True)

    # The archive name carries no version: one stable filename per release, so
    # it can be uploaded over an existing install without renaming. The version
    # WordPress reports comes from the plugin header inside the archive.
    zip_path = output_dir / f"{info.slug}.zip"
    temp_path = output_dir / f".{zip_path.name}.tmp"

    try:
        with zipfile.ZipFile(
            temp_path,
            "w",
            compression=zipfile.ZIP_DEFLATED,
            compresslevel=DEFLATE_LEVEL,
            strict_timestamps=False,
        ) as archive:
            for path, rel in sorted(files, key=lambda pair: pair[1].as_posix()):
                entry = zipfile.ZipInfo(
                    filename=f"{info.slug}/{rel.as_posix()}",
                    date_time=CANONICAL_TIMESTAMP,
                )
                entry.create_system = 3  # Unix, so the file mode below applies.
                entry.external_attr = CANONICAL_FILE_MODE << 16
                entry.compress_type = (
                    zipfile.ZIP_STORED
                    if path.suffix.lower() in STORE_EXTENSIONS
                    else zipfile.ZIP_DEFLATED
                )
                with archive.open(entry, "w") as dst, path.open("rb") as src:
                    shutil.copyfileobj(src, dst, 1024 * 256)
        temp_path.replace(zip_path)
    finally:
        if temp_path.exists():
            temp_path.unlink()

    return zip_path


def verify_archive(
    zip_path: Path,
    info: PluginInfo,
    files: Sequence[FilePair],
    script_name: str,
) -> int:
    """Re-open the archive and prove its contents match the working tree.

    This is the check that makes a stale archive impossible: every entry is read
    back and compared byte-for-byte with the file it came from, and every entry
    is re-tested against the exclusion rules.
    """
    sources = {f"{info.slug}/{rel.as_posix()}": path for path, rel in files}

    try:
        with zipfile.ZipFile(zip_path, "r") as archive:
            corrupt = archive.testzip()
            if corrupt is not None:
                raise BuildError(f"archive is corrupt at {corrupt}")

            names = archive.namelist()

            if len(names) != len(sources):
                raise BuildError(
                    f"archive contains {len(names)} entries but "
                    f"{len(sources)} were collected"
                )

            for name in names:
                if not name.startswith(f"{info.slug}/"):
                    raise BuildError(
                        f"entry sits outside the {info.slug}/ folder: {name}"
                    )
                if name.endswith("/"):
                    raise BuildError(f"archive contains a directory entry: {name}")

                rel = name[len(info.slug) + 1 :]
                if should_exclude(Path(rel), script_name):
                    raise BuildError(f"development-only file shipped: {rel}")
                if name not in sources:
                    raise BuildError(f"archive entry has no source file: {rel}")
                if archive.read(name) != sources[name].read_bytes():
                    raise BuildError(f"archive entry is stale: {rel}")

            main_entry = f"{info.slug}/{info.main_file.name}"
            if main_entry not in names:
                raise BuildError(
                    f"archive is missing the main plugin file ({main_entry})"
                )
    except zipfile.BadZipFile as exc:
        raise BuildError(f"cannot read back {zip_path.name}: {exc}") from exc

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
            "Validate a plugin and package it into a "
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
    parser.add_argument("plugin", nargs="?", default="omni-widget-pack", choices=PLUGIN_CONSTANTS)
    parser.add_argument(
        "-o",
        "--output-dir",
        default="dist",
        metavar="DIR",
        help="directory for the archive; relative paths resolve from the "
        "repository root (default: dist)",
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
        plugin_root = ROOT / "plugins" / args.plugin
        info = discover_plugin(plugin_root)
        if info.slug != args.plugin:
            raise BuildError(f"expected slug {args.plugin}, found {info.slug}")
        validate_plugin(plugin_root, info)
        verify_version_consistency(plugin_root, info)

        if info.text_domain and info.text_domain != info.slug:
            print(
                "warning: Text Domain "
                f"({info.text_domain}) differs from the archive folder "
                f"({info.slug}); translations load by text domain",
                file=sys.stderr,
            )

        output_dir = Path(args.output_dir)
        if not output_dir.is_absolute():
            output_dir = ROOT / output_dir
        output_dir = output_dir.resolve()

        files = collect_files(plugin_root, script_name, output_dir)
        if not files:
            raise BuildError("no files matched the packaging rules")

        if args.no_lint:
            log("Skipping PHP syntax check (--no-lint).")
        else:
            log("Checking PHP syntax...")
            checked = lint_php_files(plugin_root, (path for path, _ in files))
            if checked:
                log(f"Checked {checked} PHP file(s).")

        log(f"Packaging {info.name} {info.version}...")
        zip_path = create_archive(info, files, output_dir)
        entry_count = verify_archive(zip_path, info, files, script_name)

        if not args.quiet:
            print()
            print(f"  Plugin:  {info.name} {info.version}")
            print(f"  Version: header, version constant, Stable tag, changelog agree")
            print(f"  Entries: {entry_count} (all byte-identical to the working tree)")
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
