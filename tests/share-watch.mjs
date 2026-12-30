import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { offline } from './offline-fixtures.mjs';

const base='http://127.0.0.1:8010';
const browser=await chromium.launch({channel:'chrome'});
try {
    const context=await browser.newContext({permissions:['clipboard-read','clipboard-write'],viewport:{width:1366,height:900},reducedMotion:'reduce'});
    const p=await context.newPage();
    await p.addInitScript(()=>Object.defineProperty(navigator,'share',{value:undefined,configurable:true}));
    await offline(p);
    await p.goto(base+'/#collection');
    const cards=p.locator('.catalogCard');
    await cards.first().waitFor();
    assert.equal(await p.getByRole('button',{name:'Share watch',exact:true}).count(),4);
    await cards.nth(1).getByRole('button',{name:'Share watch'}).click();
    await p.getByText('Watch link copied',{exact:true}).waitFor();
    assert.equal(await p.evaluate(()=>navigator.clipboard.readText()),base+'/watches/2');
    assert.equal(new URL(p.url()).pathname,'/');
    await cards.nth(1).getByRole('button',{name:'Save watch'}).click();
    assert.equal(await cards.nth(1).getByRole('button',{name:'Save watch'}).getAttribute('aria-pressed'),'true');
    for(const width of [320,390,768,1366]) {
        await p.setViewportSize({width,height:844});
        assert.ok(await cards.first().evaluate(el=>{const availability=el.querySelector('.catalogAvailability').getBoundingClientRect(),actions=el.querySelector('.catalogCardActions').getBoundingClientRect();return availability.right<=actions.left && document.documentElement.scrollWidth<=innerWidth+1;}),'Actions overlap at '+width);
    }
    await p.goto(base+'/watches/3');
    await p.getByRole('button',{name:'Share watch'}).click();
    await p.getByText('Watch link copied',{exact:true}).waitFor();
    assert.equal(await p.evaluate(()=>navigator.clipboard.readText()),base+'/watches/3');
    await p.setViewportSize({width:320,height:844});
    assert.ok(await p.locator('.productInquiryBar').evaluate(el=>el.scrollWidth<=el.clientWidth&&document.documentElement.scrollWidth<=innerWidth+1));
    await context.close();

    const mobile=await browser.newContext({viewport:{width:390,height:844},isMobile:true,hasTouch:true,reducedMotion:'reduce'});
    const m=await mobile.newPage();
    await m.addInitScript(()=>{window.shared=[];Object.defineProperty(navigator,'share',{configurable:true,value:async data=>window.shared.push(data)});});
    await offline(m);
    await m.goto(base+'/#collection');
    await m.locator('.catalogCard').nth(2).getByRole('button',{name:'Share watch'}).tap();
    assert.deepEqual(await m.evaluate(()=>window.shared),[{title:'Cartier Santos de Cartier',url:base+'/watches/3'}]);
    assert.equal(new URL(m.url()).pathname,'/');
    await mobile.close();
    console.log('PASS per-watch direct URL, desktop clipboard, mobile native sharing, wishlist independence and responsive button layout');
} finally { await browser.close(); }
