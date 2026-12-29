import {offline} from './offline-fixtures.mjs';
import { chromium } from "playwright-core";
import assert from "node:assert/strict";
const b = await chromium.launch({ channel: "chrome" });
try {
    const p = await b.newPage({
        viewport: { width: 1366, height: 920 },
        deviceScaleFactor: 0.65,
    });
    p.setDefaultTimeout(5000);
await offline(p);
    const watches = ["Seiko", "Omega", "Cartier"].map((brand, id) => ({
        brand,
        id,
        photo: "grid" + id,
        stock: 2,
        price: 10000,
        cost: 5000,
        model: "Classic",
    }));
    const orders = [0, 1, 2, 1, 0, 1, 2].map((watch_id, id) => ({
        id,
        watch_id,
        item: watches[watch_id].brand + " Classic",
        status: id === 6 ? "Pending" : "Paid",
        direct_sale: id % 2,
        sold: id === 6 ? null : id < 3 ? "2026-12-01" : "2026-11-01",
        price: 10000,
        cost: 5000,
        code: "BD-TEST" + id,
    }));
    await p.route(/\/records$/, (r) =>
        r.fulfill({ json: { watches, orders, expenses: [], posts: [], permissions:{dashboard:true} } }),
    );
    await p.goto("http://127.0.0.1:8010/deployed12292026");
    const top = p.locator(".modelRank").first();
    await top.waitFor();
    assert.match(await top.innerText(), /Omega Classic/);
    assert.match(await top.innerText(), /₱30,000/);
    assert.match(await top.innerText(), /₱15,000/);
    await p
        .locator(".bestsellers")
        .screenshot({ path: "storage/qa-audit/new/bestsellers.png" });
    await p.setViewportSize({ width: 390, height: 844 });
    await p.getByLabel("Best sellers period").selectOption("2026-11");
    assert.equal(await p.locator(".modelRank").count(), 2);
    assert.match(await top.innerText(), /₱20,000/);
    assert.ok(await p.evaluate(() => document.body.scrollWidth <= innerWidth));
    const file = p.waitForEvent("download");
    await p.getByText("Export to Excel").click();
    await (await file).saveAs("storage/qa-audit/new/ranking-test.xlsx");
} finally {
    await b.close();
}
