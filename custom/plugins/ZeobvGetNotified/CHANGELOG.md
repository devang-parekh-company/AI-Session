# 2.4.10

-   Added Shopware 6.7 compatibility.

# 2.4.9

-   Fixed an error in the Flow Builder "send notification" action ("Call to a member function getProductId() on null") that occurred when no subscriber was left for the product, for example when a second flow ran for the same back in stock event.
-   The "product back in stock" Flow Builder event is now only triggered for products that still have at least one subscriber waiting to be notified.

# 2.4.8

-   Fixed the notification batch size limit resetting on every page of 100 processed subscribers instead of applying once per scheduled task run, which could exhaust memory on shops with a large waiting-subscriber backlog.

# 2.4.7

-   Fixed the privacy policy/terms link in the "notify me when back in stock" form not opening as a modal, and throwing a JS error instead. The link mixed Bootstrap's native modal trigger with Shopware's own AJAX modal convention on the same element, so neither worked; it now uses Shopware's standard AJAX modal button pattern.

# 2.4.6

-   Fixed the Stock Subscribers CSV export silently truncating to 500 rows on shops with more subscribers than that. Shopware's Admin API caps any search request that doesn't specify an explicit limit at 500 results; the export now fetches all pages of 500 until the full subscriber list has been collected, instead of relying on a single unbounded request.

# 2.4.5

-   Fixed the previous fix not applying on shops whose system default language is German or Dutch: the leftover English content sitting in that language slot is now corrected in place instead of being skipped as "already translated".
-   Fixed the same missing German/Dutch translation issue for the "Stock Subscription Double Opt-In" and "New stock subscription" notification emails - both shipped German/Dutch content that was never inserted during installation, same as the back-in-stock notification email.
-   Clarified the "Allowed Email Domains" tooltip to explicitly state that leaving the field empty allows all email domains, with no restriction applied.

# 2.4.4

-   Fixed the back-in-stock notification email having no German or Dutch translation. The content already shipped with the plugin but was never inserted for those languages during installation.

# 2.4.3

-   Fixed an issue where captcha validation was skipped on storefront subscription route.

# 2.4.2

-   Fixed an administration product detail issue where the language info banner could cycle through multiple system languages while the plugin synchronized product custom fields.

# 2.4.1

-   Fixed a minor bug.

# 2.4.0

-   Introduced advanced pre-waitlist feature with in-app purchase support.

# 2.3.33

-   Fixed plugin installation on MySQL 8.4 by updating the initial `zeo_stock_subscriber_product` table migration to use `product_version_id` and a composite foreign key to `product` (`id`, `version_id`).

# 2.3.32

-   Fixed compatibility issue where InAppPurchase API was not available, causing TypeError when accessing premium waitlist features. Added proper fallback handling to gracefully disable premium features on older Shopware versions while maintaining core functionality.

# 2.3.31

-   Fixed an issue where the Double Opt-In confirmation message was displayed even when the feature was disabled for the sales channel.

# 2.3.30

-   Fixed compatibility issue with MoorlCaptcha and Google reCAPTCHA v3 where form submissions were causing page redirects or duplicate API calls instead of AJAX submissions.

# 2.3.29

-   Added compatibility with Moorl timeout CAPTCHA so the "Notify me" button stays disabled until the configured timeout has elapsed.
-   Added timeout metadata output in captcha template to ensure frontend can read and apply the configured "Timeout (seconds) until captcha gets valid" value.

# 2.3.28

-   Added CSV export functionality for stock subscriber data with customer name, email, product details, quantity, and subscription date

# 2.3.27

-   Fixed migration issue where dropping foreign key constraints left orphaned indexes, causing "duplicate key" errors during plugin updates. Migration now properly removes both foreign keys and their associated indexes.

# 2.3.26

-   Fixed foreign key constraint issue in `zeo_stock_subscriber_product` table by adding missing `product_version_id` column and updating constraint to reference composite primary key (`product_id`, `product_version_id`) in product table, resolving database import errors.

# 2.3.25

-   Fixed double opt-in confirmation URL issue for Shopware installations in subdirectories where the subdirectory path was duplicated in the generated URL.

# 2.3.24

-   Added compatibility with SHOPGUARD Captcha plugin for back in stock notifications.

# 2.3.23

-   Fixed TypeError when window.allowedEmailDomains is undefined by adding proper null checks in email domain validation.

# 2.3.22

-   Resolved an issue with Shopware Commercial (B2B Suite) — employee email handling now allows specifying additional permitted email domains.

# 2.3.21

-   Resolved the compatibility issue with the SHOPGUARD Captcha Plugin.

# 2.3.20

-   Resolved the issue where logged-in users were encountering errors when trying to subscribe to out-of-stock products.
-   Fixed bug causing an error when subscribing to out-of-stock products on the listing page.

