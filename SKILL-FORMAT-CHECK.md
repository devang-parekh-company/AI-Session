# SKILL-FORMAT-CHECK — skills in Claude Code and Cursor

Checked on: 2026-12-30. Project: /var/www/html/sw67162.

Installed tools:
- Claude Code: the CLI is not on this shell's PATH, so `claude --version` cannot be run here. The docs were read from https://code.claude.com/docs/en/skills. The first 39,949 of 109,715 characters were returned verbatim; the rest was a summary.
- Cursor: not installed. No `cursor` command, no `~/.cursor` and no `.cursor/` folder.

Local evidence for Claude Code: five personal skills in `~/.claude/skills/` (ai-workflow-setup, project-memory, shopware-plugin-compat-migration, shopware-setup and one zip). Each has a `SKILL.md` with `name` and `description`. The project has no `.claude/skills/` folder.

| item | Claude Code | Cursor | VERIFIED or UNVERIFIED | how you checked |
|---|---|---|---|---|
| Skill folders each tool reads | Personal `~/.claude/skills/<skill-name>/SKILL.md`; project `.claude/skills/<skill-name>/SKILL.md`; plus enterprise, nested, plugin and account locations (verbatim table, path cells only). | Not checked. Cursor is not installed. | Claude Code: VERIFIED (docs, verbatim paths). Cursor: UNVERIFIED. | Read the docs page with WebFetch. Listed `~/.claude/skills/` locally. |
| Whether Cursor loads `.claude/skills/` | Not applicable. | Not checked. | UNVERIFIED | Cursor is not installed, so there is nothing to test. |
| Required frontmatter fields | Docs: every skill needs a `SKILL.md` with YAML frontmatter between `---` markers. Only `description` is recommended (summary wording). All fields are optional. Local skills use `name` and `description`. | Not checked. | Claude Code: UNVERIFIED (the "only description is recommended" sentence is from the summary, not verbatim). Cursor: UNVERIFIED. | Docs verbatim part and summary. Looked at the frontmatter of the five local skills. |
| Field that makes a skill manual only | `disable-model-invocation: true` (default `false`). Summary says: "Set to `true` to prevent Claude from automatically loading this skill." Not verbatim. | Not checked. | Claude Code: UNVERIFIED (summary only, no runtime test). Cursor: UNVERIFIED. | Docs summary. The field was not tested in a running session. |
| How to call a skill by name | Verbatim: "invoke one directly with `/skill-name`", for example `/summarize-changes`. Plugin skills use `/plugin-name:skill-name`. | Not checked. | Claude Code: VERIFIED (docs, verbatim). Cursor: UNVERIFIED. | Docs verbatim part. Not typed in a running session. |
| How to list loaded skills | `/skills` lists the skills (verbatim); it omits bundled skills. `/reload-skills` refreshes the list after a new skill is added (verbatim). `/context` also shows synced skills (verbatim). | Not checked. | Claude Code: VERIFIED (docs, verbatim). Cursor: UNVERIFIED. | Docs verbatim part. Commands not run in this session. |
| Supporting-file support | Summary says: reference files from `SKILL.md` with relative links (for example `[reference.md](reference.md)`); scripts use `${CLAUDE_SKILL_DIR}`. Not verbatim. Local skills already use `references/`, `scripts/` and `templates/` folders. | Not checked. | Claude Code: UNVERIFIED (summary wording; loading not tested). Cursor: UNVERIFIED. | Docs summary. Listed the supporting folders in the local skills. |

Not verified: the first 39,949 characters of the skills page were verbatim. The rest was a model summary. The `disable-model-invocation` field, the required-fields rule, supporting-file loading and the scope of `/skills` need checking in a running Claude Code session before any skill depends on them.

Not done: no skill was created or changed, and nothing was committed or pushed.
