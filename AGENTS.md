<!-- ai-workflow-setup:start section=agents -->
<!-- Shared AI standard for all tools (Claude Code imports it from CLAUDE.md; Codex reads it directly). Keep it short and checkable. Generated 2026-12-15 from CLAUDE.md, PROJECT-FACTS.json, GOVERNANCE.json and rules/. -->

# sw67162 — Shopware 6 shop

A vanilla Shopware 6.7.16.2 production-template install served by host Apache at `http://localhost/sw67162/public`. There is no custom code yet: `custom/plugins/`, `custom/static-plugins/`, `custom/apps/` are empty and `src/` contains only `Controller/.gitignore`. Not a git repository.

## Stack
- Shopware 6.7.16.2 (core, storefront, administration, elasticsearch), Symfony 7.4.26, PHP 8.2.29, MySQL 8.0.46, Apache 2.
- Node 20.20.2, npm 10.8.2, Composer 2.8.6.
- Facts, versions and env variable names: `PROJECT-FACTS.json`.

## Commands
| Task | Command | Where |
|---|---|---|
| Install / activate plugin | `bin/console plugin:refresh && bin/console plugin:install --activate <PluginName>` | host, project root |
| Clear cache | `bin/console cache:clear` | host |
| Migrations | `bin/console database:migrate --all <PluginName>` (destructive part: `database:migrate-destructive`, needs approval) | host |
| Compile theme | `bin/console theme:compile` | host |
| Build storefront | `bin/build-storefront.sh` (bundle:dump + feature:dump, npm install + production build, then `theme:compile --active-only`) | host |
| Build administration | `bin/build-administration.sh` (npm install + Vite build, then `assets:install`) | host |
| Watch | `bin/watch-storefront.sh` (optional theme name), `bin/watch-administration.sh` | host |
| Queue / tasks | `bin/console messenger:consume async low_priority`, `bin/console scheduled-task:run` | host |
| Checks available now | `php -l <file>`, `composer validate`, `bin/console lint:container`, `bin/console lint:twig <path>`, `bin/console lint:yaml <path>`, `bin/console dal:validate` | host |

- No test or lint tooling is installed (0 Composer dev packages, no root `package.json`). PHPStan, PHPUnit, PHP CS Fixer and PHP Insights are planned in `rules/code-quality.json`; until installed, report them as "not run".
- `APP_ENV=prod` with debug off (set in `.env.local`): template/config changes need `bin/console cache:clear`; storefront SCSS/JS changes need `theme:compile` or a storefront build.
- npm 10.8.2 is installed but the Storefront build requires npm ≥ 11.8.0; storefront builds may fail until npm is upgraded.
- The build/watch scripts run `npm install` inside `vendor/shopware/{storefront,administration}/Resources/app/*` and in plugins with a `package.json`. That `node_modules` output is the only accepted write into `vendor/`.

## Architecture
- Customization goes into Composer path packages, not `src/`. `composer.json` declares `custom/plugins/*`, `custom/plugins/*/packages/*` and `custom/static-plugins/*` as symlinked path repositories: install a plugin with `composer require <vendor/plugin>`, then `plugin:refresh`/`plugin:install`. Plugin `composer.json` requires `shopware/core: ~6.7.0`.
- `src/` (namespace `App\`) is autowired via `config/services.yaml` with attribute routes from `src/Controller/`; project-level Symfony glue only.
- All Shopware code lives in `vendor/shopware/*`: read it to verify classes, services, events and deprecations for 6.7.16.2.
- Two sales channels: shop 1 (Storefront, default `Storefront` theme, no child theme) and Headless (Store API). Changes must not break either.
- OpenSearch installed and configured (`OPENSEARCH_URL`) but disabled (`SHOPWARE_ES_ENABLED=0`). Redis not used. Message transport uses Shopware defaults.
- `BLUE_GREEN_DEPLOYMENT=1` (effective, from `.env.local`): destructive schema changes go only into `updateDestructive()`.
- Symfony MCP server at `/mcp` (`config/packages/mcp.yaml`, `registry: '*'`, localhost only).
- `compose.yaml` / `compose.override.yaml` (MariaDB 11.8, OpenSearch, Mailpit) are not the running stack.
- Apache's document root is `/var/www/html`, not `public/`: every file in the project folder can be fetched over HTTP unless an `.htaccess` blocks it (`memory/` and `.claude/` are blocked).

## Project documents
| File | Holds |
|---|---|
| `PROJECT-FACTS.json` | Installed versions, services, env variable names, infrastructure status |
| `GOVERNANCE.json` | Roles, change classes and approvals (§3), environments and releases, access, AI-assistant limits |
| `rules/rules-index.json` | Index of the development rules in `rules/*.json` and the pointers in `.claude/rules/*.json`; load only the files that match the task |
| `memory/MEMORY.md` | Project and task memory index |

## Rules
Never:
- Never edit `vendor/`, Shopware core, or generated output (`public/bundles`, `public/theme`, `public/media`, `var/`).
- Never use APIs annotated `@internal` or `@deprecated` when a 6.7.16.2 alternative exists; never target PHP above 8.2.
- Never print or copy values from `.env*`, `compose.yaml` passwords or `config/jwt`.
- Never put secrets in `CLAUDE.md`, `AGENTS.md`, `PROJECT-FACTS.json`, `GOVERNANCE.json`, `rules/` or `memory/`.
- Never add Markdown copies of the project documents: they are JSON only (`PROJECT-FACTS.json`, `GOVERNANCE.json`, `rules/*.json`).
- Never claim a check passed unless it ran in this session.

Always:
- Before changing `.env*`, `config/`, `compose*.yaml`, `.htaccess`, installing/updating/removing dependencies or plugins, or running destructive migrations: ask first (GOVERNANCE.json §3.3).
- Always make schema changes through plugin migrations.
- Always verify a class, service ID, event or Twig block exists in `vendor/shopware/` (or with `bin/console debug:container` / `debug:event-dispatcher`) before using it.
- After changing a file in `rules/` or `.claude/rules/`, update `rules/rules-index.json` in the same change and keep the JSON valid.
- Before editing a file, check `.claude/rules/*.json`: each has `paths` globs; if the file matches, read that pointer (and the rule files it names) first. Claude Code does not auto-load these JSON files.
- Never create Markdown files in `rules/` or `.claude/rules/`; rules and pointers are JSON only.
- After project-level facts change (plugin, service, version), update `PROJECT-FACTS.json` and its `meta.lastAnalysed`.

## Workflow
- No git repository yet: there are no branches, commits or PRs. Proposed conventions are in `rules/git-workflow.json`; creating the repository needs approval.
- End every task with a report: files changed, checks run with real results, checks not run and why, open questions.

## Related repositories
- None.
<!-- ai-workflow-setup:end -->
