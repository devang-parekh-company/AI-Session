const { Component } = Shopware;

Component.override('sw-system-config', {
    computed: {
        isPurchased() {
            if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive) {
                return Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist');
            }
            return false; // Fallback for older Shopware versions
        }
    },

    methods: {
        getElementBind(element, mapInheritance) {
            const bind = this.$super('getElementBind', element, mapInheritance);
            
            if (element.name === 'ZeobvGetNotified.config.waitlistEnabled' && !this.isPurchased) {
                if (!bind.config) {
                    bind.config = {};
                }
                bind.config.disabled = true;
            }
            
            return bind;
        }
    }
});
