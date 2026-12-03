import component from './component.html.twig';
import config from './config.html.twig';
import preview from './preview.html.twig';
import block from './block.html.twig';

const { Component, Mixin } = Shopware;
Component.register('sw-cms-el-bw-product-showcase', {
    template: component,
    mixins: [Mixin.getByName('cms-element')],
    created() { this.initElementConfig('bw-product-showcase'); },
});
Component.register('sw-cms-el-config-bw-product-showcase', {
    template: config,
    inject: ['repositoryFactory'],
    mixins: [Mixin.getByName('cms-element')],
    data() { return { productCollection: null, loading: true, failed: false }; },
    computed: {
        repository() { return this.repositoryFactory.create('product'); },
        criteria() { return new Shopware.Data.Criteria(1, 25); },
    },
    async created() {
        this.initElementConfig('bw-product-showcase');
        const ids = this.element.config.products.value || [];
        try {
            if (ids.length) {
                const criteria = new Shopware.Data.Criteria(1, 12);
                criteria.setIds(ids.slice(0, 12));
                this.productCollection = await this.repository.search(criteria, Shopware.Context.api);
            } else {
                this.productCollection = new Shopware.Data.EntityCollection(this.repository.route, this.repository.entityName, Shopware.Context.api);
            }
        } catch (error) {
            this.failed = true;
        } finally {
            this.loading = false;
        }
    },
    methods: {
        onProductsChange(collection) {
            const ids = collection.getIds().slice(0, 12);
            this.productCollection = collection.filter(product => ids.includes(product.id));
            this.element.config.products.value = ids;
            this.$emit('element-update', this.element);
        },
        onTitleChange(value) {
            this.element.config.title.value = value ?? '';
            this.$emit('element-update', this.element);
        },
    },
});
Component.register('sw-cms-el-preview-bw-product-showcase', { template: preview });
Component.register('sw-cms-block-bw-product-showcase', { template: block });
Component.register('sw-cms-preview-bw-product-showcase', { template: preview });
Shopware.Service('cmsService').registerCmsElement({
    name: 'bw-product-showcase',
    label: 'bwShowcase.label',
    component: 'sw-cms-el-bw-product-showcase',
    configComponent: 'sw-cms-el-config-bw-product-showcase',
    previewComponent: 'sw-cms-el-preview-bw-product-showcase',
    defaultConfig: { title: { source: 'static', value: '' }, products: { source: 'static', value: [], entity: { name: 'product' } } },
});
Shopware.Service('cmsService').registerCmsBlock({
    name: 'bw-product-showcase', label: 'bwShowcase.label', category: 'commerce',
    component: 'sw-cms-block-bw-product-showcase', previewComponent: 'sw-cms-preview-bw-product-showcase',
    defaultConfig: { marginTop: '20px', marginBottom: '20px', marginLeft: '0px', marginRight: '0px', sizingMode: 'boxed' },
    slots: { content: 'bw-product-showcase' },
});
