# AGENTS-DESIGN — Shopware 6 subagents for sw67162

Design only. No agent files are created by this document.

Source of the workflow: `rules/ai-development-workflow.json`, `taskWorkflow` steps 1–8 (no rule numbered "00" exists). Rule numbers below (e.g. "rule 9") refer to `ai-development-workflow.json`.

Placeholders:
- `sw_6_7_16_2` — the test database. It is the same database as the live shop (decided by the user). Agents may write to it only after the plan is approved.
- The live shop database (see `PROJECT-FACTS.json`) is `sw_6_7_16_2`, the same as the test database. Every write to it needs human approval (G11).

Target versions: Shopware 6.7.16.2, Symfony 7.4.26, PHP 8.2.29.

---

## 1. Roster

| name | job in one line | when to delegate | inputs | output | read-only or write | write scope | tools |
|---|---|---|---|---|---|---|---|
| shopware-6-analyst | Finds the existing code, the installed Shopware APIs and the rules that apply to a request. | Start of every task (workflow steps 1–2). | User request; `PROJECT-FACTS.json`; relevant `rules/*.json` and `.claude/rules/*.json`. | Findings note: relevant files, verified classes/services/events/Twig blocks (with `vendor/shopware/` paths), applicable rules, open questions. | Read-only | None | Read, Grep, Glob |
| shopware-6-planner | Writes the minimal change plan: files, extension points, checks, and which rules need approval. | After the analyst's findings are accepted (step 3). | Analyst findings; user request. | Plan document (files to change, extension points used, checks to run, approval items per rule 9). | Read-only (the plan is returned in the reply, not saved as a file) | None | Read, Grep, Glob |
| shopware-6-developer | Implements the approved plan with the smallest diff. | Only after the human approval gate (step 5). | Approved plan; analyst findings. | Changed files list and a short change summary. | Write | `custom/plugins/<Vendor><Name>/**` for the plugin named in the plan. Anything else (`src/`, `config/`, `.env*`, `compose*.yaml`, `.htaccess`, `vendor/`, `var/`, `public/bundles|theme|media|sitemap`, `composer.lock`, `rules/`) only if the plan names it and the human approved it. | Read, Grep, Glob, Edit, Write, Bash (`php -l`, `bin/console lint:container`, `lint:twig`, `lint:yaml`, `dal:validate`, `cache:clear`, `plugin:refresh`; `plugin:install` and migrations only against `sw_6_7_16_2`, after approval) |
| shopware-6-tester | Runs the checks and tests the plan requires, and reports the real results. | After implementation (step 6). Also for any re-run after a fix. | Changed-files list; plan's check list; `code-quality.json`, `testing.json`. | Tests written (paths under `tests/`); the command run, or "NOT RUN: reason"; a results table (tests, passed, failures, errors, skipped); every failure and error message pasted verbatim. | Write, tests only. Runs commands, which may write runtime output (`var/` cache). | `tests/` folders inside `custom/plugins/<Vendor><Name>/` only. No source edits. No edits to tests, baselines or configs to make checks pass (rules 11–12). | Read, Grep, Glob, Edit, Write, Bash (test and check commands only; database access only to `sw_6_7_16_2`, after approval) |
| shopware-6-reviewer | Self-reviews the diff against the Definition of Done and writes the end-of-task report. | After checks (steps 7–8). | Changed-files list; plan; tester report; `README.json` (Definition of Done). | Review verdict (pass / fix needed, with reasons) and the end-of-task report in the rule 14 format. | Read-only | None. The report is returned in the reply. `PROJECT-FACTS.json` updates are proposed to the human, not written here. | Read, Grep, Glob |

Notes on the roster:
- The developer writes plugin code. The tester writes test files only, under `tests/` folders. The analyst, planner and reviewer are read-only.
- No agent has git, install, or deploy tools. Committing and pushing are human actions (see section 3).

---

## 2. Handoffs

Passed in order. Each handoff is a message, not a shared file.

