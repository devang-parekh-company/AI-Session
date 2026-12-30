import template from './zeobv-stock-subscriber-list.html.twig'
import './zeobv-stock-subscriber-list.scss'

const { Component, Mixin } = Shopware
const { Criteria } = Shopware.Data

Component.register('zeobv-stock-subscriber-list', {
    template,

    inject: ['repositoryFactory', 'systemConfigApiService'],

    mixins: [Mixin.getByName('notification'), Mixin.getByName('listing')],

    props: {
        refresh: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    data() {
        return {
            entities: [],
            currencies: {},
            sortBy: 'created_at',
            sortDirection: 'DESC',
            doubleOptInEnabled: false,
            lastSortedColumn: null,
            naturalSorting: true,
            isLoading: false,
            steps: [10, 25, 50, 75, 100],
            total: 0,
            defaultLimit: 10,
            detailsModalOpen: false,
            detailsModalItem: null,
        }
    },

    created() {
        this.checkDoubleOptInEnabled()
    },

    mounted() {
        this.$emit('title-set', this.$tc('zeobv-get-notified.general.listTitle'))
        this.$emit('total-updated', 0)
        this.limit = Number.parseInt(this.$route.query.limit || this.defaultLimit, 10)
    },

    watch: {
        refresh(state) {
            if (state === true) {
                this.getList()
                this.$emit('refresh-finished', true)
            }
        },
    },

    computed: {
        dateFilter() {
            return Shopware.Filter.getByName('date')
        },

        repository: function () {
            return this.repositoryFactory.create('zeo_stock_subscriber')
        },

        columns: function () {
            return [
                {
                    property: 'email',
                    dataIndex: 'email',
                    label: this.$tc('zeobv-get-notified.list.column.email'),
                    allowResize: true,
                    primary: true,
                },
                {
                    property: 'salesChannelDomain',
                    dataIndex: 'salesChannelDomain.url',
                    label: this.$tc('zeobv-get-notified.list.column.salesChannelDomain'),
                    allowResize: true,
                },
                {
                    property: 'salesChannel',
                    dataIndex: 'salesChannel',
                    label: this.$tc('zeobv-get-notified.list.column.salesChannel'),
                    useCustomSort: true,
                    allowResize: true,
                },
                {
                    property: 'zeobvStockSubscriptionCount',
                    dataIndex: 'zeobvStockSubscriptionCount',
                    label: this.$tc('zeobv-get-notified.list.column.subscriptionCount'),
                    useCustomSort: true,
                    allowResize: true,
                },
                {
                    property: 'doubleOptInAccepted',
                    dataIndex: 'doubleOptInAccepted',
                    label: this.$tc('zeobv-get-notified.list.column.doubleOptInAccepted'),
                    useCustomSort: false,
                    visible: this.doubleOptInEnabled,
                    allowResize: true,
                },
                {
                    property: 'createdAt',
                    dataIndex: 'createdAt',
                    label: this.$tc('zeobv-get-notified.list.column.createdAt'),
                    allowResize: true,
                },
                {
                    property: 'updatedAt',
                    dataIndex: 'updatedAt',
                    label: this.$tc('zeobv-get-notified.list.column.updatedAt'),
                    allowResize: true,
                },
            ]
        },

        criteria: function () {
            const criteria = new Criteria()

            criteria.setTerm(this.term)
            criteria.addAssociation('products')
            criteria.addAssociation('salesChannel')

            if (this.lastSortedColumn && !this.lastSortedColumn.useCustomSort) {
                criteria.addSorting(
                    Criteria.sort(this.lastSortedColumn.dataIndex, this.sortDirection, this.naturalSorting)
                )
            } else {
                criteria.addSorting(Criteria.sort('createdAt', 'DESC'))
            }

            criteria.setLimit(this.limit)
            criteria.setPage(this.page)

            return criteria
        },

        context() {
            return Object.assign({}, Shopware.Context.api)
        },
    },

    methods: {
        getList() {
            this.isLoading = true
            return this.repository
                .search(this.criteria, this.context)
                .then((entities) => {
                    this.updateTotal({ total: entities.total })
                    this.entities = entities
                    this.entities.forEach((entity) => {
                        this.addComputedData(entity)
                    })

                    if (this.lastSortedColumn && this.lastSortedColumn.useCustomSort) {
                        this.entities = this.entities.sort((a, b) => {
                            if (this.sortDirection === 'ASC') {
                                return a[this.lastSortedColumn.property] > b[this.lastSortedColumn.property] ? 1 : -1
                            } else {
                                return a[this.lastSortedColumn.property] < b[this.lastSortedColumn.property] ? 1 : -1
                            }
                        })
                    }

                    this.isLoading = false
                    this.selection = {}
                })
                .catch((e) => {
                    this.isLoading = false

                    this.createNotificationError({
                        title: this.$tc('zeobv-get-notified.general.unexpectedErrorTitle'),
                        message: e,
                    })
                })
        },

        addComputedData(entity) {
            entity.zeobvStockSubscriptionCount = entity.products ? entity.products.length : 0

            return entity
        },

        checkDoubleOptInEnabled() {
            this.systemConfigApiService.getValues('ZeobvGetNotified.config').then((config) => {
                this.doubleOptInEnabled = config['ZeobvGetNotified.config.doubleOptInEnabled']
            })
        },

        updateTotal({ total }) {
            this.total = total
            this.$emit('total-updated', total)
        },

        openStockSubscriberProductDetailsModalForItem(stockSubscriber) {
            this.detailsModalOpen = true
            this.detailsModalItem = stockSubscriber
        },

        closeDetailsModal() {
            this.detailsModalOpen = false
            this.detailsModalItem = null
        },

        onStartSortColumn(column) {
            this.lastSortedColumn = column

            return this.onSortColumn(column)
        },

        onPageChange({ page, limit }) {
            this.updateRoute({
                page: page,
                limit: limit,
            })
        },

        getVariantProductName(product) {
            if (!product) {
                return '';
            }

            // Parent or base product name
            const baseName =
                product.parent?.translated?.name ||
                product.translated?.name ||
                product.name ||
                product.productNumber;

            // Variant options (Color, Size, etc.)
            if (!product.options || product.options.length === 0) {
                return baseName;
            }

            const optionValues = product.options
                .map(option => option.translated?.name)
                .filter(Boolean)
                .join(' | ');

            return optionValues ? `${baseName} (${optionValues})` : baseName;
        },

        async exportData() {
            try {
                const pageSize = 500;
                let page = 1;
                let allEntities = [];
                let total = null;

                do {
                    const exportCriteria = new Criteria(page, pageSize);
                    exportCriteria.addAssociation('products.product.parent');
                    exportCriteria.addAssociation('products.product.options.group');
                    exportCriteria.addAssociation('customer');
                    exportCriteria.addAssociation('salesChannel');
                    exportCriteria.setTotalCountMode(1);

                    const entities = await this.repository.search(exportCriteria, this.context);
                    total = entities.total;
                    allEntities = allEntities.concat(Array.from(entities));
                    page += 1;
                } while (allEntities.length < total);

                const csvData = [];
                const headers = [
                    'Customer Name',
                    'Email',
                    'Product Name',
                    'Product Number',
                    'Quantity',
                    'Subscribed Date'
                ];
                csvData.push(headers.join(','));

                allEntities.forEach(subscriber => {
                    if (!subscriber.products || subscriber.products.length === 0) {
                        return;
                    }

                    subscriber.products.forEach(productSubscription => {
                        const product = productSubscription.product;

                        const customerName =
                            subscriber.customerName ||
                            (subscriber.customer
                                ? `${subscriber.customer.firstName} ${subscriber.customer.lastName}`
                                : 'Guest');

                        const productName = this.getVariantProductName(product);

                        const row = [
                            `"${customerName}"`,
                            `"${subscriber.email}"`,
                            `"${productName}"`,
                            `"${product?.productNumber || ''}"`,
                            productSubscription.quantity || 1,
                            `"${this.dateFilter(subscriber.createdAt)}"`
                        ];

                        csvData.push(row.join(','));
                    });
                });

                const csvContent = csvData.join('\n');
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                const url = URL.createObjectURL(blob);

                link.setAttribute('href', url);
                link.setAttribute(
                    'download',
                    `stock-subscribers-${new Date().toISOString().split('T')[0]}.csv`
                );
                link.style.visibility = 'hidden';

                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } catch (error) {
                this.createNotificationError({
                    title: 'Export Error',
                    message: 'Failed to export data',
                });
            }
        },

        dateFilter(date) {
            if (!date) return '';
            return new Date(date).toLocaleDateString();
        }
    },
})
