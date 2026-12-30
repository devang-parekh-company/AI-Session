import template from './zeobv-notifier-schedule-status.html.twig';

const {Component, Mixin} = Shopware;

Component.register('zeobv-notifier-schedule-status', {
    template,

    inject: ['systemConfigApiService'],

    mixins: [
        Mixin.getByName('notification')
    ],

    props: {
        value: {
            required: false,
            default: null,
        },
    },

    data() {
        return {
            lastRunTimestamp: null,
            show: false,
            isLoading: false
        }
    },

    created() {
        this.checkStatus();
    },

    computed: {
        statusOK: function () {
            if (isNaN(this.lastRunTimestamp)) {
                return false;
            }

            const currentTimestamp = (new Date()).getTime();

            // Status is okay if the timestamp is a number and is less than 5 minutes ago.
            return (currentTimestamp - this.lastRunTimestamp) / 60000 < 5;
        },
        lastRunTimestampHuman: function () {
            return new Date(this.lastRunTimestamp).toLocaleString();
        }
    },

    methods: {
        checkStatus() {
            this.isLoading = true;

            this.systemConfigApiService.getValues('ZeobvGetNotified.config').then((values) => {
                this.isLoading = false;
                this.lastRunTimestamp = values.hasOwnProperty('ZeobvGetNotified.config.lastRunTimestamp') ? values['ZeobvGetNotified.config.lastRunTimestamp'] : null;
                this.show = !values.hasOwnProperty('ZeobvGetNotified.config.useFlowBuilder') || !values['ZeobvGetNotified.config.useFlowBuilder'];
            });
        },
    }
});
