import template from './page.html.twig';
Shopware.Service('privileges').addPrivilegeMappingEntry({category:'permissions',parent:'marketing',key:'bw_campaign',roles:{viewer:{privileges:['bw_campaign:read'],dependencies:[]},editor:{privileges:['bw_campaign:update','sales_channel:read','customer_group:read','rule:read','promotion:read','product:read'],dependencies:['bw_campaign.viewer']},creator:{privileges:['bw_campaign:create'],dependencies:['bw_campaign.editor']},deleter:{privileges:['bw_campaign:delete'],dependencies:['bw_campaign.viewer']}}});
Shopware.Component.register('bw-campaign-page',{
 template,inject:['repositoryFactory','acl'],data(){return {items:[],entry:null,variants:[],products:[],error:'',busy:false,statistics:[]};},
 computed:{repository(){return this.repositoryFactory.create('bw_campaign');}},
 created(){this.load();this.loadStatistics();},
 methods:{
 async loadStatistics(){try{const client=Shopware.Application.getContainer('init').httpClient;const response=await client.get('/_action/bw-campaign/statistics',{headers:{Authorization:'Bearer '+Shopware.Service('loginService').getToken()}});this.statistics=response.data.rows||[];}catch(e){this.error=String(e.message||e);}},
 ctr(row){return Number(row.impressions)>0?(100*Number(row.clicks)/Number(row.impressions)).toFixed(2)+'%':'—';},
 async load(){this.error='';try{this.items=await this.repository.search(new Shopware.Data.Criteria(1,50),Shopware.Context.api);}catch(e){this.error=String(e.message||e);}},
 create(){this.entry=this.repository.create(Shopware.Context.api);Object.assign(this.entry,{name:'',placement:'homepage',active:false,priority:0,minimumStock:0,dailyCap:0,productIds:[],variants:[]});this.variants=[{key:'A',headline:'New collection',description:'',link:'/',weight:100}];this.products=[];},
 edit(item){this.entry=item;this.variants=JSON.parse(JSON.stringify(item.variants||[]));this.products=[...(item.productIds||[])];},
 addVariant(){if(this.variants.length<10)this.variants.push({key:'V'+Date.now(),headline:'',description:'',link:'/',weight:50});},
 addProduct(){if(this.products.length<12)this.products.push(null);},
 async save(){this.busy=true;this.error='';try{const variants=this.variants,products=this.products;if(!Array.isArray(variants)||!variants.length||variants.length>10||!Array.isArray(products)||products.length>12||!this.entry.salesChannelId||!this.entry.name||!(/^[a-zA-Z0-9_-]{1,64}$/).test(this.entry.placement))throw Error('Invalid campaign configuration');if(this.entry.startsAt&&this.entry.endsAt&&Date.parse(this.entry.startsAt)>=Date.parse(this.entry.endsAt))throw Error('Invalid date range');this.entry.variants=variants;this.entry.productIds=[...new Set(products.filter(Boolean))];await this.repository.save(this.entry,Shopware.Context.api);this.entry=null;await this.load();}catch(e){this.error=String(e.message||e);}finally{this.busy=false;}},
 async remove(item){if(!window.confirm('Delete campaign?'))return;try{await this.repository.delete(item.id,Shopware.Context.api);this.entry=null;await this.load();}catch(e){this.error=String(e.message||e);}}
 }});
Shopware.Module.register('bw-campaign',{type:'plugin',name:'BroWorld campaigns',title:'BroWorld campaigns',description:'Manage campaigns',color:'#557788',icon:'regular-megaphone',routes:{index:{component:'bw-campaign-page',path:'index',meta:{privilege:'bw_campaign.viewer'}}},navigation:[{label:'BroWorld campaigns',path:'bw.campaign.index',parent:'sw-marketing',privilege:'bw_campaign.viewer',position:100}]});
