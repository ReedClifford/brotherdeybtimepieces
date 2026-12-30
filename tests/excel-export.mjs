import { offline } from './offline-fixtures.mjs';
import { chromium } from 'playwright-core';
import { unzipSync, strFromU8 } from 'fflate';
import fs from 'node:fs/promises';
import assert from 'node:assert/strict';

const browser = await chromium.launch({ channel: 'chrome' });
try {
    const p = await browser.newPage({ acceptDownloads: true, viewport: { width: 1366, height: 900 } });
    p.setDefaultTimeout(15000);
    const watch = { id: 1, brand: 'Seiko', model: 'GMT', reference: '000123', condition: 'New', price: '18000', cost: '12000', stock: 2, photo: 'grid0', listing_type: 'in_stock' };
    const orders = [
        { id: 1, item: 'Seiko GMT', watch_id: 1, code: 'BD-SALE1', sold: '2026-12-12', ordered: '2026-12-12', serial_number: '000012-A', status: 'Paid', price: 18000, cost: 12000, balance: 0, deposit: 0, direct_sale: true },
        { id: 2, item: 'Seiko GMT', watch_id: 1, code: 'BD-SALE2', sold: '2026-11-12', ordered: '2026-11-12', status: 'Paid', price: 20000, cost: 14000, balance: 0, deposit: 0, direct_sale: true },
        { id: 3, item: 'Citizen', watch_id: 2, code: 'BD-CANCELLED', ordered: '2026-12-07', status: 'Cancelled', price: 8000, cost: 5000, balance: 8000, deposit: 1000, refund_amount: 700, retained_amount: 300, cancellation_reason: 'Customer cancelled' },
        { id: 4, item: 'Citizen', watch_id: 2, code: 'BD-PENDING', ordered: '2026-12-18', status: 'Pending', price: 8000, cost: 5000, balance: 8000, deposit: 0 },
    ];
    const fixture = { permissions:{dashboard:true}, watches: [watch, { ...watch, id: 2, brand: 'Citizen', model: 'Tsuyosa', listing_type: 'preorder', stock: 6, cost: 5000 }, { ...watch,id: 3, model: 'Sold out',stock:0 }], orders, expenses: [{ id: 1, date: '2026-12-15', amount: '1000', description: '=No formula injection' }, { id: 2, date: '2026-11-15', amount: 750, description: 'Shipping' }], posts: [] };
    await offline(p);
    const base = 'http://127.0.0.1:8010';
    await p.route(/\/records$/, r=>r.fulfill({json:fixture}));
    await p.goto(base + '/deployed12292026');
    await p.getByRole('button', {name:'Export to Excel'}).waitFor();
    async function download() {
        const waiting = p.waitForEvent('download');
        await p.getByRole('button',{name:'Export to Excel'}).click();
        const d = await waiting;
        assert.equal(d.suggestedFilename(), 'Brother-Deyb.xlsx');
        const archive = unzipSync(new Uint8Array(await fs.readFile(await d.path())));
        const xml = Object.fromEntries(Object.entries(archive).filter(([k]) => k.endsWith('.xml')).map(([k,v])=>[k,strFromU8(v)]));
        return p.evaluate(files => {
            const parse = k => new DOMParser().parseFromString(files[k], 'application/xml');
            const entries = [...parse('xl/workbook.xml').getElementsByTagName('sheet')];
            const ss = files['xl/sharedStrings.xml'] ? [...parse('xl/sharedStrings.xml').getElementsByTagName('si')].map(s=>s.textContent) : [];
            return Object.fromEntries(entries.map((s,i)=>{
                const doc = parse(`xl/worksheets/sheet${i+1}.xml`);
                const cells = Object.fromEntries([...doc.getElementsByTagName('c')].map(c=>{
                    const value=c.getElementsByTagName('v')[0]?.textContent;
                    const type=c.getAttribute('t');
                    return [c.getAttribute('r'), { value: type === 's' ? ss[Number(value)] : type === 'inlineStr' ? c.getElementsByTagName('is')[0]?.textContent : type === 'str' ? value : value === undefined ? '' : Number(value), formula:c.getElementsByTagName('f')[0]?.textContent ?? null, type }];
                }));
                return [s.getAttribute('name'), cells];
            }));
        }, xml);
    }
    await p.getByLabel('Financial reporting period').selectOption('2026-12');
    const december = await download();
    assert.deepEqual(Object.keys(december),['Inventory','Profit','Expenses','Pre-order listings','Best sellers','Settlements']);
    const inv = december.Inventory, profit = december.Profit, exp = december.Expenses;
    assert.equal(inv.A4.value, 'Seiko GMT');
    assert.equal(inv.B4.value, '000123');
    assert.equal(inv.G4.value, 24000);
    assert.equal(inv.G4.formula, 'D4*E4');
    assert.equal(inv.D6.value, 2);
    assert.equal(inv.G6.value, 24000);
    assert.equal(december['Pre-order listings'].D4.value,6);
    assert.equal(profit.B4.value,18000);
    assert.equal(profit.B5.value,12000);
    assert.equal(profit.B6.value,6000);
    assert.equal(profit.B7.value,1000);
    assert.equal(profit.B7.formula,'Expenses!C5');
    assert.equal(profit.B8.value,5000);
    assert.equal(profit.B8.formula,'B6-B7');
    assert.equal(profit.G12.value,'000012-A');
    assert.equal(exp.A4.value,'=No formula injection');
    assert.equal(exp.A4.formula,null);
    assert.equal(exp.C5.value,1000);
    assert.equal(december.Settlements.B4.value,700);
    assert.ok(!JSON.stringify(profit).includes('BD-CANCELLED'));
    assert.ok(!JSON.stringify(profit).includes('BD-PENDING'));
    await p.getByLabel('Financial reporting period').selectOption('');
    const all = await download();
    assert.equal(all.Profit.B4.value,38000);
    assert.equal(all.Profit.B8.value,10250);
    assert.equal(all.Profit.B7.formula,'Expenses!C6');
    assert.equal(all.Expenses.C6.value,1750);
    assert.equal(all.Inventory.G6.value,24000);

    orders.push({ id: 5, item: 'Supplier-direct watch', watch_id: null, code: 'BD-DIRECT', sold: '2026-12-20', ordered: '2026-12-20', status: 'Paid', direct_sale: true, cost: 5000, price: 8500, sale_reference: 'ABC01', balance: 0 });
    await p.reload();
    await p.getByRole('button',{name:'Export to Excel'}).waitFor();
    const withDirect = await download();
    assert.equal(withDirect.Profit.B4.value,46500);
    assert.equal(withDirect.Profit.B8.value,13750);
    assert.equal(withDirect.Profit.H14.value,'Supplier-direct');
    assert.equal(withDirect.Profit.I14.value,'ABC01');
    assert.equal(withDirect.Inventory.G6.value,24000);

    // Empty data still produces the three requested tabs with valid zero totals.
    await p.route(/\/records$/, r=>r.fulfill({json:{watches:[],orders:[],expenses:[],posts:[],permissions:{dashboard:true}}}));
    await p.reload();
    await p.getByRole('button',{name:'Export to Excel'}).waitFor();
    const empty = await download();
    assert.deepEqual(Object.keys(empty),['Inventory','Profit','Expenses']);
    assert.equal(empty.Profit.B8.value,0);
    assert.equal(empty.Expenses.C4.value,0);
    assert.equal(empty.Inventory.G4.value,0);
    console.log('PASS three core worksheets, supplemental sheets, period filtering, formulas, typed values, stock valuation, empty exports and actual browser download');
} finally { await browser.close(); }
