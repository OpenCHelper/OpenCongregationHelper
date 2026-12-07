---
name: changelog
description: Adds changelog entries to CHANGELOG.md following keepachangelog format. Use when updating the Unreleased section or documenting changes for a release.
allowed-tools: Read, Edit
---

# Add Changelog Entry

Add entries to `CHANGELOG.md` (project root), under `## [Unreleased]`. The rules come from `CONTRIBUTING.md`
("What a change includes" → Changelog, "Releases" and "Version numbers"): if they differ from this file,
`CONTRIBUTING.md` wins.

## Workflow

1. Ask the user for the change description, if it is not provided or known.
2. Pick the category: Added, Changed, Deprecated, Removed, Fixed or Security.
3. Read the `## [Unreleased]` section and add the entry at the end of its category, creating the `### <Category>`
   heading if it is missing. If a change of the same pull request is already there, extend that entry instead of
   adding a second one.

## Categories

The standard ones of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), in this order:

- **Added**: new features.
- **Changed**: changes to existing features.
- **Deprecated**: features that a future release will remove.
- **Removed**: features that are gone.
- **Fixed**: bug fixes.
- **Security**: vulnerability fixes (never leave these out).

## Format

- Start with `- ` (a hyphen and one space); wrap at 120 characters and indent the following lines with two spaces.
- Do not repeat the category verb: the heading already says Added, Changed or Fixed, so an entry never starts with
  "Added…", "Fixed…" and so on. Describe the feature, or what now happens.
- When the change belongs to one area of the app, start with its name in bold and a colon, in every category:
  `**Users**:`, `**Assignments**:`, `**Setup wizard**:`, `**Tables**:`, `**User guide**:`. Reuse the names already in
  the changelog. Entries about no single area (an environment variable, an `och:` command) have no prefix.
- Write the labels of the interface in bold, as the app shows them (**End Assignment**, **Make root user**), and
  commands, files and environment variables as code (`och:doctor`, `.env`, `DB_PREFIX`).
- End with the pull request in parentheses and a full stop, when the change has one:
  `... ([#123](https://github.com/OpenCHelper/OpenCongregationHelper/pull/123)).`
  Do not link issues too: they can be found from the pull request.
- Version headings leave out the `v` and have no link definitions (no `[Unreleased]: https://…/compare/…` at the
  bottom): `## [Unreleased]`, `## [1.0.0-rc1] - 2026-11-27`.

## Writing guidelines

The readers are the users of the app: the people who use it in a congregation and those who install and administer it.

- Say what changed for them, not what was done in the code: no class names, no refactors.
- Be specific: name the page, the action or the setting, and what it does now. "Bug fixes" and "Various improvements"
  tell nothing.
- Keep to the change: one or two sentences are usually enough. Leave out how it was implemented and the cases nobody
  will meet.
- Never hide breaking changes, removals or security fixes. When the person upgrading has something to do, say what
  (see the `.htaccess` example below).
- Changes that users cannot notice (refactors, CI, development tooling) usually need no entry.
- Do not paste commit messages.

## Examples

From this changelog:

```
### Added

✅ - **Settings**: the name of the app can be changed from the General settings, instead of `APP_NAME` in `.env`
     ([#107](https://github.com/OpenCHelper/OpenCongregationHelper/pull/107)).
✅ - The busy timeout and the journal mode of SQLite can be set with `DB_BUSY_TIMEOUT` and `DB_JOURNAL_MODE`
     ([#116](https://github.com/OpenCHelper/OpenCongregationHelper/pull/116)).

### Changed

✅ - The root `.htaccess` no longer has the `AddHandler av-php82 .php` line, which only works on Altervista: add it
     there by hand.

### Fixed

✅ - **Assignments**: the assignments of a campaign no longer fail to open while some are in progress, nor do the other
     lists of assignments with the campaign column hidden
     ([#114](https://github.com/OpenCHelper/OpenCongregationHelper/pull/114)).
```

Not like this:

```
❌ - Added a setting for the name of the app            (repeats the category verb)
❌ - Fixed the assignments of a campaign                (repeats the category verb, and does not say what was wrong)
❌ - Bug fixes                                          (too vague)
❌ - Refactored `AssignmentResource`                    (code, not something a user sees)
❌ - **Settings**: app name setting (#107)              (the pull request is not a link, and no full stop)
```

## Releases

Entries are only ever added under `## [Unreleased]`, which always stays at the top (create it after the prologue if
it is missing). The `chore: release vX.Y.Z` commit moves them under `## [X.Y.Z] - YYYY-MM-DD`, without the `v`: the
release workflow strips the `v` from the tag to find that section and publishes it as the release notes, so the
heading must match the tag exactly.
