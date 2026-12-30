import template from './zeobv-waitlist-settings.html.twig';
import './zeobv-waitlist-settings.scss';

const { Component } = Shopware;

Component.register('zeobv-waitlist-settings', {
    template,

    props: {
        currentSalesChannelId: {
            required: false,
            default: null
        },
        actualConfigData: {
            required: false,
            default: null
        }
    },

    computed: {
        isPurchased() {
            if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive) {
                return Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist');
            }
            return false; // Fallback for older Shopware versions
        },

        isDisabled() {
            return !this.isPurchased;
        }
    }
});
