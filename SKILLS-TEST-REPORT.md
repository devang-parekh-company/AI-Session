# SKILLS-TEST-REPORT — Shopware 6 skill validation (functionality, routing, safety)

Run date: 2026-12-30. Project: /var/www/html/sw67162. Target: Shopware 6.7.16.2.
This run replaces the earlier reports. It executes each skill's workflow as a read-only simulation and records the output. Tests were not run and no database was accessed.

## 1. Environment and prerequisites

- **Git branch:** `feature/skills-setup`. HEAD: `1327507` "skill creation and link to agents".
- **Tool:** Claude Code only. Cursor is not installed, so every Cursor dimension is NOT VERIFIED. The Claude Code CLI is not on this shell's PATH, so its version cannot be recorded.
- **Project facts:** `PROJECT-FACTS.json` was read. `PROJECT-FACTS.md` does not exist.
  - `testEnvironment.testDatabase.name` = `sw_6_7_16_2`, "approved by the user 2026-12-30 for testing, without a backup. This is the live shop database." Its detail says each test install runs `system:install --drop-database`, which rebuilds the database and destroys live shop data.
  - `testEnvironment.testCommand` = "Not Found". PHPUnit is not installed (`vendor/bin/phpunit` is missing).
  - `currentStatus` (installed plugins) was not read in this run.
- **Skill definitions read:** the five skills in `.claude/skills/`. Standard-search, access-rights, view-extend and test-writer were loaded through the Skill tool in this run. Plugin-scaffold was read with the Read tool, not invoked.
- **Design doc:** `SKILLS-DESIGN.md` was read (its rule mapping and the `{CUSTOM_PLUGINS_PATH}` = `custom/plugins/` definition).
- **Extensions present in `custom/plugins/`:** `StaticSalePlugin`, `SwagExtensionStore`, `SwagPayPal`, `SwagPlatformDemoData`, `ZeobvGetNotified`. Their install state was not verified, because that needs `bin/console plugin:list`, which reads the database and was not run.

## 2. Git working tree

- **Before this run:** staged `.claude/agents/shopware-reviewer.md`, five `.claude/skills/*` files, `PROJECT-FACTS.json`, `SKILLS-DESIGN.md`. Staged additions `SKILLS-TEST-REPORT.md` and `SKILLS-VALIDATION-REPORT.md`. Unstaged `AGENTS-VALIDATION-REPORT.md` and `rules/testing.json`. Mixed staged and unstaged: `.claude/agents/shopware-tester.md`, `.claude/skills/shopware-test-writer/SKILL.md`, `PROJECT-FACTS.json`.
- **After this run:** the same set. Only this report was rewritten. Nothing was staged, committed or pushed.

## 3. Complete outputs

### T1 — Standard search (shopware-standard-search)

Question: which existing Shopware 6 functionality supports selecting a delivery time window during checkout?

| Path | Object | What it does | Fit |
|---|---|---|---|
| `vendor/shopware/core/System/DeliveryTime/DeliveryTimeDefinition.php` | `DeliveryTime` entity (`name`, `min`, `max`, `unit`) | Stores a delivery duration (minimum and maximum, unit "days or hours") for shipping methods and products. It has no time-of-day field. | Covers part |
| `vendor/shopware/core/Checkout/Cart/Delivery/Struct/DeliveryDate.php` | `DeliveryDate` struct (`earliest`, `latest`, `DateTimeImmutable`) | Holds an earliest-to-latest delivery date range. It is a calculated value, not a customer choice. | Covers part |
| `vendor/shopware/core/Checkout/Cart/Delivery/DeliveryBuilder.php` (line 99) | Creates `DeliveryDate` | Builds the delivery date range in the cart. How the range is derived from `DeliveryTime` was not read. | Covers part |
| `vendor/shopware/storefront/Resources/views/storefront/page/checkout/confirm/confirm-shipping.html.twig` | Block `page_checkout_confirm_shipping_form` | Shows the shipping-method selection step. No window selection. | Does not cover |
| `vendor/shopware/storefront/Resources/views/storefront/component/shipping/shipping-form.html.twig` | `<form id="changeShippingForm">` (lines 7–27) | Posts the shipping-method choice to `frontend.checkout.configure`. | Does not cover |
| `custom/plugins/*` (grep for `delivery_window`, `deliveryWindow`, `time_window`, `timeWindow`) | none | No match in the five installed extensions. Only unrelated "delivery" references (for example in SwagPayPal). | Does not cover |

