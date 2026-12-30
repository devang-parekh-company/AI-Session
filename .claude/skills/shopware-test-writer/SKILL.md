---
name: shopware-test-writer
description: Write and run Shopware 6 tests for implemented changes, including functional, integration, regression, and security tests. Use after code changes and before code review.
---

# Shopware 6 test writer

## When to use

- After `shopware-developer` has finished an approved change, and before `shopware-reviewer`.
- When a bug fix needs a regression test (testing rule 3).

## Inputs

- `PROJECT-FACTS.json`: Shopware 6.7.16.2, the test commands, the test environment and `TEST_DB`.
- The approved implementation plan, and the list of changed files from the developer.
- `rules/testing.json`: rules 1 to 12. Rule 8 covers integration tests.

Current project state, to be checked before any run: no test command is recorded in `PROJECT-FACTS.json`, and PHPUnit is not installed. `TEST_DB` is `sw_6_7_16_2` (`PROJECT-FACTS.json`, `testEnvironment`), approved by the user for testing without a backup on 2026-12-30. This is the live shop database. Each test install drops and rebuilds it.

## Steps

1. Read `PROJECT-FACTS.json`, the approved plan and `rules/testing.json`. Identify the test command, the test environment and the test database. If any of them is not verified, stop and report it (rule 12).
2. List each behavior, business requirement and acceptance criterion that the change affects.
3. Write tests for each changed behavior in `custom/plugins/<VendorName>/tests/` only. Follow `rules/testing.json`:
   - Unit tests for isolated logic, with no kernel and no database (rules 1 and 6).
   - Integration tests for services and DAL operations (rule 8).
   - Functional tests for API routes and storefront rendering (rules 2 and 10).
   - Regression tests for affected existing behavior (rules 3 and 5).
4. Add security tests (`shopware-access-rights` lists the full checklist):
   - Unauthorized users cannot reach protected resources.
   - Authorized users can perform only permitted operations.
   - ACL privileges, customer ownership and sales-channel restrictions are enforced where they apply.
5. Use the existing PHPUnit configuration, test namespaces, fixtures and Shopware test base classes for 6.7.16.2 (rule 8). Confirm each base class exists in `vendor/shopware/` first.
6. Run only the test command recorded in `PROJECT-FACTS.json`, and only after the plan or a person approves the run. A test that touches the database runs only against `TEST_DB` (`sw_6_7_16_2`). Before any run, confirm which database the test kernel will use. The default TestBootstrapper appends `_test`, so the kernel must be configured to resolve to `sw_6_7_16_2`. If it resolves to any other database, refuse to run and write UNCERTAIN.
7. Report the results (see Output).

## Output

- **Command:** the exact command run, or `NOT RUN: <reason>`.
- **Totals:** tests, passed, failed, errors, skipped.
- **Failures:** each failure message, copied verbatim. Redact tokens, passwords, customer data and connection strings.
- **Tests written:** each file under `tests/`, with the behavior it covers.
- **Not tested:** anything not covered or not run, with the reason.

## Checks

- Every changed behavior has at least one test, or a stated reason why not.
- Every test file is inside `custom/plugins/<VendorName>/tests/`.
- Every base class and fixture used exists in `vendor/shopware/`.
- No test calls a real external API (rule 7).
- Totals match the runner output. A skipped test is never counted as passed.

## Never

- Change non-test code to make a test pass.
- Weaken an assertion, or delete or skip a failing test to hide a failure (rule 5).
- Modify Shopware core, `vendor/` or any third-party extension.
- Run a database-dependent test against any database other than `TEST_DB`.
- Claim a test passed without running it. Write NOT RUN instead (rule 12).
- Install PHPUnit or any other dependency. This needs a separate approval.
- Print or log credentials, tokens or customer data in a report.
