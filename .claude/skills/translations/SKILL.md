---
name: translations
description: Adds, changes or removes interface texts in the three languages of the app (English, Italian, Spanish) under lang/. Use whenever a change adds or edits a label, message, notification, email or any other text a user sees, or when the Translations check fails.
---

# Translations

Every text a user sees exists in **English, Italian and Spanish**, with the same keys (`CONTRIBUTING.md`, "What a
change includes"). The `Check Translations` workflow (`check-translations.yml`) fails when a key is missing in one of
them.

## Where the texts go

| Text | File | Used as |
| --- | --- | --- |
| Filament resources, their fields, columns, actions, notifications, emails | `lang/{en,it,es}/filament-resources.php` | `__('filament-resources.<resource>.<key>')` |
| Custom pages, widgets, settings, profile, setup... | the file of the area: `filament-pages.php`, `filament-widgets.php`, `settings.php`, `profile.php`, `setup.php`, `navigation.php`, `departments.php`, `ai-assistants.php`, `import.php`, `export.php`... | `__('<file>.<key>')` |
| Strings of Laravel and of packages translated by their English text | `lang/{en,it,es}.json` | `__('The English text')` |
| Overrides of package translations | `lang/vendor/<package>/<locale>/` | `__('<package>::<file>.<key>')` |

Reuse the existing group of the resource or page (e.g. `filament-resources.storage_location.*`) and the existing
words for the same thing: look them up in the three files first. Never write an English text inline in PHP or Blade.

## Workflow

1. Find the group the text belongs to, and add the key to it in the three files of `lang/en`, `lang/it` and
   `lang/es`, at the same position, so that the files are easy to compare.
2. Translate it: never leave the English text in the Italian or Spanish file. Match the terms already used in that
   language (e.g. the Italian names of territories, assignments, campaigns and publishers in the other keys), the tone
   (the users are addressed informally in Italian, *tu*) and the placeholders (`:name`, `:count`) exactly.
3. For counts, use `trans_choice()` with the plural forms (`'{1} :count day|[2,*] :count days'`), as the other keys do.
4. Removing a text removes its key from all three files, once nothing uses it (search for the key first).
5. Run the check and the tests that render the text:
   ```shell
   php artisan translations:check --excludedDirectories=vendor
   php artisan test --compact --filter=InterfaceTranslationsTest
   ```

## Tests

When a text could easily stay in English (a package label, a Filament default, a relation manager), add a test to
`tests/Feature/InterfaceTranslationsTest.php` that sets the locale to `it` and checks that the page shows the Italian
text and not the English one.

## Not here

- The in-app user guide (`docs/user-documentation/`) is translated separately: see the `user-documentation` skill.
- Translatable record fields (`Poster`, `Publication`, with `HasTranslations`) are data, not interface texts.
- The `lang/vendor` check of the workflow only warns: still keep the overrides complete for the three languages.
