import template from './zeobv-prelaunch-waitlist-form.html.twig';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-prelaunch-waitlist-form', {
    template,

    inject: ['repositoryFactory'],

    props: {
        product: {
            type: Object,
            required: true
        },
        parentProduct: {
            type: Object,
            required: false,
            default: null
        },
        loading: {
            type: Boolean,
            required: false,
            default: false
        },
        allowEdit: {
            type: Boolean,
            required: false,
            default: true
        }
    },

    data() {
        return {
            subscriberCount: 0
        };
    },

    created() {
        this.initializeCustomFields();
        this.loadSubscriberCount();
    },

    watch: {
        product: {
            handler() {
                this.initializeCustomFields();
                this.loadSubscriberCount();
            },
            immediate: true
        }
    },

    computed: {
        subscriberRepository() {
            return this.repositoryFactory.create('zeo_waitlist_subscriber');
        },

        datepickerConfig() {
            return {
                minDate: 'today'
            };
        },

        productPreLaunchEnabled: {
            get() {
                return this.product.customFields ? this.product.customFields.zeobvPreLaunchEnabled : false;
            },
            set(value) {
                this.product.customFields.zeobvPreLaunchEnabled = value;
                this.$emit('product-updated');
            }
        },

        productPreLaunchExpectedDate: {
            get() {
                return this.product.customFields ? this.product.customFields.zeobvPreLaunchExpectedDate : null;
            },
            set(value) {
                this.product.customFields.zeobvPreLaunchExpectedDate = value;
                this.$emit('product-updated');
            }
        }
    },

    methods: {
        initializeCustomFields() {
            if (this.product && !this.product.customFields) {
                this.$set(this.product, 'customFields', {});
            }
        },

        loadSubscriberCount() {
            if (!this.product || !this.product.id) {
                this.subscriberCount = 0;
                return;
            }

            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('productId', this.product.id));
            criteria.addFilter(Criteria.equals('status', 'pending'));

            this.subscriberRepository.search(criteria, Shopware.Context.api).then((result) => {
                this.subscriberCount = result.total;
            });
        }
    }
});
