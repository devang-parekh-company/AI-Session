# Sub-prompt (one task from the approved plan)

Use this for each task from the approved main plan. One task per prompt. Fill in the `<...>` parts.

```text
<role>
Senior Shopware 6.7 / PHP 8.2 engineer on sw67162 (Shopware 6.7.16.2).
</role>

<task>
Implement <T#> from the approved plan for <TICKET-ID>: <task outcome>.
</task>

<context>
Plan and decisions: memory/tasks/<TICKET-ID>.md (template: memory/tasks/_template.md)
Done so far: <T1, T2 ... or "nothing yet">
Files in scope (only these): <@path/one> <@path/two>
Design reference: <Figma frame or screenshot, if UI>
</context>

<constraints>
- Stay within the files in scope. Ask before touching anything else.
- Do not change decisions already recorded in the plan.
- Reuse existing components, services and utilities before writing new ones.
- Never edit vendor/, core or generated files (public/bundles, public/theme, var/); ask before dependency, config, .env or destructive-migration changes (GOVERNANCE.json §3.3); target Shopware 6.7.16.2 and PHP 8.2 only; never read .env* or config/jwt.
- No new dependencies without asking.
</constraints>

<output>
1. Make the change.
2. Run the acceptance check below and show the result (shortest decisive output).
3. Append to the task memory file: what changed, files touched, check result, decisions, next step.
4. Short summary (max 8 lines). Do not commit or push unless I ask.
</output>

<acceptance>
- <specific check for this task, e.g. bin/console lint:twig custom/plugins/<Plugin>/src/Resources/views>
- php -l on changed PHP files and bin/console lint:container pass; report PHPStan/PHPUnit as "not run (not installed)"
- For UI: the result matches the design at desktop and mobile widths (bin/console cache:clear (+ theme:compile for SCSS), then http://localhost/sw67162/public).
- Review: self-review against the Definition of Done in rules/README.json and the change class in GOVERNANCE.json §3 (no git yet, so /code-review and /security-review have no diff)
</acceptance>
```