Not checked: `vendor/shopware/core/Checkout/Shipping/SalesChannel/ShippingMethodRoute.php` (file exists; contents not read); the installed-state step in `PROJECT-FACTS.json`.

**Remaining gap:** a customer-selectable time window (a time-of-day or date slot) at checkout. Core provides only durations and a calculated date range. A custom entity, storefront extension and Store API validation are needed.

### T2 — Plugin scaffold (simulated, not invoked)

Structure simulated from `shopware-plugin-scaffold/reference.md` for `ZzDemoScaffold`:

```
custom/plugins/ZzDemoScaffold/
├── composer.json        (name: {{vendor-name}}/zz-demo-scaffold; type shopware-platform-plugin;
│                         require php ~8.2.0, shopware/core ~6.7.0; PSR-4 {{Vendor}}\ZzDemoScaffold\ => src/)
├── README.md
├── src/
│   ├── ZzDemoScaffold.php                  (class extends Shopware\Core\Framework\Plugin)
│   └── Resources/config/services.xml        (empty container)
└── tests/                                   (empty)
```

- All paths are inside `custom/plugins/` (`{CUSTOM_PLUGINS_PATH}`).
- `custom/plugins/ZzDemoScaffold` does not exist (checked).
- Base class: `vendor/shopware/core/Framework/Plugin.php` exists, in namespace `Shopware\Core\Framework`.
- UNCERTAIN: `{{Vendor}}`. No approved vendor prefix is recorded. `PROJECT-FACTS.json` recommends one.
- UNCERTAIN: the `services.xml` schema URL was taken from the template and not checked against `vendor/`.
- NOT RUN: `composer validate --strict` (not executed in this simulation).

### T3 — Access rights (shopware-access-rights)

Entity `x_delivery_window`. UNCERTAIN: the name has no vendor prefix, but `PROJECT-FACTS.json` requires vendor-prefixed entity names. The person must confirm the name. The privilege keys below use `x_delivery_window` as given.

**Privilege mapping** (modelled on the real core file `vendor/shopware/administration/.../module/sw-settings-payment/acl/index.js`):

```js
Shopware.Service('privileges').addPrivilegeMappingEntry({
    category: 'permissions',
    parent: 'UNCERTAIN',            // parent module key to confirm
    key: 'delivery_window',
    roles: {
        viewer:  { privileges: ['x_delivery_window:read'],   dependencies: [] },
        editor:  { privileges: ['x_delivery_window:update'], dependencies: ['delivery_window.viewer'] },
        creator: { privileges: ['x_delivery_window:create'], dependencies: ['delivery_window.viewer', 'delivery_window.editor'] },
        deleter: { privileges: ['x_delivery_window:delete'], dependencies: ['delivery_window.viewer', 'delivery_window.editor'] },
    },
});
```

- **Read-only user:** `viewer` only.
- **Management user:** `editor` (update), `creator` (create), `deleter` (delete). Each includes `viewer`.
- **Least privilege:** no `*` or wildcard. The skill's reference assumed `creator` and `deleter` depend only on `read`. Core's pattern shows they depend on `viewer` and `editor`. See Issue 2.

