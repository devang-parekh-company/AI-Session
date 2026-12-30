# Main prompt (whole ticket, plan only)

Use this at the start of a ticket. In VS Code, type `/plan` first, then paste the prompt with the `<...>` parts filled in. Approve or comment on the plan before any code changes. Then run each task with `sub-prompt.md`.

```text
<role>
Senior Shopware 6.7 / PHP 8.2 engineer on sw67162 (Shopware 6.7.16.2). Follow AGENTS.md, CLAUDE.md, .claude/rules/ and the matching rules/*.json (see rules/rules-index.json).
</role>

<task>
Deliver ticket <TICKET-ID>: <one-line goal>.
Do NOT edit any files yet. Break the work into small tasks (T1, T2, ...), each with one outcome.
</task>

<context>
Project: vanilla Shopware 6.7.16.2 shop (PHP 8.2, Symfony 7.4, MySQL 8.0) at http://localhost/sw67162/public; custom code goes into plugins in custom/plugins/ (none exist yet); sales channels shop 1 (Storefront) and Headless (Store API). Facts: PROJECT-FACTS.json; rules: rules/rules-index.json; approvals: GOVERNANCE.json
Ticket details: <paste the ticket text or link, acceptance criteria from the ticket>
Design: <Figma link or frame, if any>
Relevant code (start here): <@path/to/file or folder>
Task memory: memory/tasks/<TICKET-ID>.md (template: memory/tasks/_template.md) (read it first if it exists; create it if not)
Related repos that may need changes: none
</context>

<constraints>
- Follow the project rules. Never edit vendor/, core or generated files (public/bundles, public/theme, var/); ask before dependency, config, .env or destructive-migration changes (GOVERNANCE.json §3.3); target Shopware 6.7.16.2 and PHP 8.2 only; never read .env* or config/jwt.
- For each task, list the files it touches, so parallel tasks never touch the same file.
- Mark which tasks depend on others.
- If something in the ticket is unclear, list the questions instead of guessing.
- Research only inside the paths above unless you say why you need more.
</constraints>

<output>
1. Short summary of what you found (max 10 lines, with file paths).
2. A table: task id | outcome | files touched | depends on | acceptance check.
3. Open questions for me.
4. Save the approved plan to the task memory file after I approve.
Then wait for my approval.
</output>

<acceptance>
- Every task has a runnable acceptance check, using: php -l <file>, bin/console lint:container, bin/console lint:twig <views path>, bin/console dal:validate, composer validate --strict --working-dir=<plugin>, bin/console cache:clear (PHPStan/PHPUnit not installed: report "not run")
- No two independent tasks edit the same file.
- The plan covers every acceptance criterion of the ticket.
</acceptance>
```
