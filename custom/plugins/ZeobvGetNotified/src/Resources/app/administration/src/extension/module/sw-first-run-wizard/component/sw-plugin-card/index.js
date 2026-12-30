import template from './sw-plugin-card.html.twig';

const { Component } = Shopware;

Component.override('sw-plugin-card', {
    template,

    computed: {
        pluginRequiresLicense() {
            return this.plugin.requireLicense;
        },

        detailLink() {
            return {
                name: 'sw.extension.store.detail',
                params: {
                    id: String(this.plugin.id),
                },
            };
        },
    },

    methods: {
        onViewDetails() {
            this.$router.push(this.detailLink);
        }
    }
});
