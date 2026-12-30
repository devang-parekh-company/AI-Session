import template from './zeobv-stock-subscriber-product-details-modal.html.twig';

const {Component, Mixin} = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-stock-subscriber-product-details-modal', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
        Mixin.getByName('placeholder')
    ],

    props: [
        'stockSubscriber',
        'onClose'
    ],

    data() {
        return {
            entities: null,
            sortBy: 'created_at',
            sortDirection: 'DESC',
            naturalSorting: true,
            defaultLimit: 10,
            isLoading: false
        }
    },

    computed: {
        stockSubscriberProductRepository() {
            return this.repositoryFactory.create('zeo_stock_subscriber_product');
        },

        productRepository() {
            return this.repositoryFactory.create('product');
        },

        columns() {
            return [{
                property: 'product.name',
                dataIndex: 'product.name',
                label: 'zeobv-get-notified.stockSubscriberProductDetailsModal.column.productName',
                allowResize: true,
                primary: true,
                inlineEdit: false,
                width: '150px'
            }, {
                property: 'quantity',
                dataIndex: 'quantity',
                label: 'zeobv-get-notified.stockSubscriberProductDetailsModal.column.quantity',
                allowResize: true,
                align: 'right',
                inlineEdit: false,
                width: '100px'
            }, {
                property: 'notified',
                dataIndex: 'notified',
                label: 'zeobv-get-notified.stockSubscriberProductDetailsModal.column.notified',
                allowResize: true,
                align: 'right',
                inlineEdit: false,
                width: '80px'
            }];
        },

        criteria() {
            const criteria = new Criteria;
            criteria.addAssociation('product');
            criteria.addFilter(Criteria.equals('stockSubscriberId', this.stockSubscriber.id));

            criteria.addSorting(Criteria.sort('product.name', this.sortDirection, this.naturalSorting));

            criteria.setLimit(this.defaultLimit);
            criteria.setPage(this.page);

            return criteria;
        },

        context() {
            const context = Object.assign({}, Shopware.Context.api);
            context.inheritance = true;

            return context;
        }
    },

    mounted() {
        this.getList();
    },

    methods: {
        getList() {
            this.isLoading = true;

            return this.stockSubscriberProductRepository.search(this.criteria, this.context).then(results => {
                this.entities = results;

                this.isLoading = false;
            }).catch(e => {
                this.isLoading = false;

                this.createNotificationError({
                    title: this.$t('zeobv-get-notified.general.unexpectedErrorTitle'),
                    message: e
                });
            });
        },

        navigateToProduct(productId) {
            // First close the modal
            this.onClose();

            // Wait a little bit with starting the navigation so the modal can close.
            setTimeout(() => {
                this.$router.push({ name: 'sw.product.detail', params: { id: productId } });
            }, 500)
        }
    }
});
