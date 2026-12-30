import template from './zeobv-waitlist-subscriber-detail.html.twig';
import './zeobv-waitlist-subscriber-detail.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-waitlist-subscriber-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            subscribers: [],
            product: null,
            isLoading: false,
            sortBy: 'createdAt',
            sortDirection: 'DESC',
            total: 0,
            limit: 25
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('zeo_waitlist_subscriber');
        },

        productRepository() {
            return this.repositoryFactory.create('product');
        },

        productId() {
            return this.$route.params.id;
        },

        subscriberColumns() {
            return [
                {
                    property: 'email',
                    label: this.$tc('zeobv-waitlist.list.subscriberEmail'),
                    primary: true
                },
                {
                    property: 'status',
                    label: this.$tc('zeobv-waitlist.list.subscriberStatus')
                },
                {
                    property: 'createdAt',
                    label: this.$tc('zeobv-waitlist.list.subscriberDate')
                }
            ];
        }
    },

    mounted() {
        this.loadProduct();
        this.loadSubscribers();
        this.$root.$on('export-csv', this.exportCSV);
    },

    beforeUnmount() {
        this.$root.$off('export-csv', this.exportCSV);
    },

    methods: {
        exportCSV() {
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('productId', this.productId));
            criteria.addSorting(Criteria.sort('createdAt', 'DESC'));
            criteria.setLimit(500);

            this.repository.search(criteria, Shopware.Context.api).then((result) => {
                const csv = ['Email,Status,Date Subscribed'];
                result.forEach(subscriber => {
                    const date = new Date(subscriber.createdAt).toLocaleString().replace(',', '');
                    csv.push(`${subscriber.email},${subscriber.status},"${date}"`);
                });
                
                const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `waitlist-${this.getProductDisplayName()}-${Date.now()}.csv`;
                a.click();
                window.URL.revokeObjectURL(url);
            });
        },

        loadProduct() {
            const criteria = new Criteria();
            criteria.addAssociation('options.group');

            this.productRepository.get(this.productId, Shopware.Context.api, criteria).then((product) => {
                this.product = product;
                if (product.parentId) {
                    const parentCriteria = new Criteria();
                    this.productRepository.get(product.parentId, Shopware.Context.api, parentCriteria).then((parent) => {
                        this.product.parent = parent;
                    });
                }
            });
        },

        loadSubscribers() {
            this.isLoading = true;
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('productId', this.productId));
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));
            criteria.setLimit(this.limit);

            this.repository.search(criteria, Shopware.Context.api).then((result) => {
                this.subscribers = result;
                this.total = result.total;
                this.isLoading = false;
            });
        },

        getProductDisplayName() {
            if (!this.product) return '';
            
            if (this.product.parentId && this.product.parent) {
                const parentName = this.product.parent.translated?.name || this.product.parent.name;
                let variantInfo = '';
                if (this.product.options && this.product.options.length > 0) {
                    variantInfo = this.product.options.map(opt => {
                        const groupName = opt.group?.translated?.name || opt.group?.name || '';
                        const optionName = opt.translated?.name || opt.name || '';
                        return `${groupName}: ${optionName}`;
                    }).join(' | ');
                }
                return variantInfo ? `${parentName} ( ${variantInfo} )` : parentName;
            }
            
            return this.product.translated?.name || this.product.name || '';
        },

        onDeleteSubscriber(subscriber) {
            this.repository.delete(subscriber.id, Shopware.Context.api).then(() => {
                this.createNotificationSuccess({
                    message: this.$tc('zeobv-waitlist.notification.deleteSuccess')
                });
                this.loadSubscribers();
            }).catch(() => {
                this.createNotificationError({
                    message: this.$tc('zeobv-waitlist.notification.deleteError')
                });
            });
        }
    }
});