1. **Human → analyst**: user request (verbatim).
2. **analyst → planner**: findings note (relevant files, verified APIs with `vendor/shopware/` paths, applicable rules, open questions).
3. **planner → human**: plan (files, extension points, checks, rule-9 approval items). Stops here until approved.
4. **human → developer**: approved plan, with any approval items the human has granted, named one by one.
5. **developer → tester**: changed-files list, change summary, the plan's check list.
6. **tester → developer** (only if a check failed): failing command and output. The developer fixes the cause. The tester re-runs. Tests and configs are never edited to pass.
7. **tester → reviewer**: check report (commands, exit codes, outputs, "NOT RUN" items with reasons).
8. **reviewer → human**: verdict and end-of-task report (files changed, checks with real results, manual verification, open questions). Also any proposed `PROJECT-FACTS.json` update, for the human to approve.

---

## 3. Human gates

No agent approves its own work or a plan. Work stops at each gate until a human answers.

| # | Gate | Where | Who decides | Why |
|---|---|---|---|---|
| G1 | Plan approval | After step 3 | Human | Workflow step 4; no agent may approve a plan. |
| G2 | Destructive database operations or migrations | Before any destructive migration, on any DB | Human | Rule 9. |
| G3 | Deleting files or data | Before any deletion | Human | Rule 9. |
| G4 | Installing, updating or removing dependencies or plugins | Before `composer require/update/remove`, `plugin:install`, `plugin:uninstall` | Human | Rule 9; `AGENTS.md` (`GOVERNANCE.json` §3.3). |
| G5 | Changing `.env*`, `config/`, `compose*.yaml`, `.htaccess` | Before the edit | Human | Rule 9; `AGENTS.md`. |
| G6 | Major architectural change or new layer or dependency | In the plan | Human | Rule 8. |
| G7 | Ambiguous or conflicting requirements | Any step | Human | Rule 5. |
| G8 | Suppressing a static-analysis error, or lowering a check level | Before the change | Human, with a written reason | Rule 11. |
| G9 | Commit | After review | Human | Git is not set up; committing needs approval (`AGENTS.md`). Not in the workflow; listed here as a rule. |
| G10 | Push, merge, or any outward-facing publish | Any time | Human | Outward-facing; approval required. |
| G11 | Any write to `sw_6_7_16_2` (the test and live database) | Any time | Human | Only after the plan is approved. Agents may not write to any other database. |
| G12 | `PROJECT-FACTS.json` update | After reviewer report | Human | Workflow step 8 says to update it if facts change; the human approves the content. |

---

## 4. Ownership check

Each workflow step, the single agent that owns it, and what it must not do.

| Step | Workflow step (`taskWorkflow`) | Owner | Must not |
|---|---|---|---|
| 1 | Understand the request; read project facts and rules | shopware-6-analyst | Invent requirements (rule 5). |
| 2 | Investigate existing code and installed Shopware source | shopware-6-analyst | Assume a class or event exists without checking `vendor/shopware/` (rule 3). |
| 3 | Plan the minimal change; name the extension points | shopware-6-planner | Approve its own plan (workflow step 4). |
| 4 | Ask for approval where rule 9 applies | Human (gate G1–G6) | Be skipped by any agent. |
| 5 | Implement | shopware-6-developer | Edit files outside the plan's scope; touch `vendor/`, `var/` or generated output (rule 7). |
| 6 | Run checks and tests; fix issues properly | shopware-6-tester (runs); shopware-6-developer (fixes) | Edit tests, configs or baselines to pass; skip checks (rules 11–12). |
| 7 | Self-review the diff against the Definition of Done | shopware-6-reviewer | Change code; approve its own changes. |
| 8 | Report (rule 14); update `PROJECT-FACTS.json` if facts changed | shopware-6-reviewer (writes the report); human approves any `PROJECT-FACTS.json` change (G12) | Claim a check passed unless it ran and succeeded in this session (rule 15). |

Cross-cutting ownership:

| Action | Owner | Rule |
|---|---|---|
| Read `.env*` or any secret value | Nobody. Denied for all agents. | Rule 10; `PROJECT-FACTS.json`. |
| Commit, push, merge | Human only | G9, G10. |
| Install modules or dependencies | Human approves (G4); developer runs the command after approval | G4. |
| Database access | Tester and developer, `sw_6_7_16_2` only, after the relevant gate | G11. |