# 2.3.19

-   Added plugin configuration field "Allowed Email Domains" to specify additional permitted email domains.

# 2.3.18

-   Fixed an issue where the Shopware Account login failed during the First Run Wizard due to a method signature mismatch in the decorated controller. The method now correctly matches the core signature and restores expected authentication behavior.

# 2.3.17

-   Resolved the issue with reCAPTCHA and the Method Not Allowed error.

# 2.3.16

-   Added feature to remove subscribers who have not confirmed Double Opt-in.

# 2.3.15

-   Updated the sorting logic for stock notification processing to ensure oldest entries are processed first:
	Added primary sorting by createdAt ASC.

# 2.3.14

-   Fixed: Error caused by accessing $languageIdChain before initialization.

# 2.3.13

-   Enhanced accessibility: Added aria-label for quantity selection in the form.

# 2.3.12

-   Added migration script to migrate data from notification app tables to the plugin tables.

# 2.3.11

-   Resolved PHP error when called without logged-in shop user.

# 2.3.10

-   Inheriting inventory notification settings across all languages.

# 2.3.9

-   Fixed critical error caused by previous compatibility patch where it wasn't taken into account that the customer might be null.

# 2.3.8

-   Added support for B2B employee email address

# 2.3.7

-   Resolved the issue of sales channel wise notification using flow builder.
-   Resolved the issue where custom fields were not inherited with language.

# 2.3.6

-   Added product data to the Double Opt-In email.

# 2.3.5

-   Resolved an illusive issue that would sometimes occur when a product would no longer be active for a specific sales channel.

# 2.3.4

-   Resolved the issue where notify me does not work if the main domain is not assigned.

# 2.3.3

-   Resolved the issue of product detail page custom field data being overwritten

# 2.3.2

-   Resolved the issue of while sending the mail string, null.

# 2.3.1

-   Resolved the issue of multiple mail received with bundle product

# 2.3.0

-   Added option to set the (available) stock threshold before a mail is sent on extension config level. Default 0, this value will be used as a default value for all products. If the product level configuration contains a higher value it will be used instead of this value.

# 2.2.0

-   Resolved issue where emails were sent in the default language.
-   Added product variant group name data in the product mail.
-   Added SEO URL in the subscribe product URL.
-   Added functionality to clear the input field after subscribing to the product.
-   Added functionality for registered users who have subscribed to a product. After reloading a page, a notification will be shown for products that have already been subscribed.
-   Resolved the issue with the "config.lastRunTimestamp" log in the SWAdmin log.
-   Now retriggering double opt-in when customer subscribes to a product again without confirming the double opt-in they received before.
-   Added variants data to back in stock mail template
-   Fixed configured flows still getting triggered even when flow builder route is disabled via the extension config.

# 2.1.0

-   Added flow builder support for the double opt-in confirmation mail

# 2.0.7

-   Fixed recursion in back in stock handling when using flow builder

# 2.0.6

-   Added block in the email template.

# 2.0.5

-   Resolved the issue with the scheduled task.

# 2.0.4

-   Resolved issue of getLanguageIdChain is return value must be of type array.

# 2.0.3

-   Resolved an issue where inventory notification settings were not being saved.

# 2.0.2

-   Resolved issue Inventory notification settings not displaying.
-   Resolved issue of notification field showing in digital products.

# 2.0.1

-   Resolved issue where scheduled task notification constantly appeared.

# 2.0.0

-   Added Shopware 6.6 compatibility

# 1.7.14

-   Added media cover null condition in the mail template.

# 1.7.13

-   Added Multiple email support in "Email for notifications" filed.

# 1.7.12

-   Resolved modal popup of the terms of service and privacy policy

# 1.7.11

-   Make it compatible for Shopware 6.5.7.3

# 1.7.10

-   Added input-group selector around email input field to fix styling issues with some themes

# 1.7.9

-   Added hidden label above e-mail fields to avoid accessibility issues

# 1.7.8

-   Added improved sorting for the "Customers Waiting" column in the stock subscriber insights overview by storing the number of subscribers inside of a customField in the database
-   Inserted custom fields via migration to avoid issues with type handling via the API

# 1.7.7

-   Added FroshPlatformTemplateMail compatibility
-   Added multi lingual support for the mail templates
-   Added product image to mail template
-   Improved default mail template

# 1.7.6

-   Added rule ids to context of notification task handler

# 1.7.5

-   Resolved mail send in respective languages

# 1.7.4

-   Resolved mail send in respective languages

# 1.7.3

-   Resolved snippets are missing on email validation.
-   Resolved icon display of the Notified.
-   Resolved missing semicolons.
-   Resolved logged users aren't able to subscribe to a stock.
-   Patch of the ${var} in strings is deprecated.