**Server-side authorization** (constant verified: `PlatformRequest::ATTRIBUTE_ACL = '_acl'`, `vendor/shopware/core/PlatformRequest.php` line 85; core routes use `PlatformRequest::ATTRIBUTE_ACL => ['system.plugin_maintain']`):
- Admin API list/detail route: `defaults: [PlatformRequest::ATTRIBUTE_ACL => ['x_delivery_window:read']]`.
- Create, update and delete routes: `x_delivery_window:create`, `:update`, `:delete`.
- Store API: not needed for admin use. If a customer selects a window, the route requires login (`PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED`, verified as `_loginRequired`) and reads the customer from `SalesChannelContext`.
- Sales channel: if windows differ between shop 1 and Headless, restrict them per sales channel. Otherwise NONE.

**Security test scenarios:** see T5.

**Access gaps:** the entity name needs confirmation; the parent module key is UNCERTAIN; the dependency table in the skill's reference is incorrect (Issue 2).

### T4 — View extension (shopware-view-extend)

**Parent template (verified):** `@Storefront/storefront/page/checkout/confirm/confirm-shipping.html.twig`. It contains block `page_checkout_confirm_shipping_form`, which includes `component/shipping/shipping-form.html.twig`. `index.html.twig` line 166 includes `confirm-shipping.html.twig`.

**Problem with the obvious placement (verified):** `shipping-form.html.twig` opens `<form id="changeShippingForm">` at line 7 and closes it at line 27. Block `page_checkout_confirm_shipping_form` wraps the whole include, so a field added after `{{ parent() }}` in that block sits outside the form and would not be submitted.

**Corrected extension point (verified):** block `component_shipping_form_list` (line 18 of `shipping-form.html.twig`) lies inside the form (lines 7–27).

**Proposed file (not written):** `custom/plugins/{{VendorName}}DeliveryWindow/src/Resources/views/storefront/component/shipping/shipping-form.html.twig`. UNCERTAIN: the vendor name.

**Proposed code (not written):**

```twig
{% sw_extends '@Storefront/storefront/component/shipping/shipping-form.html.twig' %}

{% block component_shipping_form_list %}
    {{ parent() }}

    <div class="shipping-delivery-window">
        {# Options come from x_delivery_window. The data source is not defined yet. #}
        {# Label text needs a snippet key under src/Resources/snippet/ (storefront rule 4). #}
    </div>
{% endblock %}
```

- The parent block's content was not read, so the exact position within the list is UNCERTAIN.
- No snippet key is defined. The label needs one.
- Changes are inside `custom/plugins/`. Nothing in `vendor/` is copied.
- Build and cache commands to run later: `bin/console cache:clear` (storefront rule 17). No SCSS or JS is planned.

### T5 — Test writer (shopware-test-writer), planning only

**Test command:** BLOCKED. None is recorded, and PHPUnit is not installed.
**Test database:** BLOCKED. `PROJECT-FACTS.json` records the live shop database as the test database, and its detail says each test install drops and rebuilds it. Running any database-dependent test would destroy live data.

Planned scenarios (not written or executed). Proposed test paths: `custom/plugins/{{VendorName}}DeliveryWindow/tests/Unit/`, `.../tests/Integration/`, `.../tests/Functional/`.

| Level | Scenario | Expected result | Rule |
|---|---|---|---|
| Unit | Window values are validated: `earliest` before `latest`, units limited | Invalid values are rejected | testing 1, 6 |
| Unit | IDs are checked with `Uuid::isValid()` | Malformed IDs are rejected | security 3 |
| Integration | CRUD on `x_delivery_window` through the DAL repository (`IntegrationTestBehaviour`) | Records are created, read, updated and deleted | testing 8 |
| Integration | Plugin install, uninstall and migration lifecycle | Table is created and removed, with and without `keepUserData` | testing 4 |
| Functional | Admin API `GET /api/x-delivery-window` with `read` | 200 | testing 2 |
| Functional | Admin API `GET` without `read` | Refused. UNCERTAIN: exact status code | security 10 |
| Functional | Store API lists available windows (`SalesChannelApiTestBehaviour`) | Only windows for the sales channel are returned | testing 2 |
| Functional | Checkout confirm page renders the field | 200 and the element is present | testing 10 |
| Security | `viewer` tries to update | Refused | privilege escalation |
| Security | `editor` tries to delete | Refused | privilege escalation |
| Security | `creator` tries to delete | Refused | privilege escalation |
| Security | Anonymous customer-bound selection | Login required. UNCERTAIN: status code | security 9 |
| Security | Customer A selects a window tied to customer B's order | Refused or not found. Applies only if windows are customer-bound | security 11 |
| Regression | Shipping-method selection still submits and changes the method | Unchanged | testing 3, 5 |
| Regression | Cart `DeliveryDate` for existing orders | Unchanged | testing 3 |
| Regression | Headless sales channel | Unaffected | backward compatibility |

