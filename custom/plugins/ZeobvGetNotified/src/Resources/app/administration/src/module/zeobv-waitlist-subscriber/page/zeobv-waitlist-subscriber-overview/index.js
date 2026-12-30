import template from './zeobv-waitlist-subscriber-overview.html.twig';

const { Component } = Shopware;

Component.register('zeobv-waitlist-subscriber-overview', {
    template,

    computed: {
        isDetailPage() {
            return this.$route.name === 'zeobv.waitlist.subscriber.index.detail';
        },
        
        isListPage() {
            return this.$route.name === 'zeobv.waitlist.subscriber.index.list';
        }
    },

    methods: {
        onExportAllCSV() {
            this.$root.$emit('export-all-csv');
        },

        onExportCSV() {
            this.$root.$emit('export-csv');
        }
    },

    metaInfo() {
        return {
            title: this.$tc('zeobv-waitlist.general.mainMenuItemLabel')
        };
    },
});
