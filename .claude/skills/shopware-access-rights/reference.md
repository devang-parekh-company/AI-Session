# Reference: access rights

Open this file at step 3 (naming), step 4 (role mapping) and step 7 (test checklist) of `SKILL.md`.

Status of this file: the names and templates below are proposals for this project. Each one must be confirmed in `vendor/shopware/` before it is used. Anything not confirmed is marked UNCERTAIN.

## 1. ACL privilege naming

| Rule | Example |
|---|---|
| Entity name in snake_case, as defined by the entity definition | `product`, `order`, `vendor_custom_badge` |
| Privilege string: `<entity>:<action>` | `vendor_custom_badge:read` |
| Actions: `read`, `create`, `update`, `delete` only | `vendor_custom_badge:create` |
| Other permissions: `<area>:<action>`, with the area named by the owning module | UNCERTAIN: check the module's existing privileges in `vendor/shopware/administration/` |

Do not invent new action names. Do not grant `*` or a wildcard without a written reason.

## 2. Privilege dependencies

A privilege that changes data needs `read` on the same entity, so the admin can load the record.

| Role | Privileges | Depends on |
|---|---|---|
| viewer | `<entity>:read` | none |
| creator | `<entity>:read`, `<entity>:create` | `read` |
| editor | `<entity>:read`, `<entity>:update` | `read` |
| deleter | `<entity>:read`, `<entity>:delete` | `read` |

UNCERTAIN: confirm the exact dependency list in `vendor/shopware/administration/` and `vendor/shopware/core/Framework/Api/Acl/` before the plan uses it.

## 3. Administration role mapping template

For each entity, fill in one block in the plan:

```
Entity: <entity_name>
  viewer:  [<entity_name>:read]
  editor:  [<entity_name>:read, <entity_name>:update]
  creator: [<entity_name>:read, <entity_name>:create]
  deleter: [<entity_name>:read, <entity_name>:delete]
Dependencies confirmed in: <vendor path>  (or UNCERTAIN)
```

Do not assign any role to a user. The plan only states which privileges each role contains.

## 4. API authorization examples

Admin API route (rule 10). The route is protected by an `_acl` privilege:

```php
#[Route(
    path: '/api/vendor-custom-badge',
    name: 'api.vendor-custom-badge.list',
    defaults: [
        PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID],
        PlatformRequest::ATTRIBUTE_ACL => ['vendor_custom_badge:read'],
    ],
    methods: ['GET']
)]
```

Verified in `vendor/shopware/core/`: `PlatformRequest::ATTRIBUTE_ACL` is `_acl` (`PlatformRequest.php:85`). Admin API routes use `PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [ApiRouteScope::ID]` (`Framework/Routing/ApiRouteScope.php`, value `api`), for example `Framework/Api/Controller/CacheController.php:24`.

Store API route for a logged-in customer (rules 9 and 11). The route requires login. The customer comes from the context, not from the request, and results are filtered by the customer's ID:

```php
$customer = $context->getCustomer();
if ($customer === null) {
    throw new CustomerNotLoggedInException(); // Shopware\Core\Checkout\Cart\Exception\CustomerNotLoggedInException (class verified)
}

$criteria->addFilter(new EqualsFilter('customerId', $customer->getId()));
```

Verified in `vendor/shopware/core/`: `PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED` (`PlatformRequest.php:93`) is set as a route default in Store API routes, for example `Checkout/Customer/SalesChannel/LoadWishlistRoute.php:62`. The Store API context is `SalesChannelContext`, and its `getCustomer()` exists (`System/SalesChannel/SalesChannelContext.php:132`).

Never take the customer ID from the request body, the query string or a route parameter (rule 3 of `security.json`).

## 5. Security test checklist (for shopware-tester)

Write one test per line that applies to the change.

| Area | Test | Expected result |
|---|---|---|
| Authorized access | A role with `<entity>:read` lists records | Records are returned |
| Unauthorized access | A user without `<entity>:read` calls the list route | Access is refused. UNCERTAIN: the exact status code |
| Privilege escalation | A `viewer` calls an update route | Access is refused |
| Privilege escalation | A `creator` calls a delete route | Access is refused |
| Data isolation | Customer A requests Customer B's record ID | Not found or refused; B's data is not returned |
| Login required | An anonymous request calls a customer-bound Store API route | Login is required. UNCERTAIN: the exact status code |
| Sales channel | A record from shop 1 is requested through the Headless channel | Not returned, if the record is channel-bound |
| Input | A customer ID is sent in the body of a customer-bound request | The ID is ignored; the context's customer is used |

Each test must name the rule it covers, for example `security.json rule 11`.

## 6. Quick reference of rule numbers

| Concern | Rule |
|---|---|
| Client input is never trusted | `security.json` rule 3 |
| Authentication for customer routes | `security.json` rule 9 |
| `_acl` on Admin API routes | `security.json` rule 10 |
| Ownership checks | `security.json` rule 11 |
| CLI context is never used to bypass ACL | `security.json` rule 12 |
| No hard-coded credentials | `security.json` rule 13 |
| No secrets printed or logged | `security.json` rule 14 |
| Verify every class and symbol | `ai-development-workflow.json` rule 3 |
