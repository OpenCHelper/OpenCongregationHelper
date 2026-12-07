---
name: new-feature
description: Checklist of everything a feature of this app includes, from the model to the changelog - migration, model, factory, seeders, Filament resource, policy and Shield permissions, roles, translations, user guide, Pest and E2E tests, changelog and checks. Use when adding a new model or Filament resource, a new page or action, or any feature a user sees, and before opening the pull request of one, to check that nothing is missing.
---

# New feature checklist

What a change includes comes from `CONTRIBUTING.md` ("What a change includes", "Checks"): if it differs from this
file, it wins. Skip the steps that don't apply, but go through all of them. Follow the existing code of the closest
feature (a small one: `StorageLocations`; a full one: `Posters` or `TerritoryZones`), and load the skills of each step
(`filament-development`, `laravel-best-practices`, `pest-testing`...).

## 1. Data

- [ ] **Migration** (`php artisan make:migration --no-interaction`): it must work on MySQL and SQLite, with and without
      a table prefix (`DB_PREFIX`): no raw SQL without the prefix, and index names within 64 characters.
- [ ] **Model** in `app/Models`: casts in `casts()`, relations with return types. Use `LogsActivity` (with
      `getActivitylogOptions()`) when its changes should appear in the activity log, as the other models do.
- [ ] **Factory** in `database/factories`, with states for the cases the tests need.
- [ ] **Dummy data**: a `Fake<Model>Seeder` called by `FakeDataSeeder` (development and previews), and records with
      known names in `E2eSeeder` only when the E2E tests need them.
- [ ] `php artisan ide-helper:models --nowrite` to update `_ide_helper_models.php`.

## 2. Interface and permissions

- [ ] **Filament resource** in `app/Filament/Resources/<Plural>/`, like its siblings: every label from the
      translations (`getModelLabel()`, `getPluralModelLabel()`, fields, columns, actions, notifications), its group
      from the `NavigationGroup` enum, and `HasKnowledgeBase` with `getDocumentation()` pointing to its guide page.
      Add the resource to the `$resources` list of `UserDocumentationTest`, so that the test checks these pages exist.
- [ ] **Policy** in `app/Policies`, like `StorageLocationPolicy`: each action the resource offers checks its permission
      (`ViewAny:<Model>`, `Create:<Model>`...), and every other action returns `false`, since Filament allows an action
      without a policy method.
- [ ] **Permissions**: add the resource with the actions it offers to `resources.manage` in
      `config/filament-shield.php`. `ShieldSeeder` creates them (run by `och:install` and `och:post-deploy`), and
      `ShieldSeederTest` checks that they match the policy.
- [ ] **Roles**: give the permissions to the roles that need them in `FakeRoleSeeder` (territory servant, service
      overseer, group overseer, publisher). `E2eSeeder` uses it too, so the E2E users get them.
- [ ] **AI assistants**: when the feature should be reachable from the MCP server, a tool in `app/Mcp/Tools`
      (extending `CongregationTool`), registered in `app/Mcp/Servers`, checking the same permissions (see
      `McpToolsTest` and `McpPermissionsTest`).

## 3. Texts and guide

- [ ] **Translations** in English, Italian and Spanish: see the `translations` skill.
- [ ] **User guide** in English and Italian, with screenshots: see the `user-documentation` skill.

## 4. Tests

- [ ] **Pest feature tests** in `tests/Feature` (`php artisan make:test --pest <Name>Test`): the pages and actions per
      role (allowed and denied), validation, and the business rules. Use the factories.
- [ ] **E2E tests**: the steps a user follows, and the workflows the feature joins: see the `e2e-testing` skill.

## 5. Changelog

- [ ] An entry under `## [Unreleased]` in `CHANGELOG.md`: see the `changelog` skill.

## 6. Checks

Run the ones related to the change before pushing:

```shell
vendor/bin/pint --dirty --format agent
php artisan test --compact --filter=<Name>
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/filacheck
php artisan translations:check --excludedDirectories=vendor
npx playwright test tests/e2e/<area>.spec.ts --project=chromium --trace off
```

## 7. Pull request

- [ ] Conventional Commit titles following the 50/72 rule; `[skip ci]` only for documentation-only commits outside
      `docs/user-documentation/`.
- [ ] Before/after screenshots of the interface changes, sent to the user (never pushed anywhere public).
- [ ] Ask the user whether the PR gets a preview, and set its label: see the `pr-preview` skill.
