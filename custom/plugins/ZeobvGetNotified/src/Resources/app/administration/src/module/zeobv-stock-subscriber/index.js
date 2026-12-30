import './page/zeobv-stock-subscriber-overview'
import './view/zeobv-stock-subscriber-list'
import './view/zeobv-stock-subscriber-insights'

import deDE from './snippet/de-DE.json'
import nlNL from './snippet/nl-NL.json'
import enGB from './snippet/en-GB.json'

Shopware.Module.register('zeobv-stock-subscriber', {
    type: 'plugin',
    name: 'stock subscriber',
    title: 'zeobv-get-notified.general.mainMenuItemLabel',
    description: 'zeobv-get-notified.general.mainMenuItemDescription',
    color: '#62ff80',
    icon: 'regular-inbox',
    entity: 'zeo_stock_subscriber',

    snippets: {
        'de-DE': deDE,
        'nl-NL': nlNL,
        'en-GB': enGB
    },

    routes: {
        index: {
            component: 'zeobv-stock-subscriber-overview',
            path: 'index',
            redirect: {
                name: 'zeobv.stock.subscriber.index.list'
            },
            children: {
                list: {
                    path: 'list',
                    component: 'zeobv-stock-subscriber-list',
                    meta: {
                        privilege: 'product.viewer'
                    }
                },
                insights: {
                    path: 'insights',
                    component: 'zeobv-stock-subscriber-insights',
                    meta: {
                        privilege: 'product.viewer'
                    }
                }
            }
        }
    },

    navigation: [
        {
            path: 'zeobv.stock.subscriber.index',
            label: 'zeobv-get-notified.general.mainMenuItemLabel',
            color: '#62ff80',
            icon: 'regular-inbox',
            parent: 'sw-marketing',
            privilege: 'promotion.viewer'
        }
    ]
})
