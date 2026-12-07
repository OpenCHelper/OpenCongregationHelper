@AGENTS.md

## Git

- Never include `Claude-Session` trailer in commits;
- Always use Conventional Commit style
- Always follow the 50/72 rule for commit titles/messages length;
- Keep commit messages short: they should be for humans and should describe briefly what was the change, not give the full context;
- Add `[skip ci]` to the title of commits that only change documentation, unless they touch `docs/user-documentation/` (shipped in the app);
- Never EVER force-push on the main branch, not even if the user explicitly asks for it; you may force-push ONLY on other branches!

## UI changes

- Whenever applicable and whenever not explicitly asked by the user show before/after side-by-side comparison screenshots at the end;
- Never put screenshots meant only for an issue or a PR in a temporary branch or anywhere else public (other branches,
  gists, image hosts) unless explicitly asked: send them to the user instead;

## E2E tests

- The Playwright tests in `tests/e2e/` (one spec per feature area, run by `run-e2e-tests.yml`) must always follow the
  UI: every change that adds, changes or removes something in the UI (a page, field, action, filter, label, navigation
  item, permission) updates, adds or removes the E2E tests that cover it, in the same change;
- They document what a user does and check that it works end to end: beside the single features, cover the whole
  workflows that chain them (e.g. creating a zone, then a territory in it, then assigning the territory and returning
  it), so that the tests read as the steps a user follows;
- Prefer the helpers of `tests/e2e/support/` (`filament.ts`, `fixtures.ts`, `artisan.ts`, `mail.ts`) and give the
  records unique names (`uniqueName()`), since the tests run in parallel on one database; tests that change the whole
  app (settings, root user) go in `tests/e2e/global-state/`;
- A bug found by an E2E test that is not fixed in the same change stays visible as a `test.fixme` explaining it, never
  as a removed or weakened test.

## CI/CD

- Before creating a PR, or updating one that has neither preview label, always ask the user whether its preview
  should be enabled or disabled, then set the matching label (`preview: on` / `preview: off`) on the PR.
- The rules of the PR previews (labels, manual runs, changing `deploy-preview.yml` and its actions) are in the
  `pr-preview` skill: load it before working on them.
