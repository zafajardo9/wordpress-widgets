# AGENTS.md

Instructions for AI agents working in this repository. Read this before running a
build, touching `build.py`, or adding a plugin.

## What this repository is

A monorepo of WordPress plugins. Each plugin lives in its own directory under
`plugins/<slug>/` and is packaged independently:

| Plugin | Source | Release ZIP |
| --- | --- | --- |
| Omni Widget Pack for Elementor | `plugins/omni-widget-pack/` | `dist/omni-widget-pack.zip` |
| Omni File Manager | `plugins/omni-file-manager/` | `dist/omni-file-manager.zip` |
| Omni Image Quality | `plugins/omni-image-quality/` | `dist/omni-image-quality.zip` |

The repo root is **not** a plugin. Do not add a plugin's files to the root, and do
not treat `plugins/<slug>/` as the whole project.

## The packaging contract (do not regress this)

`build.py` enforces these rules and **fails the build** rather than producing a bad
archive. Do not work around a failure by zipping by hand, renaming, or editing the
output in `dist/`.

1. **One stable archive name: `<slug>.zip`, never a version suffix.**
   Good: `dist/omni-widget-pack.zip`. Bad: `omni-widget-pack-0.2.45.zip`.
   Consequence: exactly one artifact per plugin in `dist/`, so there is never a
   question of which file to upload. Do not rename the ZIP after building.
2. **One top-level folder inside the archive, named `<slug>/`.** WordPress expects
   this when you use **Plugins → Add New Plugin → Upload Plugin**.
3. **Version agreement.** These four must carry the same number:
   - the `Version:` header in the plugin's main PHP file,
   - the version constant (`OWP_VERSION` in `plugins/omni-widget-pack/omni-widget-pack.php`,
     `OFM_VERSION` in `plugins/omni-file-manager/omni-file-manager.php`),
   - `Stable tag:` in that plugin's `readme.txt`,
   - the newest `= x.y.z =` entry in its changelog.

   A mismatch fails the build on purpose: a stale constant ships stale
   cache-busting keys, and a stale `Stable tag` contradicts the plugin.
4. **No development files in the archive** — `.git`, `dist`, `node_modules`,
   `vendor`, `build.py`, `concepts_brief.md`, archives, logs, backups, `.gitkeep`,
   `.DS_Store`.
5. **Every entry is byte-identical to the working tree.** The build re-opens the
   ZIP and compares it against source, so a stale copy cannot hide in a
   correct-looking archive.
6. **Reproducible output** — sorted entries, fixed `1980-01-01` timestamps, `0644`
   mode, deflate level 9. Two builds of the same tree are byte-identical; a hash
   identifies a release.
7. **Already-compressed media is stored, not deflated again** (`.zip`, `.gz`,
   `.mp3`, `.mp4`, `.webm`, `.pdf`, `.woff2`, `.avif`). PNG/JPEG stay deflated.

## How WordPress updates work here

The version **inside** the plugin is what drives WordPress's update prompt. The ZIP
filename does not; naming it without a version is a repo convention for keeping one
canonical artifact, not a WordPress requirement.

So the update path is:

1. Bump `Version:` in the main PHP file.
2. Bump the version constant (`OWP_VERSION` / `OFM_VERSION`).
3. Bump `Stable tag:` and add a changelog entry in `readme.txt`.
4. Run `python3 build.py <slug>`.
5. Upload `dist/<slug>.zip` through **Plugins → Add New Plugin → Upload Plugin**, with
   the same filename every time. WordPress compares the packaged version against the
   installed one and offers replace/update.

Never rename the ZIP, never upload a `-0.2.x` variant, and never hand-edit a file in
`dist/`.

## Commands

```bash
python3 build.py omni-widget-pack     # default plugin when the argument is omitted
python3 build.py omni-file-manager
python3 build.py -o releases          # write somewhere other than dist/
python3 build.py --no-lint -q         # skip PHP lint, print only errors
```

Verify reproducibility:

```bash
python3 build.py omni-widget-pack && sha256sum dist/omni-widget-pack.zip
python3 build.py omni-widget-pack && sha256sum dist/omni-widget-pack.zip   # same hash
```

On Windows without `python3`, use `python` or `py`. The PHP syntax check is skipped
with a warning when the `php` CLI is absent — that is a warning, not a failure.

## Adding a new plugin

1. Create `plugins/<slug>/` with a main file `plugins/<slug>/<slug>.php` carrying
   the `Plugin Name:`, `Version:`, and `Text Domain:` header, plus an `ABSPATH`
   guard.
2. Add `includes/`, `assets/`, and a `readme.txt` — the build requires all three.
3. In `build.py`, add the slug to `PLUGIN_CONSTANTS`, mapping it to the constant used
   for cache-busting (for example `"my-plugin": "MP_VERSION"`).
4. Keep the text domain equal to the slug; a mismatch prints a warning.
5. Build and confirm `dist/<slug>.zip` contains exactly one top-level `<slug>/`
   folder.
6. Document the plugin's build and install steps in its own `readme.txt`.

Do not add a plugin-specific packaging script. One shared `build.py` is the point.

## Adding a widget to Omni Widget Pack

Widgets are not separate plugins. Add the class under
`plugins/omni-widget-pack/includes/Widgets/` and register it through
`includes/Plugin.php`. Do not ship widgets as their own ZIP.
