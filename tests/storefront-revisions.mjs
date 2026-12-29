import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { offline } from './offline-fixtures.mjs';

const browser = await chromium.launch({channel:'chrome'});
try {
    const context = await browser.newContext({viewport:{width:390,height:844}, reducedMotion:'reduce'});
    const p = await context.newPage();
    p.setDefaultTimeout(7000);
    const root = 'http://127.0.0.1:8010';
    const common = {brand:'Seiko',details:'40 mm',photo:'grid0',gallery:'[]',stock:1,cost:7000};
    const watches = [
        {...common,id:1,model:'Limited Japan',price:12000,previous_price:15000,limited_edition:1,listing_type:'preorder'},
        {...common,id:2,model:'Standard Japan',price:16000,previous_price:14000,limited_edition:0,listing_type:'in_stock'},
        {...common,id:3,model:'Discontinued Classic',price:13000,limited_edition:0,discontinued_model:1,listing_type:'in_stock'}
    ];
    const posts = [
        {id:1,title:'Facebook sale',caption:'Customer story',date:'2026-12-29',photo:'sequence/001.jpg',gallery:'[]',published:1,facebook_url:'https://www.facebook.com/example/posts/123'},
        {id:2,title:'Local sale',caption:'Another customer story',date:'2026-12-28',photo:'sequence/002.jpg',gallery:'[]',published:1,facebook_url:null},
    ];
    await offline(p,{catalog:watches,posts,records:{watches,orders:[],expenses:[],posts}});
    await p.route(root+'/warranty',r=>r.fulfill({json:{item:'Seiko Limited Japan',customer:'Sample Buyer',coverage:'active',start:'2026-12-29',end:'2027-12-29',today:'2026-12-29'}}));
    let submitted;
    await p.route(root+'/order',r=>{submitted=r.request().postDataJSON();return r.fulfill({json:{code:'BD-1234567890123456'}})});
    await context.route('https://www.facebook.com/**',r=>r.fulfill({body:'Mock Facebook destination'}));
    await p.goto(root+'/#collection');
    await p.locator('.catalogCard').first().waitFor();
    assert.equal(await p.locator('.catalogCard').count(),3);
    await p.getByRole('button',{name:'Filters',exact:true}).click();
    await p.getByLabel('Availability',{exact:true}).selectOption('preorder');
    await p.getByLabel('Edition',{exact:true}).selectOption('limited');
    assert.equal(await p.locator('.catalogCard').count(),1);
    assert.match(await p.locator('.catalogCard del').innerText(),/15,000/);
    assert.match(await p.locator('.catalogCard .watchPrice strong').innerText(),/12,000/);
    await p.getByLabel('Availability',{exact:true}).selectOption('');
    await p.getByLabel('Edition',{exact:true}).selectOption('discontinued');
    assert.equal(await p.locator('.catalogCard').count(),1);
    assert.match(await p.locator('.catalogCard .catalogEdition').innerText(),/Discontinued Model/);
    await p.getByRole('button',{name:'Reset',exact:true}).click();
    assert.equal(await p.locator('.catalogCard').count(),3);
    assert.match(await p.locator('.catalogCard').nth(1).innerText(),/Price increased/);
    assert.equal(await p.locator('.storebar .approvedLogo').getAttribute('src'),'/bd-logo-new.png');
    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
    await p.locator('.catalogCard').first().getByRole('link').click();
    await p.locator('.summary .watchPrice del').waitFor();
    assert.match(await p.locator('#inquiry').inputValue(),/I'm interested in/);
    await p.getByRole('button',{name:'Request pre-order'}).click();
    await p.getByPlaceholder('Full name').fill('Sample Buyer');
    await p.getByRole('checkbox').check();
    assert.ok(await p.locator('dialog form').evaluate(f=>f.checkValidity()));
    await p.locator('dialog form button.pill').click();
    await p.locator('.tracking a').waitFor();
    assert.ok(!submitted.contact);
    await p.goto(root+'/#transactions');
    const link=p.locator('.highlights a').first();
    await link.waitFor();
    assert.equal(await link.getAttribute('href'),posts[0].facebook_url);
    const popupEvent=p.waitForEvent('popup');
    await link.click();
    const popup=await popupEvent;
    await popup.waitForLoadState();
    assert.equal(popup.url(),posts[0].facebook_url);
    await popup.close();
    await p.locator('.highlights button').first().click();
    await p.locator('dialog.story[open]').waitFor();
    await p.getByRole('button',{name:'Close',exact:true}).click();
    await p.locator('#warranty-code').fill('BD-1234567890123456');
    await p.getByRole('button',{name:'Check warranty'}).click();
    await p.getByText('Sample Buyer',{exact:true}).waitFor();
    await p.getByText('Discover watches worth owning and collecting, with confidence in every transaction.').waitFor();
    await p.setViewportSize({width:1366,height:900});
    await p.goto(root);
    await p.locator('.storebar .approvedLogo').waitFor();
    await p.screenshot({path:'storage/qa-audit/revisions-home.png'});
    await p.goto(root+'/deployed12292026');
    await p.locator('aside').getByText('Sold Gallery',{exact:true}).click();
    await p.getByRole('button',{name:'Edit post'}).first().click();
    assert.equal(await p.getByLabel('Facebook post link (optional)').inputValue(),posts[0].facebook_url);
    await p.getByLabel('Facebook post link (optional)').fill('');
    assert.ok(await p.getByLabel('Facebook post link (optional)').evaluate(el=>el.checkValidity()));
    await p.getByRole('button',{name:'Close',exact:true}).click();
    await p.locator('aside').getByText('Inventory',{exact:true}).click();
    await p.getByRole('button',{name:'Add watch',exact:true}).click();
    assert.equal(await p.getByLabel('Edition',{exact:true}).inputValue(),'standard');
    await p.getByLabel('Edition',{exact:true}).selectOption({label:'Discontinued Model'});
    assert.equal(await p.getByLabel('Edition',{exact:true}).inputValue(),'discontinued');
    await p.getByRole('button',{name:'Close',exact:true}).click();
    await p.locator('.stockRecord').filter({hasText:'Discontinued Classic'}).getByRole('button',{name:'Edit',exact:true}).click();
    assert.equal(await p.getByLabel('Edition',{exact:true}).inputValue(),'discontinued');
    await p.getByLabel('Edition',{exact:true}).selectOption({label:'Limited Edition'});
    await p.getByRole('button',{name:'Close',exact:true}).click();
    console.log('PASS storefront revisions: filters, price changes, optional contact, Facebook links, warranty, English message, logo and About copy');
} finally { await browser.close(); }
