import { offline } from './offline-fixtures.mjs';
import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';

const browser = await chromium.launch({ channel: 'chrome' });
try {
    const p = await browser.newPage({ viewport: { width: 1366, height: 900 } });
    p.setDefaultTimeout(10000);
    const base = 'http://127.0.0.1:8010';
    const errors = [];
    p.on('pageerror', e => errors.push(String(e)));
    const watches = [{ id: 1, brand: 'Seiko', model: 'GMT', listing_type: 'in_stock', stock: 2, cost: 12000, price: 18000, photo: 'grid0', version: 1 }];
    const orders = [];
    const field = (body, key) => body.match(new RegExp('name="' + key + '"\\r\\n\\r\\n([^\\r\\n]*)'))?.[1] ?? '';
    const dataFrom = body => ({
        item: field(body, 'item'), sale_reference: field(body, 'sale_reference'),
        serial_number: field(body, 'serial_number'), customer: field(body, 'customer'),
        contact: field(body, 'contact'), cost: Number(field(body, 'cost')), price: Number(field(body, 'price')),
        sold: field(body, 'sold'), expires: field(body, 'expires'),
    });
    await offline(p);
    await p.route(base + '/records', r => r.fulfill({ json: { watches, orders, expenses: [], posts: [], permissions: { dashboard: true } } }));
    await p.route(base + '/sales/supplier', async r => {
        const body = r.request().postData() || '';
        assert.ok(field(body, 'request_key'));
        assert.equal(field(body, 'watch_id'), '');
        const o = { ...dataFrom(body), id: 1, watch_id: null, code: 'BD-SUPPLIER', status: 'Paid', direct_sale: true, balance: 0, sale_version: 1 };
        o.ordered = o.sold;
        o.expires ||= '2027-12-31';
        o.payments = [{ kind: 'Full payment', amount: o.price, paid_on: o.sold }];
        orders.push(o);
        return r.fulfill({ json: { code: o.code } });
    });
    await p.route(base + '/sales/1/edit', async r => {
        const body = r.request().postData() || '';
        assert.equal(field(body, 'expected_version'), '1');
        const changes = dataFrom(body);
        Object.assign(orders[0], changes, { sale_version: 2, payments: [{ kind: 'Full payment', amount: changes.price, paid_on: changes.sold }] });
        return r.fulfill({ json: { ok: true } });
    });
    await p.goto(base + '/deployed12292026');
    await p.locator('aside').getByText('Sales & expenses', { exact: true }).click();
    await p.getByRole('button', { name: 'Add sale', exact: true }).click();
    const dialog = p.getByRole('dialog', { name: 'Record supplier-direct sale' });
    await dialog.getByLabel('Watch brand and model').fill('Seiko Speedtimer');
    await dialog.getByLabel('Reference (optional)').fill('SSC911');
    await dialog.getByLabel('Unit cost').fill('20000');
    await dialog.getByLabel('Selling price').fill('27000');
    await dialog.getByLabel('Customer name').fill('Direct client');
    for (const width of [1366, 390, 320]) {
        await p.setViewportSize({ width, height: 844 });
        assert.ok(await dialog.evaluate(e => e.scrollWidth <= e.clientWidth + 1), 'Sale modal overflows at ' + width);
    }
    await dialog.getByRole('button', { name: 'Record sale', exact: true }).click();
    const row = p.locator('.orderRow').filter({ hasText: 'Seiko Speedtimer' });
    await row.getByText('Supplier-direct', { exact: true }).waitFor();
    await p.setViewportSize({ width: 1366, height: 900 });
    await row.getByRole('button', { name: 'Edit sale' }).click();
    const editor = p.getByRole('dialog', { name: 'Edit recorded sale' });
    assert.equal(await editor.getByLabel('Selling price').inputValue(), '27000');
    assert.equal(await editor.getByLabel('Reference (optional)').inputValue(), 'SSC911');
    await editor.getByLabel('Selling price').fill('29000');
    await editor.getByLabel('Customer name').fill('Corrected client');
    await editor.getByRole('button', { name: 'Save sale changes' }).click();
    await row.getByText('Corrected client', { exact: false }).waitFor();
    assert.match(await row.innerText(), /29,000/);
    assert.match(await row.innerText(), /9,000/);
    assert.equal(watches[0].stock, 2);
    await p.locator('aside').getByText('Warranty', { exact: true }).click();
    await p.locator('.orderRow').filter({ hasText: 'Seiko Speedtimer' }).getByText('BD-SUPPLIER', { exact: true }).waitFor();
    assert.deepEqual(errors, []);
    console.log('PASS supplier-direct create, edit, profit, unchanged inventory, warranty, and responsive sale form');
} finally { await browser.close(); }
