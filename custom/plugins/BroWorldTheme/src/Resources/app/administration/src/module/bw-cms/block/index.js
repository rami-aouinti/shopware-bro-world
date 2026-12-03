import component from './component.html.twig';
import preview from './preview.html.twig';
Shopware.Component.register('sw-cms-block-bw-campaign', { template: component });
Shopware.Component.register('sw-cms-preview-bw-campaign', { template: preview });
Shopware.Service('cmsService').registerCmsBlock({
    name: 'bw-campaign',
    label: 'bwCms.banner',
    category: 'text',
    component: 'sw-cms-block-bw-campaign',
    previewComponent: 'sw-cms-preview-bw-campaign',
    defaultConfig: { marginTop: '20px', marginBottom: '20px', marginLeft: '0px', marginRight: '0px', sizingMode: 'boxed' },
    slots: { content: 'bw-campaign' },
});
