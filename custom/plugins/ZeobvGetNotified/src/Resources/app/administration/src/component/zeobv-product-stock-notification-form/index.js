import template from './zeobv-product-stock-notification-form.html.twig';
import './zeobv-product-stock-notification-form.scss';

const { Component, Mixin, Context } = Shopware;
const { mapState } = Component.getComponentHelper();
const { Criteria } = Shopware.Data;

Component.register('zeobv-product-stock-notification-form', {
    template,

    inject: [
        'repositoryFactory',
        'systemConfigApiService'
    ],

    mixins: [
        Mixin.getByName('placeholder'),
    ],

    props: {
        product: {
            type: Object,
            required: true
        },

        parentProduct: {
            type: Object,
            required: true
        },

        loading: {
            type: Boolean,
            default: false
        },

        allowEdit: {
            type: Boolean,
            default: false
        }
    },

    data() {
        return {
            zeobvGetNotifiedNeverNotifyProps: {},
            zeobvGetNotifiedMinStockToNotifyProps: {},
            stockSubscriberProductCount: 0,
            showStockAlert: false,
            pluginConfig: {}
        }
    },

    computed: {
        productZeobvGetNotifiedNeverNotify: {
            get() {
                return this.product.customFields ? this.product.customFields.zeobvGetNotifiedNeverNotify : null;
            },

            set(checked) {
                this.$emit('product-updated', {zeobvGetNotifiedNeverNotify: checked})
            }
        },

        parentProductZeobvGetNotifiedNeverNotify: {
            get() {
                return this.parentProduct.customFields ? this.parentProduct.customFields.zeobvGetNotifiedNeverNotify : null;
            },

            set(checked) {
                this.$emit('parent-product-updated', {zeobvGetNotifiedNeverNotify: checked})
            }
        },

        productZeobvGetNotifiedMinStockToNotify: {
            get() {
                return this.product.customFields ? this.product.customFields.zeobvGetNotifiedMinStockToNotify : null;
            },

            set(checked) {
                this.$emit('product-updated', {zeobvGetNotifiedMinStockToNotify: checked})
            }
        },

        parentProductZeobvGetNotifiedMinStockToNotify: {
            get() {
                return this.parentProduct.customFields ? this.parentProduct.customFields.zeobvGetNotifiedMinStockToNotify : null;
            },

            set(checked) {
                this.$emit('parent-product-updated', {zeobvGetNotifiedMinStockToNotify: checked})
            }
        },

        stockSubscriberProductRepository() {
            return this.repositoryFactory.create('zeo_stock_subscriber_product');
        },

        hasParent: function () {
            return this.parentProduct && this.parentProduct.hasOwnProperty('id');
        },

        alertLabel: function () {
            if (this.stockSubscriberProductCount !== 1) {
                return this.$tc('sw-product.stockOptimisationAlert.alertTitle').replace(
                    '%amount%',
                    this.stockSubscriberProductCount
                );
            } else {
                return this.$tc('sw-product.stockOptimisationAlert.alertTitleSingular')
            }
        },

        alertLink: function () {
            return this.$tc('sw-product.stockOptimisationAlert.alertActionLink').replace(
                '%source%',
                document.location.hostname ?? document.location.host
            );
        }
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initStockSubscriberCount();
        },

        initStockSubscriberCount() {
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('productId', this.$route.params.id));

            this.stockSubscriberProductRepository.search(criteria, Context.api).then(
                (response) => {
                    this.stockSubscriberProductCount = response.total;
                }
            );

            this.systemConfigApiService.getValues('ZeobvGetNotified.config')
                .then((values) => {
                    this.pluginConfig = values;
                    this.showStockAlert = !values.hasOwnProperty('ZeobvGetNotified.config.productDetailStockMessageDismissed');
                });
        },

        onDismiss() {
            this.showStockAlert = false;
            this.pluginConfig['ZeobvGetNotified.config.productDetailStockMessageDismissed'] = true;
            this.systemConfigApiService.saveValues(this.pluginConfig);
        }
    },
});
