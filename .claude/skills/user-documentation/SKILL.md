---
name: user-documentation
description: Writes and updates the in-app user guide in docs/user-documentation (English and Italian), shown by the knowledge base of the app. Use whenever a change adds or changes a feature a user or an administrator sees, when asked to document a feature, or when UserDocumentationTest fails.
---

# User guide

The pages of `docs/user-documentation/en` and `docs/user-documentation/it` are shipped in the app: the knowledge base
(`/knowledge-base`, the help menu, and the help buttons of the resources) shows them. Every change a user can notice
describes itself there (`CONTRIBUTING.md`, "What a change includes").

## Structure

```
docs/user-documentation/<locale>/
├── territories.md              # a group: front matter only, `type: group`
├── territories/
│   ├── zones.md                # a page of the group
│   └── assets/zones-list.webp  # its screenshots
└── getting-started.md          # a page at the top level
```

Every page starts with its front matter:

```markdown
---
type: documentation
icon: heroicon-o-squares-2x2
title: Zones
order: 5
---
```

A group has `type: group`, a `title` and an `order`, and a directory of the same name with its pages.

## Rules (checked by `tests/Feature/UserDocumentationTest.php`)

- Every page and every image exists in **both** `en` and `it`, at the same path: write or change the two together.
  Spanish has no guide.
- Images use absolute paths in the locale of the page:
  `![Zones list](/docs/user-documentation/en/territories/assets/zones-list.webp)`. The Italian page points to the
  Italian image, which shows the app in Italian.
- Links between pages are relative to the page, without `.md`: `[zones](zones)`,
  `[assigning](../assignments/assigning)`.
- The pages a resource links to (`getDocumentation()` of the resource, e.g. `'territories.introduction'`) must exist.
  The test only checks the resources in its `$resources` list ("documentation linked from the resources exists in
  every locale"): add a new resource with `getDocumentation()` to it.

## Writing

- Write for the people of a congregation, not for developers: what the page is for, then the steps, as numbered lists.
- Write the labels of the interface in bold, exactly as the app shows them in that language (**New zone**,
  **Nuova zona**): look them up in `lang/en` and `lang/it`.
- Use the callouts of the other pages: `> 💡 **Tip:**`, `> ℹ️ **Note:**`, `> ⚠️ **Warning:**`,
  `> 🔒 **Privacy:**` (in Italian: **Suggerimento**, **Nota**, **Attenzione**, **Privacy**). Keep the tone and headings of the other
  pages (`## Creating a zone`, `## Filtering`).
- Update every page that the change makes wrong, not only the one of the feature: search the guide for the old label
  or behaviour.

## Screenshots

- WebP, taken from the app with dummy data (`FakeDataSeeder` or the E2E instance), never real congregation data.
- Take each one in English and in Italian, at the same size and showing the same records.
- Retake the screenshots that the change makes stale (e.g. a new column in a list).
- Images are served through the Vite build: run `npm run build` before `UserDocumentationTest` to check them.

## Checks

```shell
php artisan test --compact tests/Feature/UserDocumentationTest.php tests/Feature/HelpMenuTest.php
```

The `knowledge-base.spec.ts` E2E tests cover the help menu and the help buttons: update them when the navigation of
the guide changes (see the `e2e-testing` skill).

## Commits

Commits that touch `docs/user-documentation/` do **not** get `[skip ci]`: the guide is shipped in the app and tested.
