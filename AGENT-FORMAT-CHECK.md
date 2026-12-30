# AGENT-FORMAT-CHECK — subagent files in Claude Code

Machine check run on: Linux, user `pcg`, project `/var/www/html/sw67162`.

Installed Claude Code version: UNVERIFIED. `claude --version` returned `claude: command not found` (exit 127). The CLI is not on this shell's PATH.

Places searched for a Claude Code install: `~/.local/bin/claude`, `/usr/local/bin/claude`, `/usr/bin/claude`, `~/.npm-global/bin/claude`, the global npm package list, and `node_modules/@anthropic-ai` in the project. None found.

Places searched for existing subagent folders: `.claude/agents/` (project) and `~/.claude/agents/` (user) do not exist.

Only the text of this session's Agent tool was available as a reference. It mentions `.claude/agents/*.md` frontmatter for agent definitions. That is a pointer, not a test, so no row below is marked VERIFIED.

| item | Claude Code | VERIFIED or UNVERIFIED | how you checked |
|---|---|---|---|
| Folder each tool reads for project subagents | Not confirmed. The Agent tool text refers to `.claude/agents/*.md`. | UNVERIFIED | Read the Agent tool text in this session. Searched for `.claude/agents/` and the Claude CLI install. The CLI could not be run. |
| Whether Claude reads `.claude/agents/`, and which folder wins on a name clash | Not confirmed. No test agent was created, to avoid adding files to the project. | UNVERIFIED | No runnable CLI, and no agent file was created to test it. |
| Frontmatter fields each tool supports | Not confirmed. The Agent tool text mentions `model` and tool settings in agent definitions. The full list was not checked. | UNVERIFIED | Read the Agent tool text only. No docs or CLI help were available locally. |
| What each tool does with a field it does not know | Not confirmed. | UNVERIFIED | Not tested. Requires a running tool. |
| How to call a subagent explicitly | Not confirmed. The Agent tool takes `subagent_type`, `description` and `prompt`. Calling a named project agent has not been tested. | UNVERIFIED | Read the Agent tool parameter schema in this session. Not tested by calling a project-defined agent. |
| Whether a subagent can start another subagent | Not confirmed. | UNVERIFIED | No test run. The Agent tool text does not say either way. |

Not done: no subagent file was created or changed. The check was read-only apart from this file.
