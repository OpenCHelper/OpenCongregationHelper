---
name: e2e-testing
description: Writes, updates and runs the Playwright end-to-end tests in tests/e2e. Use whenever a change adds, changes or removes something in the interface (a page, field, action, filter, label, navigation item or permission), when an E2E test fails, or when asked to cover a user workflow end to end.
---

# End-to-end tests

The rules come from `CLAUDE.md` ("E2E tests") and `CONTRIBUTING.md` ("End-to-end tests", "What a change includes"):
if they differ from this file, those win.

## When

Every change to the interface updates, adds or removes the tests that cover it, **in the same change**. Find them by
the feature area: one spec per area (`territories.spec.ts`, `assignments.spec.ts`, `users.spec.ts`...), plus
`workflows.spec.ts` for the whole workflows that chain several areas.

## Workflow

1. Read the spec of the area and the helpers in `tests/e2e/support/` before writing anything: reuse them rather than
   writing locators of your own.
2. Write the tests as the steps a user follows: open the page, fill the fields by their label, click the actions by
   their name, check what the user sees (the notification, the heading, the row). Cover whole workflows too (e.g. a
   zone, then a territory in it, assigned and returned), in `workflows.spec.ts` when they span areas.
3. Check what the page does not show (the saved record, an email) with `php()` rather than with more clicks.
4. Run the spec, then fix the code or the test until it passes (see "Running").

## Where

| Test | File |
| --- | --- |
| A feature of one area | `tests/e2e/<area>.spec.ts` |
| A workflow across areas | `tests/e2e/workflows.spec.ts` |
| Anything that changes the whole app (settings, root user) | `tests/e2e/global-state/*.spec.ts` |
| The setup wizard (empty instance on port 8011) | `tests/e2e/setup-wizard.spec.ts` |

The `global-state` tests run alone, after the others: put the defaults back in `test.afterEach` (see
`global-state/settings.spec.ts`). A new Playwright project in `playwright.config.ts` must also be added to the
`E2E all` list of `.github/workflows/run-e2e-tests.yml`.

## Writing a spec

- Start the file with a doc comment naming what it covers (e.g. ``The zones of the territories
  (`app/Filament/Resources/TerritoryZones`)``), and `test.describe.configure({ mode: 'parallel' });` in specs whose
  tests are independent.
- Import `test`, `expect` and `uniqueName` from `./support/fixtures`, not from `@playwright/test`.
- Give every record a unique name with `uniqueName('Zone')`: the tests run in parallel on one database, and must never
  depend on records made by other tests nor on how many rows a table has.
- Sign in with the fixtures: `adminPage` (super admin), `servantPage` (territory servant), `publisherPage`. For the
  other roles of `support/users.ts` (`overseer`, `group`, `norole`, `root`) use `pageAs(browser, 'overseer')`, and close
  its context at the end. Sign-in tests use `logIn()`, which calls `useOwnAddress()` against the rate limits.
- Tag with `@mobile` in the title the tests that must also pass on phones (Pixel 7 and iPhone 14 projects).

### Helpers

| Helper | File | For |
| --- | --- | --- |
| `visit(page, url)` | `filament.ts` | Open a page and wait for Livewire |
| `field(scope, label)` | `filament.ts` | A field by its exact label (required `*` ignored) |
| `choose()` / `chooseOption()` | `filament.ts` | Pick an option of a select (`chooseOption` for searchable selects, by exact label) |
| `row()`, `rowAction()`, `rowMenuAction()` | `filament.ts` | A table row, and its actions (visible or in the "Actions" group) |
| `headerAction()`, `headerMenuAction()` | `filament.ts` | Page header actions, and named groups such as "Import / Export" |
| `bulkAction()`, `bulkMenuAction()` | `filament.ts` | Select rows, then run a bulk action |
| `modal()`, `confirmModal()` | `filament.ts` | The open modal, and submitting it |
| `expectNotification()` | `filament.ts` | A toast with a text |
| `searchTableUntilApplied()`, `applyTableFilters()` | `filament.ts` | Search and filter a table reliably |
| `downloadExport()`, `uploadImport()` | `filament.ts` | CSV exports and imports (files in `tests/e2e/fixtures/`) |
| `settle(page)` | `filament.ts` | Wait for Livewire after typing in a live field |
| `php(code)`, `artisan(args)` | `artisan.ts` | Arrange data with factories, read what the pages don't show |
| `lastMailTo()`, `linkInMailsTo()` | `mail.ts` | The emails sent (from the mail log) and their links |
| `users`, `roles` | `users.ts` | The seeded users (`E2eSeeder`), password `password` |

The code of `php()` is the body of a function: it must `return` the value, which comes back as JSON. Build its PHP
with `JSON.stringify()` for every value, and escape the backslashes of class names:
``php(`return \\App\\Models\\Territory::factory()->create(['name' => ${JSON.stringify(name)}])->id;`)``.

## Bugs found by a test

A bug found by a test and not fixed in the same change stays visible as a `test.fixme`, with a comment above it saying
what is wrong and why (see `developer.spec.ts` and `tags.spec.ts`). Never remove or weaken the test instead.

## Running

```shell
npm run build                                    # once, and after changing the frontend
npx playwright install chromium webkit           # once, unless a browser is already installed
npx playwright test tests/e2e/territories.spec.ts --project=chromium --trace off
npx playwright test -g 'creates a zone' --project=chromium --trace off
```

- The servers of `tests/e2e/support/serve.sh` start by themselves (ports 8010 and 8011) and are reused when already
  running: stop them to start from fresh data, e.g. after changing a seeder or a migration.
- Run `mobile` / `mobile-webkit` too for the `@mobile` tests. `--project=global-state` first runs the projects it
  depends on: add `--no-deps` to run only its specs.
- To debug a failure, run that test again with `--trace on` and read the error context in `test-results/`.
