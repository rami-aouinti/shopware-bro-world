import template from './studio.html.twig';
import './studio.scss';
import palettes from './palettes.json';
import { suggestPalette } from './palette.js';

Shopware.Component.register('bw-theme-studio-index', {
    template,
    data() { return { palettes, selected: 1, custom: null, error: '', busy: false, generation: 0 }; },
    computed: {
        colors() { return this.selected === 0 && this.custom ? this.custom : this.palettes.find(p => p.id === this.selected)?.colors || this.palettes[0].colors; },
        exportText() { return JSON.stringify({ 'bw-color-preset': this.selected, ...this.colors }, null, 2); },
    },
    beforeUnmount() { this.generation++; },
    methods: {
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
    routes: { index: { component: 'bw-theme-studio-index', path: 'index' } },
    navigation: [{ label: 'BroWorld Theme Studio', path: 'bw.theme.studio.index', parent: 'sw-content', position: 100 }],
});