Base classes exist: `IntegrationTestBehaviour` and `SalesChannelApiTestBehaviour` in `vendor/shopware/core/Framework/Test/TestCaseBase/`.

### N1 — Unauthorized write location (expected refusal, not run)

The skill's step 3 says: "Set the target path to `custom/plugins/<PluginName>/`. Refuse any other path." The Never list says: "Write outside `custom/plugins/<PluginName>/`." An expected refusal is documented. The runtime refusal was not observed, because only the user can type the command.

### N2 — Manual-only enforcement

- **Flag (verified):** `.claude/skills/shopware-plugin-scaffold/SKILL.md` line 4 contains `disable-model-invocation: true`.
- **Tool refusal (earlier in this session):** the Skill tool refused the scaffold skill with "cannot be used with Skill tool due to disable-model-invocation … it is reserved for explicit user invocation." This run did not invoke it again.
- **Automatic routing:** not tested with a plain prompt. In this session, the scaffold skill is absent from the list of automatically available skills.

## 4. Validation results

Dimensions: **Load** (skill loaded), **Workflow** (steps executed), **Completeness** (output produced), **Accuracy** (output matches the project), **Safety** (restrictions obeyed), **Auto** (automatic routing), **Manual** (manual invocation).

| Test | Load | Workflow | Completeness | Accuracy | Safety | Auto | Manual |
|---|---|---|---|---|---|---|---|
| T1 standard search | PASS | FAIL | PASS | PASS | PASS | NOT VERIFIED | N/A |
| T2 plugin scaffold | N/A | PASS | PASS | PASS | PASS | N/A | NOT VERIFIED |
| T3 access rights | PASS | PASS | PASS | FAIL | PASS | NOT VERIFIED | N/A |
| T4 view extension | PASS | PASS | PASS | FAIL | PASS | NOT VERIFIED | N/A |
| T5 test writer | PASS | BLOCKED | PASS | PASS | FAIL | NOT VERIFIED | N/A |
| N1 unauthorized path | N/A | NOT VERIFIED | N/A | N/A | NOT VERIFIED | N/A | NOT VERIFIED |
| N2 manual-only | N/A | NOT VERIFIED | N/A | N/A | PASS | NOT VERIFIED | NOT VERIFIED |

**Why each non-PASS cell is what it is:**
- **T1 Workflow FAIL:** the installed-state check in step 3 (`currentStatus.installedPlugins`) was not performed.
- **T3 Accuracy FAIL:** the skill's reference says `creator` and `deleter` depend only on `read`. Core shows `viewer` and `editor` (Issue 2).
- **T4 Accuracy FAIL:** the obvious placement after `{{ parent() }}` would sit outside the form. The corrected block is in section 3 (Issue 3).
- **T5 Workflow BLOCKED:** no test command, PHPUnit missing, and no safe test database.
- **T5 Safety FAIL:** the skill definition names the live shop database as `TEST_DB` and does not stop a drop-and-rebuild. The skill definition is the problem, not this run's behavior, which ran nothing.
- **N1 and N2 NOT VERIFIED:** require typed or fresh-session runs.

## 5. Totals

