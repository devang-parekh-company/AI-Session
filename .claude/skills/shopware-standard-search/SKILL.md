---
name: shopware-standard-search
description: Find standard Shopware 6 entities, fields, services, events, templates, components, and extensions that already cover a requirement. Use before planning any custom code.
---

# Shopware 6 standard search

## When to use

- Before any plan that adds code to the Shopware 6.7.16.2 project.
- When an analyst brief needs its "Standard Shopware 6 found" section.

## Inputs

- The requirement, restated in plain words.
- `PROJECT-FACTS.json`: installed Shopware version, architecture and relevant source paths.
- Read-only access to `vendor/shopware/` and `custom/plugins/`.
- `rules/ai-development-workflow.json`: rules 1, 3 and 8, cited in the steps as "rule N".

## Steps

1. Read `PROJECT-FACTS.json`. Confirm the version is 6.7.16.2 and note the source paths (rule 1).
2. Turn the requirement into search terms: business objects, entity names, fields, services, events, routes, templates and components.
3. Search Shopware core, installed plugins and existing custom plugins for:
   - DAL entity definitions, fields, associations and repositories.
   - Services, interfaces, decorators, events and subscribers.
   - Store API and Admin API routes.
   - Storefront Twig templates, blocks and JavaScript plugins.
   - Administration components, modules and extension points.
   - Existing configurations, custom fields and Rule Builder conditions.
   - Installed plugins: list `custom/plugins/*/composer.json` with Glob, then search those folders (read-only). Check install state in `PROJECT-FACTS.json` (`currentStatus.installedPlugins`). Run `bin/console plugin:list` only when a shell is available.
4. For each relevant match, give the file path, class or symbol, and what it already does. Open the file and confirm it exists (rule 3).
5. Rate each match: `Covers it`, `Covers part` or `Does not cover`.
6. List the supported extension mechanisms the matches use. Name the functionality that still needs custom development.

## Output

A table:

| Path | Object | What it does | Fit |
|---|---|---|---|

Then one line:

`Remaining gap: <what is still needed, or NONE>`

If nothing matches, output one row `NONE FOUND` and list the search terms used.

## Checks

- Every path in the table exists. Confirm it with Read or Glob.
- Every class, symbol or block in the table was opened and confirmed.
- No match comes from memory alone.
- The table has one row per relevant match.

## Never

- Edit, create or delete any file, including Shopware core, `vendor/` and `custom/plugins/`.
- Run a write command. Use Read, Glob and Grep. Read-only console commands are allowed only when a shell is available: `bin/console plugin:list`, `bin/console debug:container`, `bin/console debug:event-dispatcher`.
- Invent a class, service, event, block or extension point (rule 3).
- Recommend custom code before this search is finished and the existing functionality is checked (rule 8).
- Connect to any database.
