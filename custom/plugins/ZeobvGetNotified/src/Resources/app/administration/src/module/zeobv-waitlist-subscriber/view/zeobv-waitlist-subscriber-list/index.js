import template from './zeobv-waitlist-subscriber-list.html.twig';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zeobv-waitlist-subscriber-list', {
    template,

    inject: ['repositoryFactory'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            products: [],
            isLoading: false,
            productsTotal: 0
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('zeo_waitlist_subscriber');
        },

        productRepository() {
            return this.repositoryFactory.create('product');
        },

        productColumns() {
            return [
                {
                    property: 'product.translated.name',
                    label: this.$tc('zeobv-waitlist.list.columnProduct'),
                    primary: true,
                    sortable: false
                },
                {
                    property: 'subscriberCount',
                    label: this.$tc('zeobv-waitlist.list.columnSubscribers'),
                    sortable: false
                }
            ];
        }
    },

    mounted() {
        this.loadProducts();
        this.$root.$on('export-all-csv', this.exportAllCSV);
    },

    beforeUnmount() {
        this.$root.$off('export-all-csv', this.exportAllCSV);
    },

    methods: {
        exportAllCSV() {
            const criteria = new Criteria();
            criteria.addSorting(Criteria.sort('createdAt', 'DESC'));
            criteria.setLimit(500);

            this.repository.search(criteria, Shopware.Context.api).then((result) => {
                const productCriteria = new Criteria();
                const productIds = [...new Set(result.map(s => s.productId))];
                productCriteria.setIds(productIds);
                productCriteria.addAssociation('options.group');

                this.productRepository.search(productCriteria, Shopware.Context.api).then((products) => {
                    const productMap = new Map();
                    const parentIds = [];
                    products.forEach(p => {
                        productMap.set(p.id, p);
                        if (p.parentId) parentIds.push(p.parentId);
                    });

                    const loadParentsAndExport = (parentMap) => {
                        const csv = ['Product,Email,Status,Date Subscribed'];
                        result.forEach(subscriber => {
                            const product = productMap.get(subscriber.productId);
                            let productName = 'Unknown';
                            if (product) {
                                if (product.parentId && parentMap.has(product.parentId)) {
                                    const parent = parentMap.get(product.parentId);
                                    const parentName = parent.translated?.name || parent.name;
                                    let variantInfo = '';
                                    if (product.options && product.options.length > 0) {
                                        variantInfo = product.options.map(opt => {
                                            const groupName = opt.group?.translated?.name || opt.group?.name || '';
                                            const optionName = opt.translated?.name || opt.name || '';
                                            return `${groupName}: ${optionName}`;
                                        }).join(' | ');
                                    }
                                    productName = variantInfo ? `${parentName} ( ${variantInfo} )` : parentName;
                                } else {
                                    productName = product.translated?.name || product.name;
                                }
                            }
                            const date = new Date(subscriber.createdAt).toLocaleString();
                            csv.push(`"${productName}",${subscriber.email},${subscriber.status},"${date}"`);
                        });
                        
                        const blob = new Blob([csv.join('\n')], { type: 'text/csv' });
                        const url = window.URL.createObjectURL(blob);
                        const a = document.createElement('a');
                        a.href = url;
                        a.download = `waitlist-all-${Date.now()}.csv`;
                        a.click();
                        window.URL.revokeObjectURL(url);
                    };

                    if (parentIds.length > 0) {
                        const parentCriteria = new Criteria();
                        parentCriteria.setIds(parentIds);
                        this.productRepository.search(parentCriteria, Shopware.Context.api).then((parents) => {
                            const parentMap = new Map();
                            parents.forEach(p => parentMap.set(p.id, p));
                            loadParentsAndExport(parentMap);
                        });
                    } else {
                        loadParentsAndExport(new Map());
                    }
                });
            });
        },

        loadProducts() {
            this.isLoading = true;
            const criteria = new Criteria();

            this.repository.search(criteria, Shopware.Context.api).then((result) => {
                const productMap = new Map();
                const productIds = [];
                
                result.forEach(subscriber => {
                    const productId = subscriber.productId;
                    if (!productMap.has(productId)) {
                        productMap.set(productId, {
                            id: productId,
                            subscriberCount: 0
                        });
                        productIds.push(productId);
                    }
                    productMap.get(productId).subscriberCount++;
                });

                if (productIds.length > 0) {
                    const productCriteria = new Criteria();
                    productCriteria.setIds(productIds);
                    productCriteria.addAssociation('options.group');

                    this.productRepository.search(productCriteria, Shopware.Context.api).then((products) => {
                        const parentIds = [];
                        products.forEach(product => {
                            if (product.parentId) {
                                parentIds.push(product.parentId);
                            }
                        });

                        if (parentIds.length > 0) {
                            const parentCriteria = new Criteria();
                            parentCriteria.setIds(parentIds);
                            
                            this.productRepository.search(parentCriteria, Shopware.Context.api).then((parents) => {
                                products.forEach(product => {
                                    const item = productMap.get(product.id);
                                    if (item) {
                                        item.product = product;
                                        if (product.parentId) {
                                            item.product.parent = parents.find(p => p.id === product.parentId);
                                        }
                                    }
                                });
                                this.products = Array.from(productMap.values());
                                this.productsTotal = this.products.length;
                                this.isLoading = false;
                            });
                        } else {
                            products.forEach(product => {
                                const item = productMap.get(product.id);
                                if (item) {
                                    item.product = product;
                                }
                            });
                            this.products = Array.from(productMap.values());
                            this.productsTotal = this.products.length;
                            this.isLoading = false;
                        }
                    });
                } else {
                    this.products = [];
                    this.productsTotal = 0;
                    this.isLoading = false;
                }
            });
        },

        viewSubscribers(product) {
            this.$router.push({ name: 'zeobv.waitlist.subscriber.index.detail', params: { id: product.id } });
        },

        getProductDisplayName(product) {
            if (!product) return '-';
            
            if (product.parentId && product.parent) {
                const parentName = product.parent.translated?.name || product.parent.name;
                let variantInfo = '';
                if (product.options && product.options.length > 0) {
                    variantInfo = product.options.map(opt => {
                        const groupName = opt.group?.translated?.name || opt.group?.name || '';
                        const optionName = opt.translated?.name || opt.name || '';
                        return `${groupName}: ${optionName}`;
                    }).join(' | ');
                }
                return variantInfo ? `${parentName}` : parentName;
            }
            
            return product.translated?.name || product.name || '-';
        }
    }
});
