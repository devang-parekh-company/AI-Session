---
name: shopware-view-extend
description: Safely extend existing Shopware 6 Storefront templates and Administration components using supported extension mechanisms. Use when adding, modifying, or moving fields, buttons, or UI elements within existing views.
---

# Shopware 6 view extension

## When to use

- A field, button, text or other UI element must be added to, changed in, or moved within an existing Storefront page or Administration view.
- An approved plan names a Twig block or an admin component to extend.

## Inputs

- The approved plan: the target page, element and change.
- `PROJECT-FACTS.json`: Shopware 6.7.16.2 and the authorized custom path, `custom/plugins/`.
- `rules/storefront-development.json` (rules 1 to 17) for Storefront work.
- `rules/administration-development.json` (rules 1 to 12) for Administration work.
- The build and cache commands are listed in step 8.

## Steps

1. Read `PROJECT-FACTS.json` for the Shopware version. Read the rules for the area you change: `storefront-development.json` rules 1 to 3 and `administration-development.json` rules 2 and 3. Read `ai-development-workflow.json` rule 3 for verifying APIs.
2. Find the original template or component in `vendor/shopware/` or in an installed plugin. Record its file path and its block name or component name. Confirm each one exists (rule 3).
3. Pick a stable, named extension point, meaning a named block or a registered component. Never rely on element positions, `nth-child`, or fragile DOM selectors.
4. Apply the mechanism for the area:
   - **Storefront:** override the named block in a file with the same relative path under `src/Resources/views/storefront/`, starting with `{% sw_extends %}`. Call `{{ parent() }}` unless the block is replaced on purpose (storefront rules 1 to 3).
   - **Administration:** extend or override the component with `Shopware.Component.extend()` or `Shopware.Component.override()` and override its template blocks with `{% block %}{% parent %}` (administration rules 2 and 3).
5. Follow the naming, directory and version rules in `storefront-development.json` and `administration-development.json`. Use only the syntax for Shopware 6.7.16.2.
6. Keep all new code inside `custom/plugins/<VendorName>/`. Refuse any other location.
7. Verify template inheritance, component registration, asset entry points and compatibility with other extensions. Confirm the extension point is still defined in `vendor/shopware/`.
8. List every modified file and the commands the person must run. Do not run them:
   - Storefront template change: `bin/console cache:clear` (storefront rule 17).
   - Storefront SCSS or JS change: `bin/build-storefront.sh`, or `bin/console theme:compile` for SCSS only (storefront rule 17).
   - Administration change: `bin/build-administration.sh` (administration rule 12).

## Output

- A table of modified files: `Path | Type | Change | Extension point`.
- The original source: path, and block or component name.
- The build and cache commands the person must run, without running them.
- One line: `Verification: <what was confirmed, or UNCERTAIN: <item>>`.

## Checks

- The original block or component was opened and its name confirmed.
- Every `sw_extends` path and every extended block name exists in `vendor/shopware/` or in the source plugin.
- Every new snippet key is defined in a snippet file under `src/Resources/snippet/`.
- Every new file is inside `custom/plugins/<VendorName>/`.
- No inline `<script>` and no jQuery is used (storefront rules 12 and 14).

## Never

- Edit a parent template, a core component or any file in `vendor/`, or any third-party extension.
- Copy or replace a whole core view when one block would do (storefront rule 2; administration rule 3).
- Use `include` or `extends`. Use `sw_include` and `sw_extends` (storefront rule 3).
- Use a deprecated extension mechanism, or a `sw-*` component where a Meteor equivalent exists (administration rule 5).
- Add styling or functionality the plan does not ask for.
- Hard-code user-visible text. Use snippets (storefront rule 4; administration rule 10).
- Run the build or cache commands, or install dependencies.
- Connect to any database.
