import template from './sw-product-detail-base.html.twig';

const { Component, Mixin, Data: { Criteria }, Context } = Shopware;
const { mapState } = Component.getComponentHelper();

Component.override('sw-product-detail-base', {
    template,

    inject: [
        'systemConfigApiService',
        'repositoryFactory',
    ],

    mixins: [
        Mixin.getByName('notification')
    ],

    data() {
        return {
            minimalStockForNotification: 10,
            isSyncing: false
        }
    },

    computed: {
        ...mapState('swProductDetail', [
            'product',
        ]),

        isPurchased() {
            if (Shopware.InAppPurchase && Shopware.InAppPurchase.isActive) {
                return Shopware.InAppPurchase.isActive('ZeobvGetNotified', 'DiztechGetNotifiedPrewaitlist');
            }
            return false; // Fallback for older Shopware versions
        },

        notificationLink: function () {
            return this.$tc('sw-product.stockOptimisationNotification.notificationActionLink').replace(
                '%source%',
                document.location.hostname ?? document.location.host
            );
        },
        languageRepository() {
            return this.repositoryFactory.create('language');
        },
        productRepository() {
            return this.repositoryFactory.create('product');
        },
        salesChannelRepository() {
            return this.repositoryFactory.create('sales_channel');
        },

        productVisibilityRepository() {
            return this.repositoryFactory.create('product_visibility');
        },
        languageCriteria() {
            const criteria = new Criteria(1, 25);
            criteria.addAssociation('locale');
            return criteria;
        },
    },

    created() {
        this.createdComponent();

    },

    methods: {
        createdComponent() {
            if (this.hasParent) {
                if (!this.parentProduct.customFields) {
                    this.parentProduct.customFields = {}
                }
            }

            if (!this.product.customFields) {
                this.product.customFields = {}
            }

            this.initNotificationHandling();
        },
        initNotificationHandling() {
            this.systemConfigApiService.getValues('ZeobvGetNotified').then((config) => {
                if (!this.shouldTriggerNotification(config)) {
                    return;
                }

                if (!Array.isArray(config['ZeobvGetNotified.config.notificationTriggered'])) {
                    config['ZeobvGetNotified.config.notificationTriggered'] = [];
                }

                config['ZeobvGetNotified.config.notificationTriggered'].push(this.product.id);

                this.systemConfigApiService.saveValues(config).then(() => {
                    this.triggerNotification();
                });
            });
        },

        shouldTriggerNotification(config) {
            // Only trigger once
            if (
                Array.isArray(config['ZeobvGetNotified.config.notificationTriggered'])
            ) {
                return false;
            }

            // Only trigger if the product is out of stock
            if (this.product.availableStock > 0) {
                return false;
            }

            if (!this.product.customFields
                || !this.product.customFields['zeobvGetNotifiedNotificationsSent']
                || this.product.customFields['zeobvGetNotifiedNotificationsSent'] < this.minimalStockForNotification) {
                return false;
            }

            return true;
        },

        triggerNotification() {
            this.createNotificationInfo({
                duration: 10000,
                title: this.$tc('sw-product.stockOptimisationNotification.notificationTitle'),
                message: this.$tc('sw-product.stockOptimisationNotification.notificationText'),
                actions: [{
                    label: this.$tc('sw-product.stockOptimisationNotification.notificationActionLabel'),
                    route: this.notificationLink
                }]
            })
        },

        async onProductUpdated(data) {
            const productVisibilities = await this.getProductVisibilities(this.product.id);

            for (const productVisibility of productVisibilities) {
                const salesChannelId = productVisibility.salesChannelId;
                const salesChannel = await this.getSalesChannel(salesChannelId);
                await this.updateProductInSalesChannelLanguages(salesChannel.languages, data)
            }

            // Optionally update product custom fields in the current context
            await this.updateProductCustomFields(this.product, data);
        },

        async  getProductVisibilities(productId) {
            const criteria = new Criteria(1, 25);
            criteria.addFilter(Criteria.equals('productId', productId));

            return await this.productVisibilityRepository.search(criteria, Context.api);
        },

        async getSalesChannel(salesChannelId) {
            const criteria = new Criteria(1, 1);
            criteria.addFilter(Criteria.equals('id', salesChannelId));
            criteria.addAssociation('languages');

            const result = await this.salesChannelRepository.search(criteria, Context.api);
            return result.first();
        },

        async updateProductInSalesChannelLanguages(languages, data) {
            for (const language of languages) {
                const languageId = language.id;
                const languageContext = { ...Context.api, languageId };

                // Load and persist per-language data without changing the global administration context.
                const product = await this.productRepository.get(this.product.id, languageContext);

                // Update custom fields for the product in the current language
                product.customFields = { ...product.customFields, ...data };

                // Save the updated product
                await this.productRepository.save(product, languageContext);
            }
        },

        async updateProductCustomFields(product, data) {
            product.customFields = { ...product.customFields, ...data };
            await this.productRepository.save(product, Context.api);
        },


        onParentProductUpdated(data) {
            this.parentProduct.customFields = this.parentProduct.customFields ? {...this.parentProduct.customFields, ...data} : data;
        },

        async syncCustomFieldsToLanguages() {
            if (!this.product.id || this.isSyncing) return;

            this.isSyncing = true;
            const languages = await this.getAllLanguages();
            await this.updateProductInLanguages(languages);
            this.isSyncing = false;
        },

        async getAllLanguages() {
            const criteria = new Criteria();
            const result = await this.languageRepository.search(criteria, Context.api);
            return result;
        },

        async updateProductInLanguages(languages) {
            const customFields = this.product.customFields || {};

            for (const language of languages) {
                const languageContext = { ...Context.api, languageId: language.id };
                const product = await this.productRepository.get(this.product.id, languageContext);
                if (product) {
                    if (!product.customFields) {
                        product.customFields = {};
                    }
                    product.customFields = { ...product.customFields, 
                        zeobvPreLaunchEnabled: customFields.zeobvPreLaunchEnabled ?? false,
                        zeobvPreLaunchExpectedDate: customFields.zeobvPreLaunchExpectedDate ?? null
                    };
                    await this.productRepository.save(product, languageContext);
                }
            }
        }
    }
});
