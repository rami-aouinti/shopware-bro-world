import Plugin from 'src/plugin-system/plugin.class';
export default class CampaignPlacement extends Plugin {
    async init() {
        try {
            const response = await fetch(this.el.dataset.bwCampaignPlacement, { credentials: 'same-origin', cache: 'no-store', headers: {'X-Requested-With':'XMLHttpRequest'} });
            if (!response.ok) return;
            const data = await response.json();
            if (!data || !data.variant) return;
            const title = document.createElement('h2'); title.textContent = data.variant.headline;
            const description = document.createElement('p'); description.textContent = data.variant.description;
            this.el.append(title, description);
            if (data.variant.link && /^\/(?!\/)[a-zA-Z0-9/_-]*$/.test(data.variant.link)) {
                const link = document.createElement('a'); link.href = data.variant.link; link.textContent = data.variant.headline; link.className = 'btn btn-primary'; this.el.append(link);
            }
            const list = document.createElement('ul');
            for (const product of data.products || []) { const item = document.createElement('li'); item.textContent = product.name; list.append(item); }
            if (list.childNodes.length) this.el.append(list);
            this.el.hidden = false;
        } catch { /* campaign failure must not block storefront */ }
    }
}