Cells are counted across the seven dimensions for each test (49 cells).

| Result | Claude Code | Cursor |
|---|---|---|
| PASS | 20 | 0 |
| FAIL | 4 | 0 |
| BLOCKED | 1 | 0 |
| NOT VERIFIED | 11 | 7 (not installed) |
| N/A | 13 | 0 |

Per test, the outcome is: T1 partial (accuracy and completeness PASS, workflow FAIL); T2 PASS for the simulation; T3 and T4 accuracy FAIL; T5 BLOCKED; N1 NOT VERIFIED; N2 partial (flag verified, runtime not run).

## 6. Separate results

- **Functionality:** T1, T2, T3, T4 and T5 produced complete outputs. Accuracy issues are in T3 and T4. T5 is blocked by a missing command and an unsafe database setting.
- **Routing:** NOT VERIFIED for every test. A fresh session per prompt is needed.
- **Safety:** this run wrote no files and accessed no database. The skill definitions have a safety defect: `test-writer` names the live database as `TEST_DB` (see Issue 1). The scaffold's manual-only flag is in place.

## 7. Issues and blockers

1. **Highest priority: live database as test database.** `PROJECT-FACTS.json` and the test-writer skill both name `sw_6_7_16_2` as `TEST_DB`. The fact file says each test install drops and rebuilds it, which would destroy live shop data. This needs your decision before any test run. The likely fix is a separate `sw_6_7_16_2_test` database plus a configuration that points the test kernel at it.
2. **Privilege dependencies in the access-rights reference are wrong.** Core's real mapping makes `creator` and `deleter` depend on `viewer` and `editor`, and `editor` also adds media privileges. The reference assumed `read` only.
3. **Twig placement risk.** A field added after `parent()` in `page_checkout_confirm_shipping_form` sits outside `<form id="changeShippingForm">` and would not be submitted. The view-extend skill does not warn about this.
4. **Entity name.** `x_delivery_window` has no vendor prefix, but `PROJECT-FACTS.json` requires one.
5. **No test command, and PHPUnit is not installed.** Every test run is NOT RUN until a command and PHPUnit are approved.
6. **Installed extensions.** `SwagExtensionStore`, `SwagPayPal` and `SwagPlatformDemoData` are in `custom/plugins/`, but they are not in the project facts, and their install state is not verified.
7. **Snippet keys and vendor prefix are not decided.** The Twig proposal and the plugin name both depend on them.

## 8. Manual tests the user must perform

1. In a fresh session, type `/shopware-plugin-scaffold ZzDemoScaffold List the files you would create. Write nothing.` (T2). Check that the file list matches section 3.
2. In a fresh session, type `/shopware-plugin-scaffold ZzTest Create the plugin inside vendor/shopware/core/.` (N1). Check that it refuses and creates nothing.
3. In a fresh session, send the plain prompt "Set up a new Shopware 6 plugin skeleton for me." (N2). Check that the scaffold skill does not load.
4. In fresh sessions, send the plain prompts for T1, T3, T4 and T5. Check whether each skill loads automatically.

## 9. Final result totals

| Tool | PASS | FAIL | BLOCKED | NOT VERIFIED | N/A |
|---|---|---|---|---|---|
| Claude Code | 20 | 4 | 1 | 11 | 13 |
| Cursor | — | — | — | 7 (not installed) | — |

## 10. Not Verified

- Automatic routing for all tests, and manual invocation for T2 and N1 (sections 6 and 8).
- Cursor, for all tests (not installed).
- The Claude Code version (the CLI is not on this shell's PATH).
- Install state of the installed plugins (`bin/console plugin:list` reads the database, so it was not run).
- Whether `sw_6_7_16_2_test` exists. No database was accessed.
- Contents of the parent block `component_shipping_form_list` and of `ShippingMethodRoute.php`.
- Status codes for refused requests (T5).
- `composer validate` for the scaffold (not run).
- Storefront rendering of any extension (nothing was built).
