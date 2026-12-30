import deDESnippets from './snippet/de-DE.json'
import enGBSnippets from './snippet/en-GB.json'
import nlNLSnippets from './snippet/nl-NL.json'

import flowBuilderDeDESnippets from './flow-builder/snippet/de-DE.json'
import flowBuilderEnGBSnippets from './flow-builder/snippet/en-GB.json'
import flowBuilderNlNLSnippets from './flow-builder/snippet/nl-NL.json'

import swProductDeDESnippets from './extension/module/sw-product/snippet/de-DE.json'
import swProductEnGBSnippets from './extension/module/sw-product/snippet/en-GB.json'
import swProductNlNLSnippets from './extension/module/sw-product/snippet/nl-NL.json'

import stockSubscriberDeDESnippets from './module/zeobv-stock-subscriber/snippet/de-DE.json'
import stockSubscriberEnGBSnippets from './module/zeobv-stock-subscriber/snippet/en-GB.json'
import stockSubscriberNlNLSnippets from './module/zeobv-stock-subscriber/snippet/nl-NL.json'

import './service/plugin-vitals/zeobv-get-notified-plugin-vitals-analyser.service'

import './component/zeobv-notifier-schedule-status'
import './component/zeobv-notifier-pluginconfig-section-info'
import './component/zeobv-notifier-pluginconfig-recommendation-list'
import './component/zeobv-product-stock-notification-form'
import './component/zeobv-prelaunch-waitlist-form'

import './module/zeobv-stock-subscriber/component/zeobv-stock-subscriber-details-modal'
import './module/zeobv-stock-subscriber/component/zeobv-stock-subscriber-product-details-modal'
import './module/zeobv-stock-subscriber'

import './extension/module/sw-product/view/sw-product-detail-base'
import './extension/module/sw-first-run-wizard/component/sw-plugin-card'
import './extension/sw-login/page/index'
import './extension/sw-system-config'

import './flow-builder/modal/zeobv-get-notified-flow-create-mail-template-modal'
import './flow-builder/modal/zeobv-get-notified-flow-send-notification-modal'
import './flow-builder/modal/zeobv-get-notified-flow-send-double-opt-in-modal'
import './flow-builder/extension/sw-flow-sequence-action'

import './component/config-button-link'
import './component/zeobv-waitlist-settings'
import './component/zeobv-pack-purchase';

Shopware.Locale.extend('de-DE', deDESnippets);
Shopware.Locale.extend('en-GB', enGBSnippets);
Shopware.Locale.extend('nl-NL', nlNLSnippets);

Shopware.Locale.extend('de-DE', flowBuilderDeDESnippets);
Shopware.Locale.extend('en-GB', flowBuilderEnGBSnippets);
Shopware.Locale.extend('nl-NL', flowBuilderNlNLSnippets);

Shopware.Locale.extend('de-DE', swProductDeDESnippets);
Shopware.Locale.extend('en-GB', swProductEnGBSnippets);
Shopware.Locale.extend('nl-NL', swProductNlNLSnippets);

Shopware.Locale.extend('de-DE', stockSubscriberDeDESnippets);
Shopware.Locale.extend('en-GB', stockSubscriberEnGBSnippets);
Shopware.Locale.extend('nl-NL', stockSubscriberNlNLSnippets);

if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive && Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist')) {
    import('./module/zeobv-waitlist-subscriber').then(module => {
        import('./module/zeobv-waitlist-subscriber/snippet/de-DE.json').then(deSnippets => {
            Shopware.Locale.extend('de-DE', deSnippets.default);
        });
        import('./module/zeobv-waitlist-subscriber/snippet/en-GB.json').then(enSnippets => {
            Shopware.Locale.extend('en-GB', enSnippets.default);
        });
        import('./module/zeobv-waitlist-subscriber/snippet/nl-NL.json').then(nlSnippets => {
            Shopware.Locale.extend('nl-NL', nlSnippets.default);
        });
    });
}