# 1.7.2

-   Added notification time for the confirmation Message.

# 1.7.1

-   Resolved variant product name display in email.
-   Resolved Stock subscriber and product sorting by default descending order in admin.

# 1.7.0

-   6.5 compatibility update

# 1.6.12

-   Fixed translation
-   Fixed sorting of new time columns in the stock subscriber insights overview

# 1.6.11

-   Added batching to the scheduled tasks to avoid running out of RAM for huge subscriber lists
-   Added two extra columns to the subscriber insights table to give more times based insights into your subscriber base

# 1.6.10

-   Changed path to url to avoid strange resolving issues from occurring.

# 1.6.9

-   Added title snippet for notification form on product detail page

# 1.6.8

-   Updated default mail templates to be more bullet proof with Windows mail clients like Outlook and Windows Mail

# 1.6.7

-   Added product SEO url support using the {{ product.url }} variable
-   Added partial support for google recaptcha V2, V2 invisible recaptcha still not supported, use V3 instead.

# 1.6.6

-   Added a plugin vitals check which automatically povides the admin with a notification when something is not going as planned.
-   Added auto-recovery function, resetting the scheduled task status when it got stuck

# 1.6.5

-   Added support for package unit plural

# 1.6.4

-   Added salutation association to the back in stock mail template.

# 1.6.3

-   Reduced performance impact of flow builder hooks by moving expensive computational tasks to the message queue

# 1.6.2

-   Adjusted optiply suggestion message to be less invasive
-   Added option to hide the optiply suggestion message

# 1.6.1

-   Added option to show a notification bell in the swatch of unavailable variants

# 1.6.0

-   Added option to set stock threshold before a mail is send
-   Optimised product detail admin interface to support more stock configuration options
-   Added notification for products that are frequently out of stock and in high demand
-   Added alert on product detail page to give store owners insights into the current number of subscribers for that product

# 1.5.43

-   Added support for Google Recaptcha V3

# 1.5.42

-   Fixed tracing "." for dutch snippet file

# 1.5.41

-   Fixed issue with the subscription updated feedback

# 1.5.40

-   Added feedback in case the subscriber is already subscribed to a product.

# 1.5.39

-   Added captcha support for subscribe controller

# 1.5.38

-   Fixed issue in use of minimal purchase

# 1.5.37

-   Resolved error where notification form not showing up when the stock is lower than the minimal purchase quantity

# 1.5.36

-   Changed double opt-in confirmation route to non-cached page to avoid caching of flash message.

# 1.5.35

-   Fixed bug in Business event collector leading to the notification action not being available on 6.4.9.0

# 1.5.34

-   Fixed a bug in FlowBuilder configuration occurring due to a backwards compatibility patch

# 1.5.33

-   Fixed bug in disabling of stock notification form on product level

# 1.5.32

-   Added Flow Builder support for back in stock notifications. Requires Shopware 6.4.6.0 or higher.

# 1.5.31

-   Rebuild administration JS files under v6.4.5.0 to fix issue https://github.com/shopware/platform/issues/2420

# 1.5.30

-   Fixed bug where product subscriptions would only be removed once a notification was sent for all products a customer subscribed for

# 1.5.29

-   Added configurable double opt-in mechanic to allow marketing emails to be sent.

# 1.5.28

-   Added v6.4.10.0 compatibility

# 1.5.27

-   Fixed conflict with gallery buy box cms element

# 1.5.26

-   RE-CONFIGURATION REQUIRED. Replaced "Don't show the stock subscription form for products that are on clearance sale" configuration option with "Presentation for products with status backorders denied" configuration option.
-   Improved feedback of scheduler status message.
-   Improved configuration experience with introduction
-   Added recommendations to extension config page.

# 1.5.25

-   Improved sorting of overview in administration

# 1.5.24

-   Fixed compatibility issue with the MaxiaListingVariants6 plugin

# 1.5.23

-   Fixed sorting issue

# 1.5.22

-   Resolved conflict with SwagCustomizedProducts in combination with SwagCmsExtensions

# 1.5.21

-   Added search function to product subscription insights overview
-   Added batch size configuration for notification emails to avoid issues with certain SMTP servers

# 1.5.20

-   Fixed sorting error in administration overview

# 1.5.19

-   Added fallback for available_stock null value

# 1.5.18

-   Added wishlist support

# 1.5.17

-   Fixed bug where listing notification form visibility configuration affected visibility on product detail page with custom layout

# 1.5.16

-   Fixed bug in administration regarding disabling stock notifications for specific products

# 1.5.15

-   Fixed notification form caching issue
-   Converted quantity option label to snippet

# 1.5.14

