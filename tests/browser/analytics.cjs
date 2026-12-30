/* Run against the isolated browser fixture server described in docs/analytics.md. */
const { chromium } = require('../../storage/framework/testing/browser/node_modules/playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');

(async () => {
    const browser = await chromium.launch({executablePath:process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',headless:true});
    const base = 'http://127.0.0.1:8765';
    const results = [];
    try {
        for (const viewport of [{width:1440,height:1000},{width:390,height:844}]) {
            const context = await browser.newContext({viewport,userAgent:'Mozilla/5.0 Chrome/131.0.0.0 Safari/537.36',geolocation:{latitude:28.6,longitude:77.2},permissions:['geolocation']});
            const page = await context.newPage();
            const errors=[]; const payloads=[];
            page.on('pageerror', error=>errors.push(error.message));
            page.on('request', req=>{if(req.url().endsWith('/api/analytics/events'))payloads.push(req.postDataJSON());});
            await page.goto(base,{waitUntil:'networkidle'});
            await page.locator('#rnr-consent').waitFor({state:'visible'});
            assert.equal(payloads.length,0,'No analytics before consent');
            await Promise.all([page.waitForResponse(r=>r.url().endsWith('/api/analytics/events')&&r.status()===204),page.locator('[data-rnr-consent="true"]').click()]);
            assert(payloads.some(p=>p.events.some(e=>e.name==='page_view')));
            await page.locator('#rnr-locate').click();
            await page.waitForFunction(()=>document.querySelector('#rnr-location-status').textContent.includes('configured')||document.querySelector('#rnr-location-status').textContent.includes('Nearest'));
            await page.locator('#rnr-city-select').selectOption('noida');
            await page.waitForURL('**/properties?city=noida');
            assert.equal(await page.locator('#propertiesResultsArea').count(),1);
            const horizontal = await page.evaluate(()=>document.documentElement.scrollWidth > innerWidth+1);
            assert.equal(horizontal,false,'No horizontal overflow');
            await page.locator('#propertiesFilterForm input[name="keyword"]').fill('zzzz-no-property-zzzz');
            await page.locator('[data-rnr-no-results]').waitFor();
            await page.locator('#rnr-privacy-settings').click();
            await page.locator('[data-rnr-consent="false"]').click();
            await page.waitForFunction(()=>JSON.parse(document.getElementById('rnr-analytics-config').textContent).consent===false);
            await page.waitForLoadState('networkidle');
            await page.locator('#rnrPageLoader').waitFor({state:'hidden'});
            assert.equal(await page.locator('#rnr-consent').isVisible(),false);
            assert(!JSON.stringify(payloads).includes('latitude'));
            assert.deepEqual(errors,[]);
            await page.screenshot({path:`storage/framework/testing/analytics-${viewport.width}.png`,fullPage:true});
            results.push({viewport,consent:true,manualCity:true,geolocationGrant:true,ajaxEmptyResults:true,noOverflow:true,errors});
            await context.close();
        }
        const context = await browser.newContext();
        const page=await context.newPage();
        await page.addInitScript(()=>Object.defineProperty(navigator,'geolocation',{value:{getCurrentPosition(_ok,fail){fail({code:1});}}}));
        await page.goto(base,{waitUntil:'networkidle'});
        await page.locator('[data-rnr-consent="false"]').click();
        await page.waitForLoadState('networkidle');
        await page.locator('#rnr-locate').click();
        await page.waitForFunction(()=>document.querySelector('#rnr-location-status').textContent.includes('manually'));
        results.push({geolocationDenied:true,siteAccessible:true});
        await context.close();
        fs.writeFileSync('storage/framework/testing/browser-results.json',JSON.stringify(results,null,2));
        console.log(JSON.stringify(results,null,2));
    } finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
