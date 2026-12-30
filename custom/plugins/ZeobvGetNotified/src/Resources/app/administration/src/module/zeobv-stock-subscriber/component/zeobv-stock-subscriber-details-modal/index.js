import template from './zeobv-stock-subscriber-details-modal.html.twig';

const {Component, Mixin} = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-stock-subscriber-details-modal', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification')
    ],

    props: [
        'product',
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
        stockSubscriberRepository() {
            return this.repositoryFactory.create('zeo_stock_subscriber');
        },

        columns() {
            return [{
                property: 'email',
                dataIndex: 'email',
                label: this.$t('zeobv-get-notified.list.column.email'),
                allowResize: true,
                primary: true
            },{
                property: 'salesChannelDomain',
                dataIndex: 'salesChannelDomain',
                label: this.$t('zeobv-get-notified.list.column.salesChannelDomain'),
                allowResize: true
            },{
                property: 'salesChannel',
                dataIndex: 'salesChannel',
                label: this.$t('zeobv-get-notified.list.column.salesChannel'),
                allowResize: true
            },{
                property: 'productCount',
                dataIndex: 'productCount',
                label: this.$t('zeobv-get-notified.list.column.productCount'),
                allowResize: true
            }];
        },

        criteria() {
            const criteria = new Criteria;
            criteria.addFilter(Criteria.equals('products.productId', this.product.id));
            criteria.addAssociation('products');

            criteria.addSorting(Criteria.sort('email', this.sortDirection, this.naturalSorting));

            criteria.setLimit(this.defaultLimit);
            criteria.setPage(this.page);

            return criteria;
        },

        context() {
            const context = Object.assign({}, Shopware.Context.api);

            return context;
        }
    },

    mounted() {
        this.getList();
    },

    methods: {
        getList() {
            this.isLoading = true;

            return this.stockSubscriberRepository.search(this.criteria, this.context).then(results => {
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

        getQuantityForSubscriber(subscriber) {
            const products = subscriber.products.filter(item => item.productId === this.product.id);

            if (!products.length) {
                return 0;
            }

            return products[0].quantity
        }
    }
});
