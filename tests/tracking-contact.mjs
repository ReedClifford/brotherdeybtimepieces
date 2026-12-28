import { offline } from './offline-fixtures.mjs';
import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';

const browser = await chromium.launch({ channel: 'chrome' });
try {
    const context = await browser.newContext({
        permissions: ['clipboard-read', 'clipboard-write'],
        viewport: { width: 390, height: 844 },
    });
    const p = await context.newPage();
    p.setDefaultTimeout(6000);
    const base = 'http://127.0.0.1:8010';
    const messenger = 'https://m.me/BrotherDeybTimepiece';
    const records = {
        'BD-TEST1': { code: 'BD-TEST1', item: 'Seiko 5 GMT & Diver SSK001', status: 'Pending' },
        'BD-TEST2': { code: 'BD-TEST2', item: 'Tissot PRX', status: 'Paid', fulfillment_status: 'Ready' },
        'BD-TEST3': { code: 'BD-TEST3', item: 'Citizen Tsuyosa', status: 'Cancelled' },
        'BD-TEST4': { code: 'BD-TEST4', item: 'Orient Bambino', status: 'Processing' },
        'BD-TEST5': { code: 'BD-TEST5', item: 'Seiko Presage', status: 'Paid', fulfillment_status: 'Handed over' },
    };
    await offline(p);
    await p.route(base + '/preorder-status', r => {
        const order = records[r.request().postDataJSON().code];
        return r.fulfill({ json: { customer: 'Private Customer', contact: 'private@example.invalid', ordered: '2026-12-28', price: 18000, balance: 18000, deposit: 0, photo: 'grid0', payments: [], ...order } });
    });
    await context.route('https://m.me/**', r => r.fulfill({ body: 'Mock Messenger destination' }));
    await p.goto(base + '/track#BD-TEST1');
    const link = p.getByRole('link', { name: 'Contact Brother Deyb' });
    await link.waitFor();
    const getMessage = async () => {
        const url = new URL(await link.getAttribute('href'));
        assert.equal(url.origin + url.pathname, messenger);
        const msg = url.searchParams.get('text');
        assert.ok(!msg.includes('Private Customer'));
        assert.ok(!msg.includes('private@example.invalid'));
        return msg;
    };
    const msg = await getMessage();
    assert.match(msg, /payment instructions/);
    assert.match(msg, /Seiko 5 GMT & Diver SSK001/);
    assert.match(msg, /Tracking code: BD-TEST1/);
    assert.match(await link.getAttribute('rel'), /noreferrer/);
    const pop = p.waitForEvent('popup');
    await link.click();
    const tab = await pop;
    assert.equal(new URL(tab.url()).searchParams.get('text'), msg);
    await tab.close();
    await p.getByText('Message copied.', { exact: false }).waitFor();
    assert.equal((await p.evaluate(() => navigator.clipboard.readText())).replace(/\r\n/g, '\n'), msg);

    for (const [code, pattern] of [['BD-TEST2', /coordinate the handover/], ['BD-TEST3', /cancelled pre-order/], ['BD-TEST4', /follow up/], ['BD-TEST5', /completed pre-order/]]) {
        await p.goto(base + '/track#' + code);
        await p.getByText(records[code].item, { exact: true }).waitFor();
        const current = await getMessage();
        assert.match(current, pattern);
        assert.ok(current.includes('Tracking code: ' + code));
        assert.ok(current.includes(records[code].item));
        assert.ok(!current.includes('BD-TEST1'));
    }

    // A denied clipboard must still leave the customer a selectable message.
    await p.evaluate(() => Object.defineProperty(navigator, 'clipboard', {
        configurable: true, value: { writeText: async () => { throw new Error('Blocked'); } },
    }));
    const fallbackPop = p.waitForEvent('popup');
    await link.click();
    await (await fallbackPop).close();
    const draft = p.getByLabel('Prepared Messenger message');
    await draft.waitFor();
    assert.equal(await draft.inputValue(), await getMessage());
    for (const width of [320, 390, 768, 1366]) {
        await p.setViewportSize({ width, height: 844 });
        assert.ok(await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `Tracking layout overflow at ${width}`);
    }
    console.log('PASS tracking Messenger draft, order-specific content, clipboard fallback, status changes and responsive layout');
} finally {
    await browser.close();
}
