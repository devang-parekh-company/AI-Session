---
name: shopware-plugin-scaffold
description: Create the skeleton of a new custom Shopware 6 plugin. Run only when a person types `/shopware-plugin-scaffold <PluginName>`.
disable-model-invocation: true
---

# Shopware 6 plugin scaffold

## When to use

- Only when a person types `/shopware-plugin-scaffold <PluginName>`.
- Never load this skill automatically. Never start it from a plan or from another agent.
- Only after a plan for the plugin has been approved by a person.

## Inputs

- `<PluginName>`: the plugin name, in PascalCase (letters and digits, starting with a capital letter).
- `PROJECT-FACTS.json`: Shopware version (6.7.16.2), PHP versions, plugin path and coding standards.
- `reference.md` in this folder: the file and folder templates.

## Steps

1. Read `PROJECT-FACTS.json` for the Shopware version, PHP versions, plugin path and coding standards. Read rule 1 in `rules/ai-development-workflow.json` (rule 1).
2. Refuse if `<PluginName>` is missing, is not PascalCase, or a folder with that name already exists in `custom/plugins/`.
3. Set the target path to `custom/plugins/<PluginName>/`. Refuse any other path.
4. Create only these items, using the templates in `reference.md`:
   - `composer.json`
   - `src/<PluginName>.php`
   - `src/Resources/config/services.xml`
   - `tests/` (an empty folder)
   - `README.md`
5. In `composer.json`, set:
   - a valid Composer package name;
   - `"type": "shopware-platform-plugin"`;
   - PSR-4 autoloading and the plugin namespace;
   - the correct `shopware-plugin-class`;
   - `shopware/core` from `PROJECT-FACTS.json`, and PHP `~8.2.0` only (AGENTS.md: never target PHP above 8.2);
   - no dependencies beyond these.
6. Validate the result: run `composer validate --strict --working-dir=custom/plugins/<PluginName>`, and check that the namespace matches the autoload entry and the class file.
7. List every created file and folder.

## Output

- A list of created files and folders, each with its path.
- The result of `composer validate` (PASS, FAIL or NOT RUN, with the reason).
- One line: `Next step: a person must approve the plan before any code is added.`

## Checks

- The folder is inside `custom/plugins/` only.
- The name is PascalCase and was not already in use.
- `composer.json` contains the required keys, and the namespace matches `src/`.
- No file outside the target folder was changed.

## Never

- Add business logic, custom entities, migrations, services, subscribers, controllers or templates. The skeleton is empty by design (rules 6 and 8).
- Install, activate, update or refresh the plugin. Do not run `plugin:install`, `plugin:refresh` or `composer require` (rule 9).
- Modify Shopware core, `vendor/` or any other plugin (rule 7).
- Run database commands or connect to any database.
- Write outside `custom/plugins/<PluginName>/`.
