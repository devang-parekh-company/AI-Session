import template from './zeobv-stock-subscriber-insights.html.twig'
import './zeobv-stock-subscriber-insights.scss'

const { Component, Mixin } = Shopware
const { Criteria } = Shopware.Data

Component.register('zeobv-stock-subscriber-insights', {
    template,

    inject: ['repositoryFactory'],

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
            lastSortedColumn: null,
            naturalSorting: true,
            isLoading: false,
            isBulkLoading: false,
            steps: [10, 25, 50, 75, 100],
            total: 0,
            defaultLimit: 10,
            detailsModalOpen: false,
            detailsModalItem: null,
            term: '',
        }
    },

    mounted() {
        this.$emit('title-set', this.$tc('zeobv-get-notified.insights.listTitle'))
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

        term() {
            this.getList()
        },
    },

    computed: {
        dateFilter() {
            return Shopware.Filter.getByName('date')
        },

        productRepository() {
            return this.repositoryFactory.create('product')
        },

        stockSubscriberProductRepository() {
            return this.repositoryFactory.create('zeo_stock_subscriber_product')
        },

        columns() {
            return [
                {
                    property: 'name',
                    dataIndex: 'name',
                    label: this.$t('sw-product.list.columnName'),
                    allowResize: true,
                },
                {
                    property: 'productNumber',
                    dataIndex: 'productNumber',
                    label: this.$t('sw-product.list.columnProductNumber'),
                    allowResize: true,
                },
                {
                    property: 'inStock',
                    dataIndex: 'inStock',
                    label: this.$t('zeobv-get-notified.insights.column.columnInStock'),
                    useCustomSort: true,
                    useNaturalSorting: true,
                    allowResize: true,
                },
                {
                    property: 'availableStock',
                    dataIndex: 'availableStock',
                    label: this.$t('zeobv-get-notified.insights.column.columnAvailableStock'),
                    allowResize: true,
                },
                {
                    property: 'zeobvGetNotifiedStockSubscriberCount',
                    dataIndex: 'customFields.zeobvGetNotifiedStockSubscriberCount',
                    label: this.$t('zeobv-get-notified.insights.column.columnCustomersWaiting'),
                    allowResize: true,
                },
                {
                    property: 'zeobvNumOfProductsRequested',
                    dataIndex: 'zeobvNumOfProductsRequested',
                    label: this.$t('zeobv-get-notified.insights.column.columnQuantityRequested'),
                    useCustomSort: true,
                    allowResize: true,
                },
                {
                    property: 'zeobvFirstSubscribedToAt',
                    dataIndex: 'zeobvFirstSubscribedToAt',
                    label: this.$t('zeobv-get-notified.insights.column.columnZeobvFirstSubscribedToAt'),
                    useCustomSort: true,
                    allowResize: true,
                },
                {
                    property: 'zeobvLastSubscribedToAt',
                    dataIndex: 'zeobvLastSubscribedToAt',
                    label: this.$t('zeobv-get-notified.insights.column.columnZeobvLastSubscribedToAt'),
                    useCustomSort: true,
                    allowResize: true,
                },
            ]
        },

        context() {
            const context = Object.assign({}, Shopware.Context.api)
            context.inheritance = true

            return context
        },
    },

    methods: {
        getList() {
            this.isLoading = true

            return this.productRepository
                .search(this.getCriteria(), this.context)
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
                        title: this.$t('zeobv-get-notified.general.unexpectedErrorTitle'),
                        message: e,
                    })
                })
        },

        addComputedData(entity) {
            entity.zeobvNumOfCustomersWaiting = this.getNumOfCustomersWaiting(entity)
            entity.zeobvNumOfProductsRequested = this.getNumOfProductsRequested(entity)
            entity.zeobvFirstSubscribedToAt = this.getFirstSubscribedToAt(entity)
            entity.zeobvLastSubscribedToAt = this.getLastSubscribedToAt(entity)

            return entity
        },

        updateTotal({ total }) {
            this.total = total
            this.$emit('total-updated', total)
        },

        getCriteria() {
            const criteria = new Criteria()

            criteria.addFilter(Criteria.not('and', [Criteria.equals('zeobvStockSubscribers.id', null)]))

            criteria.addAssociation('cover.media')
            criteria.addAssociation('zeobvStockSubscribers.products')

            if (this.lastSortedColumn && !this.lastSortedColumn.useCustomSort) {
                criteria.addSorting(
                    Criteria.sort(this.lastSortedColumn.dataIndex, this.sortDirection, this.naturalSorting)
                )
            } else {
                criteria.addSorting(Criteria.sort('createdAt', 'DESC'))
            }

            criteria.setLimit(this.limit)
            criteria.setPage(this.page)

            // Start search support
            criteria.setTerm(null)
            if (this.term) {
                // php implementation splits the term by each dot, so we do a custom search
                const terms = this.term.split(' ')
                const fields = ['zeobvStockSubscribers.products.product.productNumber', 'name']

                fields.forEach((field) => {
                    terms.forEach((term) => {
                        if (term && term.length > 1) {
                            criteria.addQuery(Criteria.contains(field, term), 500)
                        }
                    })
                })
            }
            // End search support

            return criteria
        },

        getNumOfCustomersWaiting(product) {
            return product.extensions.zeobvStockSubscribers ? product.extensions.zeobvStockSubscribers.length : '?'
        },

        getNumOfProductsRequested(product) {
            if (!product.extensions.zeobvStockSubscribers) {
                return '?'
            }

            let total = 0
            product.extensions.zeobvStockSubscribers.forEach((subscriber) => {
                subscriber.products.some((item) => {
                    if (item.productId === product.id) {
                        total += item.quantity
                        return true
                    }
                })
            })

            return total
        },

        getFirstSubscribedToAt(product) {
            if (!product.extensions.zeobvStockSubscribers) {
                return null
            }

            let firstSubscribedToAt = null
            product.extensions.zeobvStockSubscribers.forEach((subscriber) => {
                subscriber.products.some((item) => {
                    if (item.productId === product.id) {
                        if (!item.createdAt) {
                            return true
                        }

                        if (!firstSubscribedToAt || item.createdAt < firstSubscribedToAt) {
                            firstSubscribedToAt = item.createdAt
                        }
                        return true
                    }
                })
            })

            return firstSubscribedToAt !== null ? new Date(firstSubscribedToAt).getTime() : null
        },

        getLastSubscribedToAt(product) {
            if (!product.extensions.zeobvStockSubscribers) {
                return null
            }

            let lastSubscribedToAt = null
            product.extensions.zeobvStockSubscribers.forEach((subscriber) => {
                subscriber.products.some((item) => {
                    if (item.productId === product.id) {
                        if (!item.createdAt) {
                            return true
                        }

                        if (!lastSubscribedToAt || item.createdAt > lastSubscribedToAt) {
                            lastSubscribedToAt = item.createdAt
                        }

                        return true
                    }
                })
            })

            return lastSubscribedToAt !== null ? new Date(lastSubscribedToAt).getTime() : null
        },

        openStockSubscriberDetailsModalForItem(product) {
            this.detailsModalOpen = true
            this.detailsModalItem = product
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

        onSearch(value) {
            if (value && value.length === 0) {
                value = undefined
            }

            this.term = value
        },
    },
})
