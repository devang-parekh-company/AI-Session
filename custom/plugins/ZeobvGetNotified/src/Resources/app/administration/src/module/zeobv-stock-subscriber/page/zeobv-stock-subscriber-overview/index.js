import template from './zeobv-stock-subscriber-overview.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-stock-subscriber-overview', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('listing')
    ],

    data() {
        return {
            pageTitle: null,
            isLoading: true,
            refresh: false,
            total: 0
        };
    },

    metaInfo() {
    },

    methods: {
        onRefresh() {
            this.refresh = true;
        },

        onRefreshFinished() {
            this.refresh = false;
        },

        onTotalUpdated(total) {
            this.total = total;
        },

        onTitleSet(title) {
            this.pageTitle = title;
        }
    }
});
