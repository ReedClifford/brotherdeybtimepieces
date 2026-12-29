import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { offline } from './offline-fixtures.mjs';

const browser = await chromium.launch({channel:'chrome'});
try {
    const p = await browser.newPage({viewport:{width:1366,height:900}});
    p.setDefaultTimeout(7000);
    await offline(p);
    const root = 'http://127.0.0.1:8010';
    let signedIn = false, dashboard = false;
    const fixture = {watches:[],orders:[],expenses:[],posts:[]};
    await p.route(root+'/records', r => signedIn
        ? r.fulfill({json:{...fixture,permissions:{dashboard}}})
        : r.fulfill({status:401,json:{message:'Unauthenticated.'}}));
    await p.route(root+'/login', r => {
        const body = r.request().postData();
        assert.match(body, /staff@store.local/);
        assert.match(body, /test-password-only/);
        signedIn = true;
        return r.fulfill({json:{ok:true}});
    });
    await p.goto(root+'/deployed12292026');
    await p.getByLabel('Email',{exact:true}).fill('staff@store.local');
    await p.getByLabel('Password',{exact:true}).fill('test-password-only');
    await p.getByRole('button',{name:'Sign in',exact:true}).click();
    await p.locator('.workspaceHead h2').getByText('Inventory',{exact:true}).waitFor();
    assert.equal(await p.locator('aside').getByText('Dashboard',{exact:true}).count(),0);
    assert.equal(await p.getByRole('button',{name:'Export to Excel'}).count(),0);
    for (const tab of ['Pre-order listings','Pre-orders','Sales & expenses','Warranty','Sold Gallery','Inventory']) {
        await p.locator('aside').getByText(tab,{exact:true}).click();
        await p.locator('.workspaceHead h2').getByText(tab,{exact:true}).waitFor();
    }
    await p.reload();
    await p.locator('.workspaceHead h2').getByText('Inventory',{exact:true}).waitFor();
    assert.equal(await p.locator('.overview').count(),0);
    dashboard = true;
    await p.reload();
    await p.locator('.workspaceHead h2').getByText('Dashboard',{exact:true}).waitFor();
    assert.equal(await p.getByRole('button',{name:'Export to Excel'}).count(),1);
    console.log('PASS separate staff sign-in, allowed sections, role-aware landing page, hidden dashboard and export, admin dashboard preserved');
} finally { await browser.close(); }
