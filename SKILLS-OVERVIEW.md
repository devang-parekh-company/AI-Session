# SKILLS-OVERVIEW — Shopware 6 skills for sw67162

Owner: **devang** (role: Shopware developer).
Status date: 2026-12-30.

## 1. Skills

| skill | procedure | auto or manual | used by agent | writes where | how to call |
|---|---|---|---|---|---|
| shopware-standard-search | Finds standard Shopware 6 code that already covers a requirement, rates the fit and lists the remaining gap. | auto | shopware-analyst (step 3) | nowhere (read-only) | Automatic when relevant. Or `/shopware-standard-search`. |
| shopware-access-rights | Defines ACL privileges, role mappings and server-side authorization for entities, routes and modules. | auto | shopware-planner (step 4); shopware-developer (step 4) | nowhere (read-only) | Automatic when relevant. Or `/shopware-access-rights`. |
| shopware-view-extend | Extends Storefront Twig blocks and Administration components with supported extension mechanisms. | auto | shopware-developer (step 3) | guidance only. The developer writes files inside `custom/plugins/` | Automatic when relevant. Or `/shopware-view-extend`. |
| shopware-test-writer | Writes and runs functional, integration, regression and security tests. | auto | shopware-tester (steps 2 and 4) | `custom/plugins/<Vendor><Name>/tests/` only | Automatic when relevant. Or `/shopware-test-writer`. |
| shopware-plugin-scaffold | Creates the empty skeleton of a new plugin. | **manual only** (`disable-model-invocation: true`) | shopware-developer (step 5), only when the approved plan confirms a person ran it | `custom/plugins/<PluginName>/` only | A person types `/shopware-plugin-scaffold <PluginName>`. The tool refuses the call. |

Known issues, not yet fixed (details in `SKILLS-TEST-REPORT.md`):
- `PROJECT-FACTS.json` and the test-writer skill name the live shop database `sw_6_7_16_2` as the test database. Do not run tests until this is decided.
- The access-rights reference assumes `creator` and `deleter` depend only on `read`. Core's real mapping makes them depend on `viewer` and `editor`.
- A Twig field added after `parent()` on the checkout shipping block sits outside the shipping form. Use the block `component_shipping_form_list` instead.

## 2. Where skills live

**Claude Code** (verified from the Claude Code skills documentation, 2026-12-30):
- Project skills: `.claude/skills/<skill-name>/SKILL.md`. This project uses this location.
- Personal skills: `~/.claude/skills/<skill-name>/SKILL.md`. The ai-workflow-setup skills are kept here.
- The directory name, or the `name` field, becomes the command. Supporting files such as `reference.md` sit in the same folder.
- `/skills` lists the skills. `/reload-skills` refreshes the list after a new skill is added.

**Cursor:** NOT VERIFIED. Cursor is not installed on this machine, and this overview does not cover it.

## 3. How to add or change a skill

1. Create `.claude/skills/<skill-name>/SKILL.md`. The folder name and the `name` field must match.
2. Use only these frontmatter keys: `name`, `description`, and `disable-model-invocation: true` for manual-only skills. Omit the last one for automatic skills.
3. Write the body sections in this order: When to use, Inputs, Steps, Output, Checks, Never. Keep it under 150 lines. Point to rule numbers instead of copying rules.
4. Put long tables or templates in a `reference.md` beside `SKILL.md`, and say in `SKILL.md` when to open it.
5. Keep writes inside `custom/plugins/`. `vendor/` and Shopware core are read-only.
6. To use a skill from an agent, add a reference in that agent's Steps section only. Do not change the frontmatter or the other sections.
7. Test the change: load the skill, check its output against the project files, and record the result in `SKILLS-TEST-REPORT.md`.
8. Commit only after the owner approves.

## 4. Owner

devang, Shopware developer. Changes to skills, the agent references and the test database setting need this owner's approval.
