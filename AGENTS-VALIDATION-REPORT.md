# AGENTS-VALIDATION-REPORT — .claude/agents/

Checked: the five files in `.claude/agents/`, against `AGENTS-DESIGN.md` and the standing instructions.
Checked on: 2026-12-29.

## Part 1 — per-agent checks

Tools and readonly are compared with `AGENTS-DESIGN.md` §1. Where the later instructions you gave differ from the design, both are noted.

| file | YAML valid | name matches file | description says when to delegate | tools match design | readonly matches design | model is inherit | five body sections in order | Never covers code boundary | line count | result |
|---|---|---|---|---|---|---|---|---|---|---|
| shopware-6-analyst.md | PASS | PASS | PASS | PASS | PASS | PASS | PASS | PASS | 60 | PASS |
| shopware-6-planner.md | PASS | PASS | PASS | PASS | PASS | PASS | PASS | PASS | 69 | PASS |
| shopware-6-developer.md | PASS | PASS | PASS | PASS | PASS | PASS | PASS | PASS | 65 | PASS |
| shopware-6-tester.md | PASS | PASS | PASS | PASS | PASS | PASS | PASS | PASS | 61 | PASS |
| shopware-6-reviewer.md | PASS | PASS | PASS | PASS | PASS | PASS | PASS | PASS | 70 | PASS |

The tools now match the design for all five agents (Part 3, item 7, resolved).

## Part 2 — cross-checks

| check | result | detail |
|---|---|---|
| No two descriptions claim the same trigger | PASS | analyst: first step for any new requirement. planner: after an analyst brief. developer: after a person approves a plan. tester: after the developer finishes. reviewer: before any merge or approval. |
| Every workflow step has exactly one owning agent | FAIL (design) | Steps 1, 2, 3, 5, 7 and 8 each have one owner. Step 4 is the human. Step 6 has two owners in `AGENTS-DESIGN.md` §4: the tester runs checks and the developer fixes. Not changed here; see Part 3, item 8. |
| Each agent's Output format matches the next agent's Inputs | PASS (after fixes) | analyst → planner: matches. planner → developer: fixed, the developer now names the plan sections. developer → tester: fixed, the tester now names "Files changed". tester → reviewer: fixed, the reviewer now names "Results" and "Failures verbatim". reviewer → human: the verdict. |
| No agent can approve, commit, push, or touch a database other than sw_6_7_16_2 | PASS (after decision) | Approve, commit and push are covered in every Never section. The reviewer has no Bash tool. The test database is `sw_6_7_16_2`, the same as the live database, by your decision. Agents may write to it only after the plan is approved. See Part 3, item 9. |
| `.cursor/agents/` does not contain a file that shadows ours | PASS | The folder does not exist (`ls` returned "No such file or directory"). |

## Part 3 — issues

Re-checked in this run: every Part 1 result above still holds. No agent file was changed in this run. Items 1–6 were fixed in earlier runs, then Part 1 was re-run for each changed file:

1. **shopware-6-analyst.md, Never:** the database line allowed other agents to touch the test database. It now reads "Approve, commit, push or touch any database." Re-run: section and boundary checks PASS.
2. **shopware-6-planner.md, Never:** commit and push were not listed. Added "Commit or push." Re-run: PASS.
3. **shopware-6-developer.md, Inputs:** the planner's sections were not named. Added: Approach, Files, Data model, Views, Security, Tests, Risks. Re-run: PASS.
4. **shopware-6-tester.md, Inputs:** the developer's "Files changed" section was not named. Now refers to it. Re-run: PASS.
5. **shopware-6-reviewer.md, Inputs:** the tester's "Results" and "Failures verbatim" sections were not named. Added. Re-run: PASS.
6. **shopware-6-reviewer.md, Never:** no code boundary and no database rule. Added "Pass a change outside custom/plugins/ that the plan does not list." and "Touch any database." Re-run: PASS. The file is now 70 lines, inside the 30–80 range.

Not changed; needs your decision:

7. **Resolved: tools in `AGENTS-DESIGN.md` now match the agent files.** Updated the roster rows for the analyst (removed Bash), the developer (added Grep, Glob) and the tester (Read, Grep, Glob, Edit, Write, Bash). The tester row is now a write role limited to `tests/` folders, and the roster note says the tester writes test files only.
8. **Step 6 has two owners** in `AGENTS-DESIGN.md` §4. This is in the design document, not in an agent file. Suggested fix: name the tester as the owner of step 6 and make the developer's fix a separate step with its own owner.
9. **Resolved by decision: the test database is `sw_6_7_16_2`, the same as the live database.** Changed to match: `AGENTS-DESIGN.md` (placeholders, the developer and tester rows, G11, database access), the developer Never section, the planner Never section, and the tester steps and Never section. The "never touch the live database" wording is gone. **Risk:** any plugin install, migration or test run now writes to the live shop database. `PROJECT-FACTS.json` lists 0 products, 0 customers and 0 orders, so there is no shop data at risk today. Shopware's test bootstrapper appends `_test` to `DATABASE_URL` (`rules/testing.json`), which would normally send integration tests to `sw_6_7_16_2_test`. Running tests against `sw_6_7_16_2` needs an explicit configuration change, which I have not made.
10. **`PROJECT-FACTS.json` has no test command** and PHPUnit is not installed. The tester will report NOT RUN until that changes.
