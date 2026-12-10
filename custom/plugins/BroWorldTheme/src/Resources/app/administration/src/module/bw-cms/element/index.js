import component from './component.html.twig';
import config from './config.html.twig';
import preview from './preview.html.twig';

const { Component, Mixin } = Shopware;
Component.register('sw-cms-el-bw-campaign', {
    template: component,
    mixins: [Mixin.getByName('cms-element')],
    created() { this.initElementConfig('bw-campaign'); },
});
Component.register('sw-cms-el-config-bw-campaign', {
    template: config,
    mixins: [Mixin.getByName('cms-element')],
    created() { this.initElementConfig('bw-campaign'); },
    methods: {
        updateField(field, value) {
            this.element.config[field].value = value ?? '';
            this.$emit('element-update', this.element);
        },
    },
});
Component.register('sw-cms-el-preview-bw-campaign', { template: preview });

Shopware.Service('cmsService').registerCmsElement({
    name: 'bw-campaign',
    label: 'bwCms.banner',
    component: 'sw-cms-el-bw-campaign',
    configComponent: 'sw-cms-el-config-bw-campaign',
    previewComponent: 'sw-cms-el-preview-bw-campaign',
    defaultConfig: {
        promotionId: { source: 'static', value: null },
        mediaId: { source: 'static', value: null },
        mobileMediaId: { source: 'static', value: null },
        alignment: { source: 'static', value: 'center' },
        overlay: { source: 'static', value: 'medium' },
        headline: { source: 'static', value: '' },
        description: { source: 'static', value: '' },
        button: { source: 'static', value: '' },
        link: { source: 'static', value: '' },
    },
});