-   Patch to avoid error in migrations for v6.4.0.0 installations.
-   Fixed issue in admin worker in combination with scheduled task

# 1.5.13

-   Fix issue in loading of products in Insights tab in the administration.
-   Improved UX of administration views.

# 1.5.12

-   Fixed the presentation of submit button for the logged in scenario

# 1.5.11

-   Improved administration overview by adding an extra insights view, listing the products that people are awaiting new stock for.
-   Added "Subscription count" column to subscriber overview.
-   Changed labels for created and updated at columns in subscriber overview.
-   Added option to show privacy statement in subscription form.

# 1.5.10

-   Added compatibility with Product Shopping Experiences layouts

# 1.5.9

-   Upgraded debug command to make it easier to gain insights in errors in the stock notification process
-   Fixed issue where inactive products would cause an error during the stock notification process
-   Mapping product translations to properties to make email variables more intuitive
-   Added a timer automatically hiding the feedback message after subscription

# 1.5.8

-   Updated documentation
-   Improved plugin configuration structure
-   Added scheduler check to plugin config to allow users to verify if the scheduler is running
-   Added mail template type template data to allow previewing the e-mail template
-   Moved template creation to migrations

# 1.5.7

-   Fixed missing EntityFactory dependency in StockSubscriberRepository and StockSubscriberProductRepository

# 1.5.6

-   Added B2B options to allow only logged in customers to see the stock subscription form.

# 1.5.5

-   Made echo outputs in task handler conditional to only output in test environments

# 1.5.4

-   Added logger with catch to avoid subscription error if a mail notification error occurs.
-   Some refactoring.
-   Changed default email subject of "back in stock notification"-email from product.name to product.translated.name to avoid empty value.
-   Fixed spelling error in German translation

# 1.5.3

-   Added mail template translation inheritance
-   Made replacement of add to cart and detail buttons optional with the 'Replace "add to cart" form with the stock-subscription form' configuration
-   Fixed bug causing mail template header and footers to not be added to the mail.

# 1.5.2

-   Added option to send notifications to a configurable email address on new product stock subscriptions

# 1.5.1

-   Changed id of get-notified-widget-form to "#productDetailPageBuyProductForm" to avoid incompatibility with Shopware JS plugins.
-   Improved some code structure

# 1.5.0

-   Made plugin compatible to 6.4.0

# 1.4.6

-   Addressed issue where notification form would not appear for products with advanced prices in the listing page

# 1.4.5

-   Added option to disable quantity input, when disabled quantity will default to "1"

# 1.4.4

-   Added support for use of product cover image in mail template

# 1.4.3

-   Added fallback for missing sw-domain-id

# 1.4.2

-   Replaced concrete MailService implementation with MailServiceInterface

# 1.4.1

-   Added option to disable/enable the form in combination with products which are on clearance sale.

# 1.4.0

-   Added compatibility with SwagCmsExtensions

# 1.3.7

-   Added compatibility with disabled CSRF-protection

# 1.3.6

-   Updated notify command exit code.

# 1.3.5

-   Solved issue with quantity-selection field when a max purchase is configured

# 1.3.4

-   Patched issue where product basic information wouldn't appear if no custom fields would be configured.

# 1.3.3

-   Added try catch to notification handler to avoid dead-lock in scheduler queue

# 1.3.2

-   Improved entity definition

# 1.3.1

-   Fixed rich snippet error

# 1.3.0

-   Added option to disable the stock subscriber from on product level

# 1.2.4

-   Patch to apply product data inheritance and translations to mail templates

# 1.2.3

-   Minor patch to mail service

# 1.2.2

-   Added support for inherited product data

# 1.2.1

-   PHP 7.3 compatibility patch
-   Google analytics compatibility patch

# 1.2.0

-   Added configuration option to automatically remove stock subscriber information once all notifications have been send
-   Added "Show details" context action
-   Added stock subscriber details modal to view which products a stock subscriber is subscribed to

# 1.1.6

-   Patch for deprecation of getSearchResults function.

# 1.1.5

-   v6.3.0.0 compatibility update

# 1.1.4

-   Small patch to template file

# 1.1.3

-   Added compatibility with CSRF-mode AJAX

# 1.1.2

-   Removed debug dependencies

# 1.1.1

-   Patch for invalid production dependency.
-   Small style fix to notify button to match 'Add to cart'-button style.

# 1.1.0

-   Added Stock subscription form to listing and search page results.
-   Added minimalStockThreshhold to shouldNotifySubscriber condition in the StockSubscriptionService to only notify stock subscribers when the minimal stock threshold is reached.
-   Added some margin under subscription form for better presentation on product detail page.

# 1.0.1

-   Compatibility fixes for Shopware 6.1.0-rc3

# 1.0.0

-   First version of the Zeo Get Notified for Shopware 6
