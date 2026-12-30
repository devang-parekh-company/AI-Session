import './page/zeobv-waitlist-subscriber-overview';
import './view/zeobv-waitlist-subscriber-list';
import './view/zeobv-waitlist-subscriber-detail';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import nlNL from './snippet/nl-NL.json';

Shopware.Module.register('zeobv-waitlist-subscriber', {
    type: 'plugin',
    name: 'waitlist subscriber',
    title: 'zeobv-waitlist.general.mainMenuItemLabel',
    description: 'zeobv-waitlist.general.mainMenuItemDescription',
    color: '#ffd700',
    icon: 'regular-users',
    entity: 'zeo_waitlist_subscriber',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
        'nl-NL': nlNL
    },

    routes: {
        index: {
            component: 'zeobv-waitlist-subscriber-overview',
            path: 'index',
            redirect: {
                name: 'zeobv.waitlist.subscriber.index.list'
            },
            children: {
                list: {
                    path: 'list',
                    component: 'zeobv-waitlist-subscriber-list',
                    meta: {
                        privilege: 'product.viewer'
                    }
                },
                detail: {
                    path: 'detail/:id',
                    component: 'zeobv-waitlist-subscriber-detail',
                    meta: {
                        privilege: 'product.viewer'
                    }
                }
            }
        }
    },

    navigation: [
        {
            path: 'zeobv.waitlist.subscriber.index',
            label: 'zeobv-waitlist.general.mainMenuItemLabel',
            color: '#189EFF',
            icon: 'regular-users',
            parent: 'sw-marketing',
            privilege: 'product.viewer',
            display: () => {
                if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive) {
                    return Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist');
                }
                return false; // Fallback for older Shopware versions
            }
        }
    ]
});
