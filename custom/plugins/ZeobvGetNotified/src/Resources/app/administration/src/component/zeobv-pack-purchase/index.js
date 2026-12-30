import template from './zeobv-pack-purchase.html.twig';
import './zeobv-pack-purchase.scss';

const { Component } = Shopware;

Component.register('zeobv-pack-purchase', {
    template,

    computed: {
        inAppPurchaseCheckout() {
            return Shopware.Store.get('inAppPurchaseCheckout');
        },

        isPurchased() {
            if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive) {
                return Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist');
            }
            return false; // Fallback for older Shopware versions
        }
    },

    data() {
        return {
            pack: {
                id: 'DiztechGetNotifiedPrewaitlist',
                name: 'Pre-Waitlist Pack',
                description: 'Unlock advanced pre-launch waitlist features',
                purchasing: false
            }
        };
    },

    methods: {
        purchasePack() {
            this.pack.purchasing = true;
            this.inAppPurchaseCheckout.request(
                { identifier: this.pack.id },
                'ZeobvGetNotified'
            );
        }
    }
});
