---
name: shopware-access-rights
description: Define and validate access rights, ACL privileges, and authorization rules for Shopware 6 entities, Administration modules, and API routes. Use whenever an entity, API endpoint, or user permission is created or modified.
---

# Shopware 6 access rights

## When to use

- A new entity, Admin API route, Store API route or admin module is planned or changed.
- A user permission, ACL privilege or sales-channel restriction is added or changed.
- The planner needs the "Security" section of a plan.
- The reviewer checks the security settings of a diff.

## Inputs

- The plan or the diff: the entities, routes and modules involved.
- `PROJECT-FACTS.json`: Shopware 6.7.16.2, the API paths (`/api`, `/store-api`) and the sales channels (shop 1, Headless).
- `rules/security.json`, rules 9 to 12 (authentication and authorization). For ACL naming, `rules/administration-development.json`.
- `reference.md` in this folder: naming conventions, mapping templates, API examples and the test checklist. Open it at step 3 and step 7.

## Steps

1. Read `PROJECT-FACTS.json` for the Shopware version and security standards. Read `rules/security.json` rules 9 to 12 (rule 9 is the authentication rule; the access rules are 9 to 12).
2. List every custom entity, Admin API route, Store API route and admin module in scope. Mark each one that has no access control or no matching permission.
3. For each entity, define the ACL privileges `read`, `create`, `update` and `delete`. Grant only what the feature needs (least privilege). Use the naming in `reference.md`.
4. Map the privileges to the Administration roles `viewer`, `editor`, `creator` and `deleter`, including dependencies between privileges. Use the templates in `reference.md`.
5. Verify server-side checks:
   - Admin API routes: an `_acl` privilege is set on each route (rule 10).
   - Store API and storefront routes: login is required for customer-bound routes, the customer comes from `SalesChannelContext`, and ownership is filtered by the customer's ID (rules 9 and 11).
   - Sales-channel restrictions are applied where the data belongs to one channel.
6. Verify the ACL registration, the privilege dependencies and the module permission checks in the Administration. Confirm each mechanism exists in `vendor/shopware/` before writing it down (rule 3).
7. List the security tests that `shopware-tester` must write, using the checklist in `reference.md`. Cover authorized access, unauthorized access, privilege escalation and data isolation.

## Output

A table with one row per entity, route or module:

| Object | Type | Required privileges | Roles | Server check | Gap |
|---|---|---|---|---|---|

Then the list of security tests for `shopware-tester`. Then one line:

`Access gaps: <list, or NONE>`

If a mechanism cannot be confirmed in `vendor/shopware/`, write `UNCERTAIN: <item>` and ask the person.

## Checks

- Every route and module in scope appears in the table.
- Every privilege name follows the convention in `reference.md`.
- Every privilege dependency is listed and confirmed in `vendor/shopware/`.
- Every server check names the rule number it follows.
- No privilege is granted "for everything" without a written reason in the table.

## Never

- Grant unrestricted access without a written reason in the plan (rule 9 and rule 11 of `security.json`).
- Bypass an ACL check, or use `Context::createCLIContext()` to do so in request code (rule 12).
- Rely only on frontend checks. The server must enforce every access rule (rule 10).
- Assign a role to any user, or change a user's permissions. This skill only defines the rules.
- Read or print values from `.env*`, `config/jwt` or any other secret (rule 14).
- Expose sensitive data in a response, a log or a test fixture.
- Edit Shopware core, `vendor/`, or any third-party extension. Only `custom/plugins/` may change, through an approved plan.
