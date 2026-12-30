# SKILLS-DESIGN — Shopware 6 skills for sw67162

Design only. No skill files are created by this document.

A skill is a reusable procedure that an agent loads when it needs it. Each skill sits in `.claude/skills/<name>/SKILL.md`, with supporting files next to it.

## Rule references

The request asks for rules 00 to 09. This project has no rules numbered 00 to 09. The numbered rules are in `rules/ai-development-workflow.json` (rules 1 to 15). Skills point to those numbers, plus the topic files named below. Skills do not restate rule text.

| Rule | Topic (in `rules/ai-development-workflow.json`) |
|---|---|
| 1 | Read project facts and the rule files for the task |
| 3 | Verify every class, service, event and Twig block in `vendor/shopware/` before use |
| 5 | Ask when a requirement is ambiguous |
| 6 | Change only the files the task needs |
| 7 | Never write to `vendor/`, Shopware core or generated output |
| 8 | Follow existing conventions; no new layers or dependencies without approval |
| 9 | Ask before destructive DB work, deletions, dependency changes, `.env*`, `config/`, `compose*.yaml`, `.htaccess` |
| 13 | Run the relevant checks after implementation |
| 14 | End-of-task report |

Topic files: `rules/storefront-development.json` (Twig, SCSS, JS), `rules/security.json` (ACL, routes, input), `rules/testing.json` (tests), `rules/shopware-development.json` (plugin structure).

`{CUSTOM_ADDONS_PATH}` = `custom/plugins/` (from `PROJECT-FACTS.json`).

---

## 1. Roster

| name | procedure in one line | auto or manual only | used by which agent | inputs | output | supporting files | writes where |
|---|---|---|---|---|---|---|---|
| shopware-6-standard-search | Finds the standard Shopware 6.7.16.2 code, entities, events and Twig blocks that already solve part of a requirement, and checks each one exists in `vendor/shopware/`. | auto | shopware-6-analyst | Requirement text; `PROJECT-FACTS.json`; `rules/shopware-development.json` | Standard-found list: path, symbol, what it does, verified yes/no | `references/search-paths.md` (where to look per topic) | nowhere (read-only) |
| shopware-6-module-scaffold | Creates the plugin skeleton (composer.json, plugin class, services config, empty views folder) for an approved plugin name. | **manual only** (a person types it; the agent never loads it) | shopware-6-developer (only after plan approval) | Approved plugin name and vendor prefix; approved plan reference | List of created skeleton files | `templates/composer.json.tmpl`, `templates/Plugin.php.tmpl`, `templates/services.php.tmpl` | `{CUSTOM_ADDONS_PATH}<VendorName>/` only, or nowhere |
| shopware-6-access-rights | Lists the ACL privileges, route scopes and input checks a new route, entity or admin module needs, based on the existing ones in the project. | auto | shopware-6-planner (security section); shopware-6-reviewer (security check) | Planned routes, entities and views; `rules/security.json` | Security table: privilege or scope, why, existing example path | `references/acl-patterns.md` | nowhere (read-only) |
| shopware-6-view-inherit | Chooses the Twig block to extend, writes the `sw_extends` override with `{{ parent() }}` where possible, and checks the block name exists in core. | auto | shopware-6-developer (Twig and storefront work) | Target page or element; approved plan; `rules/storefront-development.json` | Override plan: source template, block name (verified), override file path, `parent()` use | `references/block-map.md` (common PDP and listing blocks) | nowhere (guidance; the developer writes the file inside `{CUSTOM_ADDONS_PATH}`) |
| shopware-6-test-writer | Writes Shopware test cases for an approved change (unit, storefront or DAL) and lists the exact commands, without running them unless the plan allows. | auto | shopware-6-tester | Approved plan; changed files; `rules/testing.json` | Test files and a test matrix (scenario, expected result, command) | `templates/storefront-test.php.tmpl`, `templates/dal-test.php.tmpl` | `{CUSTOM_ADDONS_PATH}<VendorName>/tests/` only |

---

## 2. Which agent step each skill serves

Agents are in `.claude/agents/`. Steps follow the workflow in `AGENTS-DESIGN.md`.

| Workflow step | Agent | Skill used | Why |
|---|---|---|---|
| 1–2. Understand and investigate | shopware-6-analyst | shopware-6-standard-search | Finds standard code before any plan is written, so the plan extends it, not duplicates it |
| 3. Plan | shopware-6-planner | shopware-6-access-rights | Fills the security section of the plan with verified ACL and scope rules |
| 4. Human approval | (human) | none | No skill can approve a plan |
| 5. Implement — plugin skeleton | shopware-6-developer | shopware-6-module-scaffold (manual only) | Creates the approved plugin skeleton; only when a person invokes it |
| 5. Implement — Twig and storefront | shopware-6-developer | shopware-6-view-inherit | Picks the correct block and `sw_extends` pattern, so core files are never edited |
| 6. Test | shopware-6-tester | shopware-6-test-writer | Writes tests to the approved test folder and lists the commands |
| 7–8. Review and report | shopware-6-reviewer | shopware-6-access-rights (read) | Checks the diff's security settings against the verified patterns |

Notes:
- The analyst and planner are read-only, so they use only read-only skills.
- The developer is the only agent that writes plugin code. Its skills only guide that work, and they add no new write permission.
- `shopware-6-module-scaffold` is manual only. It is the only skill that creates new plugin files in one step, so a person must start it and approve the plan first.
- Skill locations and the manual-only switch are **UNVERIFIED** in this design. They must be checked against the Claude Code skills documentation in the format-check step before any skill file is written.
