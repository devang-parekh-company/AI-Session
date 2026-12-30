# Working with Claude Code in this project (VS Code extension)

A short cheat sheet. The project rules live in AGENTS.md, CLAUDE.md, .claude/rules/ (pointers) and rules/*.json (index: rules/rules-index.json). You do not need to repeat them in prompts.

## Per ticket
1. Branch: no git repository yet; when one exists use <type>/<ticket>-<short-description> (rules/git-workflow.json).
2. Start a **new session** in the Claude panel. One ticket per session.
3. Type `/plan`, then paste `main-prompt.md` with the ticket details. Review the plan document. Add inline comments, then approve.
4. Run each task with `sub-prompt.md`. One task per prompt.
5. Before handing over, run the checks: php -l <file>, bin/console lint:container, bin/console lint:twig <views path>, bin/console dal:validate, composer validate --strict --working-dir=<plugin>, bin/console cache:clear (PHPStan/PHPUnit not installed: report "not run"). Then review: self-review against the Definition of Done in rules/README.json and the change class in GOVERNANCE.json §3 (no git yet, so /code-review and /security-review have no diff).
6. Update the task memory (memory/tasks/<TICKET-ID>.md (template: memory/tasks/_template.md)). Hand over: no repository yet, so share the list of changed files and the check results.

## Good habits
- Point to exact files with `@path` instead of describing them. Paste screenshots for UI bugs.
- Say what "done" means and how to check it. This is the biggest quality gain.
- When Claude goes the wrong way, stop it early. Use checkpoints or rewind to undo, not long corrections.
- After two failed corrections, start a new session with a better prompt.
- Keep sessions short. Start a new session for each ticket. Compact or clear long sessions.
- Type `/` to see the commands available in the extension (for example `/plan`, `/mcp`, `/code-review`, `/security-review`).
- Never paste secrets, customer data or production data into the chat.

## When Claude ignores a rule
1. Check the rule is in AGENTS.md, CLAUDE.md or a matching .claude/rules/ file.
2. Make it more specific and checkable.
3. Look for a conflicting instruction elsewhere.
4. If it must always happen, ask for a hook (`.claude/settings.json`).

## Optional (CLI or CI only)
`claude -n <name>`, `claude --resume`, `claude -p` (non-interactive), and the `!` shell shortcut work only in the terminal CLI.
