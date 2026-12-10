import template from './studio.html.twig';
import './studio.scss';
import palettes from './palettes.json';
import { suggestPalette } from './palette.js';

Shopware.Component.register('bw-theme-studio-index', {
    template,
    inject: ['acl', 'repositoryFactory', 'themeService'],
    data() { return { palettes, selected: 1, custom: null, error: '', busy: false, generation: 0, themes: [], themeId: '', saving: false, saved: '', loading: false, loadedId: '', loadGeneration: 0, previewMode: 'desktop', layout: { 'bw-header-layout': 2, 'bw-card-layout': 2, 'bw-heading-style': 2, 'bw-button-radius': 4, 'bw-content-width': 1440, 'bw-dark-mode-enabled': 1, 'bw-card-radius': 6, 'bw-material-density': 2, 'bw-material-elevation': 1, 'bw-motion-enabled': 1, 'bw-footer-intro': 1, 'bw-home-commerce': 1, 'bw-usp-enabled': 1 } }; },
    computed: {
        colors() { return this.selected === 0 && this.custom ? this.custom : this.palettes.find(p => p.id === this.selected)?.colors || this.palettes[0].colors; },
        previewStyle() { return { '--studio-radius': this.layout['bw-card-radius'] + 'px', '--studio-button-radius': this.layout['bw-button-radius'] + 'px', '--studio-gap': ([0,8,12,18][this.layout['bw-material-density']] || 12) + 'px', '--studio-shadow': ['none','0 2px 6px rgba(0,0,0,.08)','0 6px 16px rgba(0,0,0,.16)'][this.layout['bw-material-elevation']] || 'none' }; },
        exportText() { return JSON.stringify({ 'bw-color-preset': this.selected, ...this.colors, ...this.layout }, null, 2); },
    },
    async created() {
        if (!this.acl.can('theme.viewer')) return;
        try {
            const criteria = new Shopware.Data.Criteria(1, 100);
            criteria.addFilter(Shopware.Data.Criteria.equals('technicalName', 'BroWorldTheme'));
            criteria.addAssociation('salesChannels');
            this.themes = await this.repositoryFactory.create('theme').search(criteria, Shopware.Context.api);
        } catch (e) { this.error = e.message; }
    },
    beforeUnmount() { this.generation++; this.loadGeneration++; },
    methods: {
        async loadTheme(id) {
            const generation = ++this.loadGeneration;
            this.loadedId = ''; this.saved = ''; this.error = ''; this.loading = !!id;
            if (!id) return;
            try {
                const config = await this.themeService.getConfiguration(id);
                if (generation !== this.loadGeneration) return;
                const fields = config.fields || {};
                const read = key => fields[key]?.value;
                const colors = {};
                for (const key of Object.keys(this.palettes[0].colors)) {
                    const value = read(key);
                    if (typeof value !== 'string' || !/^#[0-9a-f]{6}$/i.test(value)) throw Error('Invalid or missing color: ' + key);
                    colors[key] = value;
                }
                const layout = {};
                for (const key of Object.keys(this.layout)) {
                    const raw = read(key);
                    if (raw === null || raw === undefined || raw === '' || !Number.isFinite(Number(raw))) throw Error('Missing theme setting: ' + key);
                    layout[key] = Number(raw);
                }
                const preset = Number(read('bw-color-preset'));
                this.selected = this.palettes.some(p => p.id === preset) ? preset : 0;
                this.custom = colors; this.layout = layout; this.loadedId = id;
            } catch (e) { if (generation === this.loadGeneration) this.error = e.message; }
            finally { if (generation === this.loadGeneration) this.loading = false; }
        },
        editColor(key, value) {
            if (!/^#[0-9a-f]{6}$/i.test(value)) return;
            this.custom = { ...this.colors, [key]: value };
            this.selected = 0;
            this.saved = '';
        },
        async saveTheme() {
            if (!this.acl.can('theme.editor') || !this.themeId || this.loadedId !== this.themeId || this.loading || this.saving) return;
            const id = this.themeId;
            const values = JSON.parse(this.exportText);
            if (!this.themes.some(t => t.id === id)) return;
            if (!window.confirm('Apply this configuration to the selected theme? Assigned storefronts may be recompiled.')) return;
            this.saving = true; this.error = ''; this.saved = '';
            try {
                const config = await this.themeService.getConfiguration(id);
                const patch = {};
                for (const [key, value] of Object.entries(values)) {
                    if (!config.fields?.[key]) throw Error('Theme field unavailable: ' + key);
                    patch[key] = { value };
                }
                await this.themeService.updateTheme(id, { config: patch }, { reset: false, validate: true });
                this.saved = 'Configuration saved through Shopware. Verify the assigned storefront.';
            } catch (e) { this.error = e.response?.data?.errors?.[0]?.detail || e.message; }
            finally { this.saving = false; }
        },
        async analyze(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const generation = ++this.generation;
            this.error = '';
            this.busy = true;
            let bitmap;
            try {
                if (!['image/png', 'image/jpeg', 'image/webp'].includes(file.type) || file.size > 8 * 1024 * 1024) throw Error('Use PNG, JPEG or WebP up to 8 MiB.');
                bitmap = await createImageBitmap(file);
                if (bitmap.width * bitmap.height > 4000000) throw Error('Image exceeds 4 megapixels.');
                const canvas = document.createElement('canvas');
                canvas.width = Math.min(96, bitmap.width);
                canvas.height = Math.min(96, bitmap.height);
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                if (!ctx) throw Error('Canvas unavailable.');
                ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                const palette = suggestPalette(ctx.getImageData(0, 0, canvas.width, canvas.height).data);
                if (generation === this.generation) { this.custom = palette; this.selected = 0; }
            } catch (e) { if (generation === this.generation) this.error = e.message; }
            finally { bitmap?.close(); if (generation === this.generation) this.busy = false; }
        },
        download() {
            const url = URL.createObjectURL(new Blob([this.exportText], { type: 'application/json' }));
            const link = document.createElement('a');
            link.href = url; link.download = 'broworld-palette.json'; link.click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        },
    },
});

Shopware.Module.register('bw-theme-studio', {
    type: 'plugin',
    name: 'BroWorldThemeStudio',
    title: 'BroWorld Theme Studio',
    description: 'Preview and export theme palettes',
    color: '#174a85',
    icon: 'regular-palette',
    routes: { index: { component: 'bw-theme-studio-index', path: 'index', meta: { privilege: 'theme.viewer' } } },
    navigation: [{ label: 'BroWorld Theme Studio', path: 'bw.theme.studio.index', parent: 'sw-content', privilege: 'theme.viewer', position: 100 }],
});
