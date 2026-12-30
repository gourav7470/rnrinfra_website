(() => {
    'use strict';
    if (window.rnrAnalytics) return;
    const cfg = JSON.parse(document.getElementById('rnr-analytics-config').textContent);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    let consent = cfg.enabled && cfg.consent === true;
    let started = false, gaOwned = false, queue = [], cityId = null, lastInteraction = Date.now();
    const storage = {
        get(key) { try { return localStorage.getItem(key); } catch { return null; } },
        set(key, value) { try { localStorage.setItem(key, value); } catch {} },
        remove(key) { try { localStorage.removeItem(key); } catch {} }
    };
    const api = (path, data, method = 'POST') => fetch(path, {method, credentials:'same-origin', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf}, body:JSON.stringify(data), keepalive:true});
    const uuid = () => crypto.randomUUID();
    const params = new URLSearchParams(location.search);
    const source = ['google','facebook','instagram','whatsapp','email','referral'].includes(params.get('utm_source')) ? params.get('utm_source') : (document.referrer && new URL(document.referrer).origin !== location.origin ? 'referral' : 'direct');
    const medium = ['organic','cpc','social','email','referral'].includes(params.get('utm_medium')) ? params.get('utm_medium') : 'other';
    const campaign = cfg.campaigns.includes(params.get('utm_campaign')) ? params.get('utm_campaign') : null;
    function track(name, propertyId = cfg.propertyId) {
        if (!consent || !crypto.randomUUID) return;
        queue.push({event_id:uuid(),name,page:cfg.page,property_id:propertyId,selected_city_id:cityId});
        if (queue.length > 100) queue.shift();
        // Only controlled event names and numeric record identifiers leave the site.
        if (gaOwned && window.gtag) window.gtag('event',name,{property_id:propertyId || undefined,page_location:location.origin + cfg.page,page_title:'RNR Infra',page_referrer:'',send_to:cfg.ga4});
    }
    async function flush() {
        if (!consent || !queue.length) return;
        const batch = queue.splice(0,20);
        try { const response = await api('/api/analytics/events',{events:batch,source,medium,campaign}); if (response.status >= 500) queue.unshift(...batch); } catch { queue.unshift(...batch); }
    }
    function script(id, src) {
        if (document.getElementById(id)) return;
        const s = document.createElement('script'); s.id=id;s.async=true;s.src=src;document.head.append(s);
    }
    function start() {
        if (!consent || started) return;
        started = true;
        if (/^G-[A-Z0-9]{4,20}$/.test(cfg.ga4) && !window.gtag && !document.querySelector('script[src*="googletagmanager.com"]')) {
            window.dataLayer = window.dataLayer || [];
            window.gtag = function(){window.dataLayer.push(arguments);};
            gaOwned = true;
            window.gtag('consent','default',{analytics_storage:'granted',ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied'});
            window.gtag('js',new Date());
            window.gtag('config',cfg.ga4,{send_page_view:false,allow_google_signals:false,allow_ad_personalization_signals:false,page_location:location.origin+cfg.page,page_referrer:'',page_title:'RNR Infra'});
            script('rnr-ga4','https://www.googletagmanager.com/gtag/js?id='+cfg.ga4);
        }
        // No recording on query-bearing pages; strict masking must also be configured in Clarity.
        if (/^[a-zA-Z0-9]{3,30}$/.test(cfg.clarity) && !location.search && !window.clarity) {
            document.body.setAttribute('data-clarity-mask','true');
            window.clarity = function(){(window.clarity.q=window.clarity.q||[]).push(arguments);};
            window.clarity('consentv2',{analytics_Storage:'granted',ad_Storage:'denied'});
            script('rnr-clarity','https://www.clarity.ms/tag/'+cfg.clarity);
        }
        track('page_view');
        if (cfg.propertyId) {
            track('property_view');
            let recent = []; try { recent=JSON.parse(storage.get('rnr-recent')||'[]'); } catch {}
            storage.set('rnr-recent',JSON.stringify([cfg.propertyId,...recent.filter(id=>id!==cfg.propertyId)].slice(0,12)));
        }
        if (location.pathname === '/properties') track('property_search');
        flush();
    }
    window.rnrAnalytics = {track,flush};
    document.addEventListener('rnr:lead-confirmed',e=>{
        if(!consent || !gaOwned || !e.detail?.event_id)return;
        window.gtag('event','generate_lead',{event_id:e.detail.event_id,page_location:location.origin+cfg.page,page_title:'RNR Infra',page_referrer:'',send_to:cfg.ga4});
    });
    document.getElementById('rnr-privacy-settings')?.addEventListener('click',()=>document.getElementById('rnr-consent').hidden=false);
    document.querySelectorAll('[data-rnr-consent]').forEach(button=>button.addEventListener('click',async()=>{
        const accepted=button.dataset.rnrConsent==='true';
        try {
            const res=await api('/api/analytics/consent',{accepted}); if(!res.ok)return;
            consent=accepted;queue=[];document.getElementById('rnr-consent').hidden=true;
            if(accepted)start(); else {
                window.gtag?.('consent','update',{analytics_storage:'denied',ad_storage:'denied'});
                window.clarity?.('consentv2',{analytics_Storage:'denied',ad_Storage:'denied'});
                storage.remove('rnr-city');storage.remove('rnr-recent');location.reload();
            }
        } catch {}
    }));
    document.getElementById('rnr-delete-data')?.addEventListener('click',async()=>{
        try{const res=await api('/api/analytics/data',{},'DELETE');if(res.ok){consent=false;queue=[];storage.remove('rnr-city');storage.remove('rnr-recent');location.reload();}}catch{}
    });
    document.addEventListener('click',e=>{
        lastInteraction=Date.now();
        const a=e.target.closest('a'); if(!a)return;
        const href=a.getAttribute('href')||'';
        if(/^https:\/\/(wa.me|api.whatsapp.com)\//.test(href)) track('whatsapp_click');
        else if(href.startsWith('tel:'))track('call_click');
        else if(href.startsWith('mailto:'))track('email_click');
        else if(/\.pdf(?:$|\?)/i.test(href))track('brochure_download');
        else if(/maps\.google|google\.com\/maps/.test(href))track('map_view');
        flush();
    });
    document.addEventListener('keydown',()=>lastInteraction=Date.now(),{passive:true});
    document.addEventListener('scroll',()=>lastInteraction=Date.now(),{passive:true});
    const begun=new WeakSet();
    document.addEventListener('focusin',e=>{const form=e.target.closest('form[action*="inquiries"]');if(form&&!begun.has(form)){begun.add(form);track('enquiry_start');}});
    document.addEventListener('rnr:filtered',e=>{track('property_search');if(e.detail?.empty)track('search_no_results');});
    document.addEventListener('change',e=>{if(e.target.name?.includes('price'))track('budget_filter');if(e.target.name==='category')track('property_type_filter');});
    setInterval(flush,5000);
    setInterval(()=>{if(consent&&!document.hidden&&Date.now()-lastInteraction<60000)api('/api/analytics/heartbeat',{page:cfg.page,property_id:cfg.propertyId}).catch(()=>{});},30000);
    document.addEventListener('visibilitychange',()=>{if(document.hidden)flush();});
    start();
    const sessionStore={
        get(key){try{return sessionStorage.getItem(key);}catch{return null;}},
        set(key,value){try{sessionStorage.setItem(key,value);}catch{}}
    };
    const topSlot=document.getElementById('rnrNearbyTopSlot');
    const bottomSlot=document.getElementById('rnrRecommendationsBottomSlot');
    let cities=[];
    let activeCitySlug=params.get('city')||(consent?storage.get('rnr-city'):null)||sessionStore.get('rnr-session-city')||'';
    let detectedMeta=null;

    function buildDiscoverySection(heading,properties,opts={}){
        const section=document.createElement('section');
        section.className='max-w-7xl mx-auto px-3.5 sm:px-4 '+(opts.isTop?'mb-12 sm:mb-14':'py-8');
        const hdr=document.createElement('div');
        hdr.className='flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-5';
        const hLeft=document.createElement('div');
        const pill=document.createElement('span');
        pill.className='text-xs font-bold uppercase tracking-widest text-rnr-teal block';
        pill.textContent=opts.kicker||'Personalized Discovery';
        const title=document.createElement('h2');
        title.className='text-2xl font-extrabold text-rnr-dark mt-0.5';
        title.textContent=heading;
        hLeft.append(pill,title);
        if(opts.subtitle){
            const sub=document.createElement('p');
            sub.className='text-xs sm:text-sm text-slate-500 mt-1';
            sub.textContent=opts.subtitle;
            hLeft.append(sub);
        }
        const exploreAll=document.createElement('a');
        exploreAll.href=opts.exploreUrl||'/properties';
        exploreAll.className='text-sm font-bold text-rnr-teal hover:underline shrink-0';
        exploreAll.textContent=opts.exploreLabel||'Explore All Locations →';
        hdr.append(hLeft,exploreAll);
        section.append(hdr);

        if(opts.showCityPills && Array.isArray(cities) && cities.length){
            const pillBar=document.createElement('div');
            pillBar.className='flex flex-wrap items-center gap-2 mb-5';
            const mkBtn=(label,slug,isGeo=false)=>{
                const btn=document.createElement('button');
                btn.type='button';
                const isSelected=!isGeo && ((slug||'')===(activeCitySlug||''));
                btn.className=isGeo
                    ?'px-3.5 py-1.5 rounded-full bg-cyan-50 text-rnr-teal border border-cyan-200 text-xs font-bold hover:bg-cyan-100 transition'
                    :(isSelected?'px-3.5 py-1.5 rounded-full bg-rnr-dark text-white text-xs font-bold shadow-sm transition':'px-3.5 py-1.5 rounded-full bg-white text-slate-600 border border-slate-200 hover:border-cyan-400 text-xs font-semibold transition');
                btn.textContent=label;
                btn.addEventListener('click',()=>{
                    if(isGeo){
                        if(typeof window._rnrDetectNearby==='function')window._rnrDetectNearby(true);
                        return;
                    }
                    activeCitySlug=slug;
                    detectedMeta=null;
                    if(slug)sessionStore.set('rnr-session-city',slug); else sessionStore.set('rnr-session-city','');
                    if(consent&&slug)storage.set('rnr-city',slug);
                    const sel=document.getElementById('rnr-city-select');
                    if(sel)sel.value=slug;
                    track('location_selected');
                    loadDiscoverySections(slug);
                });
                return btn;
            };
            pillBar.append(mkBtn('All Latest',''));
            for(const c of cities){pillBar.append(mkBtn(c.name,c.slug));}
            if(cfg.location)pillBar.append(mkBtn('📍 Use My Location','',true));
            section.append(pillBar);
        }

        const grid=document.createElement('div');
        grid.className='grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5';
        for(const p of properties){
            const card=document.createElement('article');
            card.className='rnr-card min-w-0 bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col shadow-sm';
            const imgWrap=document.createElement('a');
            imgWrap.href='/property/'+encodeURIComponent(p.slug);
            imgWrap.className='relative h-44 w-full overflow-hidden bg-slate-900 block';
            const img=document.createElement('img');
            img.src='/'+(p.featured_image||'uploads/properties/luxury_highrise_towers.webp').replace(/^\/+/,'');
            img.alt=p.title||'';
            img.loading='lazy';
            img.decoding='async';
            imgWrap.className='relative h-44 w-full overflow-hidden bg-slate-900 block';
            img.className='rnr-card-img w-full h-full object-cover';
            imgWrap.append(img);
            if(p.city&&p.city.name){
                const cityBadge=document.createElement('span');
                cityBadge.className='absolute top-2.5 left-2.5 bg-rnr-dark/90 text-white text-[11px] font-bold uppercase px-2.5 py-0.5 rounded';
                cityBadge.textContent=p.city.name;
                imgWrap.append(cityBadge);
            }
            if(opts.isTop){
                const newBadge=document.createElement('span');
                newBadge.className='absolute top-2.5 right-2.5 bg-cyan-600 text-white text-[10px] font-bold uppercase px-2 py-0.5 rounded';
                newBadge.textContent='Latest';
                imgWrap.append(newBadge);
            }
            const body=document.createElement('div');
            body.className='p-4 flex flex-col flex-1';
            const cardTitle=document.createElement('h3');
            cardTitle.className='font-bold text-base text-rnr-dark line-clamp-1 mb-1';
            cardTitle.textContent=p.title||'';
            const loc=document.createElement('p');
            loc.className='text-xs text-slate-500 line-clamp-1 mb-3';
            loc.textContent=p.locality||(p.city&&p.city.name)||'Prime Location';
            const footerRow=document.createElement('div');
            footerRow.className='flex items-center justify-between gap-2 pt-3 border-t border-slate-100 mt-auto';
            const price=document.createElement('span');
            price.className='font-extrabold text-sm text-rnr-teal';
            price.textContent=p.price_display||'On Request';
            const cta=document.createElement('a');
            cta.href='/property/'+encodeURIComponent(p.slug);
            cta.className='text-xs font-bold text-rnr-dark hover:text-cyan-600';
            cta.textContent='View Details →';
            footerRow.append(price,cta);
            body.append(cardTitle,loc,footerRow);
            card.append(imgWrap,body);
            grid.append(card);
        }
        section.append(grid);
        return section;
    }

    function loadDiscoverySections(cityOverride){
        if(!cfg.recommendations && !cfg.location)return;
        if(location.pathname!=='/' && !cfg.propertyId)return;
        const chosenCity=cityOverride!==undefined?cityOverride:activeCitySlug;
        const url=new URL(cfg.propertyId?'/api/properties/recommended':'/api/properties/collections',location.origin);
        if(cfg.propertyId)url.searchParams.set('property_id',cfg.propertyId);
        if(chosenCity)url.searchParams.set('city',chosenCity);
        if(consent&&!cfg.propertyId){try{JSON.parse(storage.get('rnr-recent')||'[]').forEach(id=>url.searchParams.append('recent[]',id));}catch{}}
        fetch(url,{headers:{Accept:'application/json'}}).then(r=>r.json()).then(result=>{
            const groups=cfg.propertyId?{'Similar Properties':result.data}:result;
            const mainEl=document.querySelector('main');
            if(!mainEl)return;
            if(topSlot)topSlot.innerHTML='';
            if(bottomSlot)bottomSlot.innerHTML='';
            for(const [heading,properties] of Object.entries(groups)){
                if(!Array.isArray(properties)||!properties.length)continue;
                if(heading==='Properties Near You' && topSlot && location.pathname==='/'){
                    const cityObj=cities.find(c=>c.slug===chosenCity);
                    const topHeading=cityObj?('Latest Properties Near You — '+cityObj.name):'Latest Properties Near You';
                    const subtitle=detectedMeta&&cityObj&&detectedMeta.slug===cityObj.slug
                        ?`Based on your current location (~${Math.round(detectedMeta.d)} km from ${cityObj.name}) • Sorted by newest launches first`
                        :(cityObj?`Newest active properties in ${cityObj.name}`:'Select your city or allow location to auto-highlight nearby properties');
                    topSlot.append(buildDiscoverySection(topHeading,properties,{
                        isTop:true,
                        kicker:'NEARBY LATEST PROPERTIES',
                        subtitle,
                        exploreUrl:chosenCity?'/properties?city='+encodeURIComponent(chosenCity):'/properties',
                        exploreLabel:cityObj?('View All in '+cityObj.name+' →'):'View All Properties →',
                        showCityPills:true
                    }));
                    continue;
                }
                if(!cfg.recommendations && location.pathname==='/')continue;
                if(location.pathname==='/' && (heading==='Recommended Properties'||heading==='Popular Properties in Your City'))continue;
                if(heading==='Properties in Your Selected City' && topSlot)continue;
                const target=bottomSlot||mainEl;
                target.append(buildDiscoverySection(heading,properties));
            }
        }).catch(()=>{});
    }

    function detectNearestCity(manualTrigger){
        const select=document.getElementById('rnr-city-select');
        const status=document.getElementById('rnr-location-status');
        if(!navigator.geolocation){
            if(manualTrigger&&status)status.textContent='Location is unavailable. Please select a city.';
            return;
        }
        if(manualTrigger&&status)status.textContent='Finding supported cities…';
        sessionStore.set('rnr-geo-asked','1');
        navigator.geolocation.getCurrentPosition(position=>{
            if(manualTrigger)track('location_permission_granted');
            const {latitude:lat,longitude:lng}=position.coords;
            const rad=v=>v*Math.PI/180;
            const nearby=cities.filter(c=>c.latitude!==null&&c.longitude!==null).map(c=>({...c,d:6371*Math.acos(Math.max(-1,Math.min(1,Math.sin(rad(lat))*Math.sin(rad(+c.latitude))+Math.cos(rad(lat))*Math.cos(rad(+c.latitude))*Math.cos(rad(+c.longitude-lng)))))})).sort((a,b)=>a.d-b.d);
            if(!nearby.length){
                if(manualTrigger&&status)status.textContent='Supported city coordinates are not yet configured. Please choose a city.';
                return;
            }
            const city=nearby[0];
            activeCitySlug=city.slug;
            detectedMeta=city;
            window._rnrDetectedCityName=city.name;
            sessionStore.set('rnr-session-city',city.slug);
            if(consent)storage.set('rnr-city',city.slug);
            cityId=city.id;
            if(select)select.value=city.slug;
            if(status){
                status.textContent=`Nearest supported city: ${city.name} (about ${Math.round(city.d)} km).`;
                const link=document.createElement('a');
                link.href='/properties?city='+encodeURIComponent(city.slug);
                link.textContent='Explore '+city.name;
                link.className='underline font-bold text-rnr-teal';
                status.append(' ',link);
            }
            track('location_selected');
            loadDiscoverySections(city.slug);
        },()=>{
            if(manualTrigger){
                track('location_permission_denied');
                if(status)status.textContent='Please choose a city manually. All properties remain available.';
            }
            if(!activeCitySlug) detectCityByIp();
        },{timeout:6000,maximumAge:300000,enableHighAccuracy:false});
    }
    window._rnrDetectNearby=detectNearestCity;

    function detectCityByIp(){
        if(activeCitySlug)return;
        fetch('/api/locations/detect-ip',{headers:{Accept:'application/json'}}).then(r=>r.ok?r.json():null).then(res=>{
            if(!res||!res.ok||!res.city||activeCitySlug)return;
            activeCitySlug=res.city.slug;
            cityId=res.city.id;
            window._rnrDetectedCityName=res.city.name;
            if(res.distance_km!==null&&res.distance_km!==undefined){
                detectedMeta={...res.city,d:res.distance_km};
            }
            sessionStore.set('rnr-session-city',res.city.slug);
            loadDiscoverySections(res.city.slug);
        }).catch(()=>{});
    }

    if(cfg.location){
        const select=document.getElementById('rnr-city-select'),status=document.getElementById('rnr-location-status');
        fetch('/api/locations/search',{headers:{Accept:'application/json'}}).then(r=>r.json()).then(data=>{
            if(!Array.isArray(data))return;
            cities=data;
            if(select){
                for(const city of cities){const option=document.createElement('option');option.value=city.slug;option.textContent=city.name;select.append(option);}
                select.value=activeCitySlug||'';
            }
            cityId=cities.find(c=>c.slug===(select?select.value:activeCitySlug))?.id||null;
            loadDiscoverySections(activeCitySlug);
            if(location.pathname==='/' && !params.get('city')){
                if(!activeCitySlug) detectCityByIp();
                if(navigator.geolocation){
                    const canAutoPrompt=!sessionStore.get('rnr-geo-asked');
                    if(navigator.permissions&&typeof navigator.permissions.query==='function'){
                        navigator.permissions.query({name:'geolocation'}).then(res=>{
                            if(res.state==='granted'||(res.state==='prompt'&&canAutoPrompt))detectNearestCity(false);
                        }).catch(()=>{if(canAutoPrompt)detectNearestCity(false);});
                    }else if(canAutoPrompt){
                        detectNearestCity(false);
                    }
                }
            }
        }).catch(()=>{if(status)status.textContent='Choose a city from the property search filters.';loadDiscoverySections(activeCitySlug);});
        select?.addEventListener('change',()=>{
            activeCitySlug=select.value;
            detectedMeta=null;
            cityId=cities.find(c=>c.slug===select.value)?.id||null;
            sessionStore.set('rnr-session-city',select.value||'');
            if(consent)storage.set('rnr-city',select.value);
            track('location_selected');flush();
            location.assign('/properties'+(select.value?'?city='+encodeURIComponent(select.value):''));
        });
        document.getElementById('rnr-locate')?.addEventListener('click',()=>detectNearestCity(true));
    }else if(cfg.recommendations && (location.pathname==='/' || cfg.propertyId)){
        loadDiscoverySections(activeCitySlug);
    }
})();
