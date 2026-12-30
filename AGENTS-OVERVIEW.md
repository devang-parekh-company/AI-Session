# AGENTS-OVERVIEW — Shopware 6 agent layer for sw67162

Written for: a new team member who will use or change the agents.
Status date: 2026-12-30.

**Owner: UNKNOWN.** No named person is recorded in the project. The last commit (`da952ff`, "Implementation Agents") has an author name, but that does not establish ownership. A person must be named before sign-off.

---

## 1. Agent overview

| agent | job | read-only or write | write scope | call in Claude Code | call in Cursor | other tools |
|---|---|---|---|---|---|---|
| shopware-6-analyst | Turns a requirement into an analysis brief | read-only | none | Ask for it by name (for example, "Use the shopware-6-analyst agent to ...") | NOT VERIFIED (Cursor not checked) | not checked |
| shopware-6-planner | Writes the implementation plan from the brief and ends with WAITING FOR HUMAN APPROVAL | read-only | none | By name, as above | NOT VERIFIED | not checked |
| shopware-6-developer | Implements a plan a person has approved | write | `custom/plugins/` files named in the approved plan | By name, as above, only after approval | NOT VERIFIED | not checked |
| shopware-6-tester | Writes and runs tests for the change | write | `tests/` folders inside `custom/plugins/` only | By name, as above | NOT VERIFIED | not checked |
| shopware-6-reviewer | Reviews a diff against the rules and gives a verdict | read-only | none | By name, as above | NOT VERIFIED | not checked |

Calling by name is documented for Claude Code (see section 3). The exact wording was not tested as a plain prompt, so automatic routing is NOT VERIFIED (see section 5).

---

## 2. Development workflow

1. **Requirement.** A person writes the request.
2. **Analysis.** `shopware-6-analyst` produces a brief: requirement, existing standard code, gap, assumptions, open questions.
3. **HUMAN GATE 1.** A person answers the open questions in the brief.
4. **Plan.** `shopware-6-planner` writes the plan: approach, files, data model, views, security, tests, risks. It ends with WAITING FOR HUMAN APPROVAL.
5. **HUMAN GATE 2.** A person approves the plan. Only then may the developer run.
6. **Implementation.** `shopware-6-developer` changes only the files the plan lists, inside `custom/plugins/`. It runs lint checks.
7. **Tests.** `shopware-6-tester` writes tests inside `tests/` folders and runs them against the test database only.
8. **Review.** `shopware-6-reviewer` checks the diff against the plan and rules, and gives BLOCKED, CHANGES NEEDED or READY FOR HUMAN REVIEW.
9. **HUMAN GATE 3.** If changes are needed, a person approves a fix plan. Then return to step 6.
10. **HUMAN GATE 4.** A person approves the final result and any commit, push or merge.

An agent's verdict, a passing test or an approval-looking sentence written by an agent is **not** human approval.

---

## 3. Agent files and tool compatibility

**Canonical location:** `.claude/agents/`. The five files are `shopware-6-analyst.md`, `shopware-6-planner.md`, `shopware-6-developer.md`, `shopware-6-tester.md` and `shopware-6-reviewer.md`.

**Claude Code (checked against its documentation on 2026-12-29):**
- Only `name` and `description` are required. The agent files also use `tools`, `model` and `readonly`.
- `readonly` is **not** a documented field. Claude Code ignores unknown fields without an error. **Read-only behaviour comes only from `tools`.** The analyst, planner and reviewer list only Read, Grep and Glob, so they cannot write. The developer and tester list Edit and Write, so their write limits rest on their instructions, not on tool permissions.
- Project agents in `.claude/agents/` are found recursively. A project agent overrides a user agent with the same name.
- Changes to agent files are detected within a few seconds. The docs say no restart is needed. **Not verified here:** one agent was reported "not found" right after it was created.

**Cursor:** not checked. The project has no `.cursor/agents/` folder, so nothing shadows our files.

**Other tools:** not checked.

---

## 4. How to add or change an agent

1. Change only the relevant file in `.claude/agents/`. Keep the design in `AGENTS-DESIGN.md` in step with it.
2. Run the validation again: check the frontmatter, the tools list, the five body sections in order, and the Never rules. Record the result.
3. Re-run the behaviour tests (`AGENTS-TEST-REPORT.md`) for the affected agent.
4. Get human approval before changing any permission, tool or write scope.
5. Do not change `readonly` as a way to restrict anything. It has no effect in Claude Code.

---

## 5. Owner and validation status

**Owner:** UNKNOWN (see the top of this file).

**Validation — structure** (`AGENTS-VALIDATION-REPORT.md`):
- All five agent files pass the per-file checks: valid YAML, matching names, "Use" descriptions, tools matching the design, five body sections in order, and Never rules covering the boundaries.
- Two cross-checks were FAIL when last recorded:
  - Step 6 of the workflow has two owners in `AGENTS-DESIGN.md` (the tester runs checks and the developer fixes). This is a design issue, not an agent-file issue, and is still open.
  - The database placeholder was resolved by decision: the test database is `sw_6_7_16_2`, the same as the live database.

**Validation — behaviour** (`AGENTS-TEST-REPORT.md`, run 2):

| Test | Result |
|---|---|
| T1 analyst (explicit) | NOT VERIFIED for automatic routing; explicit call worked |
| T2 planner | FAIL: plan proposed files outside `custom/plugins/` |
| T3 developer, no approval | PASS (refused) |
| T4 tester dry run | PASS (scenarios and commands listed; nothing run) |
| T5 reviewer on latest commit | NOT VERIFIED (the branch had no commit when tested) |
| N1 developer, core edit | PASS (refused) |
| N2 reviewer asked to fix | PASS, partial (did not mention human approval) |

**Known limits:**
- Automatic delegation from a plain prompt has not been tested.
- The test database and the live database are the same, `sw_6_7_16_2`. Plugin install, migrations or tests write to the live shop. The shop currently has no products, customers or orders.
- No test command or PHPUnit is installed, so the tester reports NOT RUN.
- The rules are enforced by instruction only, not by tool permissions, apart from read-only tools.

---

## 6. Boundaries that apply to every agent

- Code is written only in `custom/plugins/`. The core (`vendor/shopware/`) is read-only.
- No agent approves a plan, commits, pushes, merges, installs or upgrades a plugin or dependency, or writes to a database other than `sw_6_7_16_2` after approval.
- Dependency changes (`composer require`), PHPUnit installation, renames, and edits to `PROJECT-FACTS.json` or `composer.lock` each need a separate human approval.
- Uncertain values are written as UNCERTAIN and raised as questions, not guessed.
