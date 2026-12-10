const hex = rgb => '#' + rgb.map(v => Math.round(v).toString(16).padStart(2, '0')).join('');
const luminance = rgb => rgb.map(v => { const s = v / 255; return s <= .04045 ? s / 12.92 : ((s + .055) / 1.055) ** 2.4; }).reduce((s,v,i) => s + v * [.2126,.7152,.0722][i], 0);
const darken = rgb => { while (1.05 / (.05 + luminance(rgb)) < 4.5) rgb = rgb.map(v => Math.floor(v * .9)); return rgb; };
export function suggestPalette(rgba) {
    const bins = new Map();
    for (let i=0; i+3<rgba.length; i+=4) {
        const [r,g,b,a] = [rgba[i],rgba[i+1],rgba[i+2],rgba[i+3]];
        if (a < 128 || Math.min(r,g,b)>238 || Math.max(r,g,b)<20) continue;
        const key = [r>>5,g>>5,b>>5].join(':');
        const bin = bins.get(key) || [0,0,0,0];
        bin[0]++; bin[1]+=r; bin[2]+=g; bin[3]+=b; bins.set(key,bin);
    }
    const colors = [...bins.values()].sort((a,b)=>b[0]-a[0]).slice(0,24).map(([n,r,g,b])=>[r,g,b].map(v=>Math.round(v/n)));
    const raw = colors[0] || [52,72,63];
    const secondary = colors.find(c=>Math.hypot(...c.map((v,i)=>v-raw[i]))>=90) || raw;
    const primary = darken(raw);
    const tint = w => hex(primary.map(v=>255*(1-w)+v*w));
    return {'sw-color-brand-primary':hex(primary),'bw-accent-color':hex(darken(secondary)),'bw-ink-color':'#17212b','bw-paper-color':tint(.04),'bw-hero-color':hex(primary),'bw-header-color':'#ffffff','bw-usp-background':tint(.12),'bw-usp-text-color':'#17212b','bw-footer-background':tint(.07),'bw-footer-text':'#17212b'};
}
