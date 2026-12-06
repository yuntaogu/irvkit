# Maintainer: export a clean source tree

This script is for the owner preparing a source release. It is not an installer
and is not part of the steps for people who download Irvkit.

From your working project, supply an absolute path to a NEW directory outside it:

```sh
php scripts/export-clean.php /absolute/path/to/irvkit-clean
```

The parent directory must exist. The destination must not exist. The script never
overwrites an existing destination and never deletes or edits the working project.
It does not connect to a database, dump tables, or copy current application rows.

The output contains application source, required static assets, iOS project files,
Composer manifests/lockfile, configuration examples, the installer, documentation,
an empty schema, and optional synthetic showcase seed code.

It excludes local `.env` files, saved credentials, `.git` histories, `.run` and
backups, logs, installed dependencies, uploaded avatars, editor/build caches,
personal Xcode user state, signing keys, and generated device address configuration.
It removes personal `DEVELOPMENT_TEAM` settings from the copied Xcode project;
it does not change your original project. Only reviewed installation/migration SQL
files are retained, not ad-hoc SQL dumps.

The exporter checks copied files against known local secret values held in memory,
and rejects detected private keys/access keys. It reports only the affected path,
never the credential value. This is a safeguard, not a guarantee that an arbitrary
new file cannot contain sensitive information: review the output before publishing.
New file types/locations should be reviewed before adding them to a public release.

Nested existing Git directories are excluded so the result is a standalone source
tree. To publish it, initialize Git INSIDE the exported directory and review the
staged paths before committing. The export script does not create commits, push,
or publish anything. Do not copy the old Git histories into the release directory;
they may contain historical local configuration.

For a clean-install rehearsal, copy/clone this exported source tree to a second
directory, run `php scripts/install.php`, choose a different empty database and
unused ports, then run `bash scripts/dev.sh start`. Never use the working project's
non-empty database for installation tests. Once ready, other users follow README.md
and do not need to manually import a SQL file.

The exported iOS project is `clients/irvkit-app-ios/Irvkit.xcodeproj`; use the shared
`Irvkit` scheme. Project/target/display names are unified, while Bundle Identifiers
and `AppConfig.tokenService` retain their existing compatibility values. The export
removes the maintainer's signing team and generated local API configuration.

Workspace-only stale Xcode project directories are excluded if they have no
`project.pbxproj`. Close old Xcode windows after a project rename and reopen the
new project path before continuing development.

## Review key exported configurations before publishing

The same export command now automatically lists and prints the exported
key configuration templates after a successful export. It also generates:

- `CONFIG-REVIEW.html`: a local, searchable, collapsible view of all configuration
  text, escaped for safe display. Open this file in a browser.
- `EXPORT-MANIFEST.json`: the exported file inventory, sizes and SHA-256 checksums.

These two review artifacts are ignored by Git and are not needed by downloading
users. The release still includes the real configuration templates themselves.
The report reads only the exported source, never executes configuration PHP, and
does not print the working project's `.env`. It displays only four key files: the API, website and admin `.env.example`
templates, plus iOS `Config/Development.xcconfig`. These contain database connection
settings, empty password/key fields and API addresses. Routes, PHP/Swift source,
Xcode project metadata, asset JSON and dependency lockfiles are not printed.
The safety checks still examine broader exported configuration files before any
preview is displayed.
Live private files in a reviewed source tree stop review rather than being shown.
Non-placeholder secret values in `.env.example` also stop review without printing
values. The existing source-secret/key checks remain in place.

To review the same clean export again (no new export and no overwrite):

```sh
php scripts/export-clean.php --review /absolute/path/to/irvkit-clean
```

An existing directory must have been created by this version of the exporter; it
requires the generated `EXPORT-MANIFEST.json` marker. Review refuses arbitrary
working directories. If a file was changed or added after export, the report marks
it as changed since export. The HTML report is regenerated, but application config
and database files are not modified. After installing/running inside an export,
its newly created live `.env` must not be published: make a new clean export rather
than forcing a review to display that password-bearing file.

The schema and optional `database/demo.php` are release installation sources.
The export does not copy the maintainer's current database rows or dump a live DB.

## Primary scripts (4)

| Script | Audience | Purpose |
| --- | --- | --- |
| `scripts/export-clean.php` | Maintainer | Export clean source, empty schema and config templates; automatically review configs; `--review` reviews again. |
| `scripts/install.php` | Downloading user | CLI prompts, dependency installation, empty database initialization and private configuration. |
| `scripts/dev.sh` | Developer/user | Start/stop/restart services, choose ports, `--lan` / `--local`, generate iOS connection configuration. |
| `scripts/generate-ios-icons.swift` | Maintainer/designer | Regenerate approved IK icon masters and all exported sizes on macOS. |

The configuration viewer is integrated into the exporter, not a fifth script.
Other legacy/module e2e scripts are test helpers rather than release entry points.

## What the configuration review shows

Only the four connection/credential templates are displayed. Inspect `DB_DSN`,
`DB_USER`, `DB_PASS`, `JWT_SECRET`, `DEV_GATE_KEY` and the API URLs. In a clean
export, password/key fields must be empty or explicit placeholders. Actual private
`.env` files are excluded and must never be added to a public repository. The
installer writes real values only on the downloading user's computer.

The full file inventory remains in `EXPORT-MANIFEST.json`, without printing all
source/configuration metadata into the terminal. Review does not execute PHP.

Key settings are highlighted in red in the terminal and HTML review. Red means
“check before use”, not a detected leak; blank secrets and placeholders are expected.
Terminal colors follow TTY detection (`FORCE_COLOR=1` forces colors; `NO_COLOR` disables them).
Redirected output stays plain by default. HTML highlighting is always available.
