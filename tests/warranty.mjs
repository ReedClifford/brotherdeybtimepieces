import {offline} from './offline-fixtures.mjs';
import { chromium } from "playwright-core";
import assert from "node:assert/strict";
const b = await chromium.launch({ channel: "chrome" });
try {
    const p = await b.newPage({ deviceScaleFactor: 0.65 });
    p.setDefaultTimeout(5500);
await offline(p);
    p.on("pageerror", console.error);
    const base = "http://127.0.0.1:8010";
    let coverage = "active";
    await p.route(base + "/warranty", (r) => {
        assert.equal(r.request().postDataJSON().code, "BD-1234567890123456");
        return r.fulfill({
            json: {
                coverage,
                item: "Seiko Presage",
                start: "2026-06-15",
                end: "2027-06-15",
                today: "2026-12-28",
            },
        });
    });
    for (const width of [1440, 390]) {
        await p.setViewportSize({ width, height: 844 });
        await p.goto(base);
        await p.waitForSelector("canvas[data-frame]");
        await p.waitForTimeout(920);
        await p.screenshot({ path: "storage/qa-audit/new/home-" + width + ".png" });
        if (width < 768) await p.getByRole("button",{name:"Menu",exact:true}).click();
        await p.locator("nav").getByText("Warranty checker",{exact:true}).click();
        await p.waitForFunction(() => document.activeElement.id === "warranty");
        await p.screenshot({ path: "storage/qa-audit/new/check-" + width + ".png" });
        const input = p.locator("#warranty-code");
        await input.fill("oops");
        await input.press("Enter");
        await p.locator("#code-error:not(:empty)").waitFor();
        for (coverage of ["active", "pending", "expired", "cancelled"]) {
            await input.fill(base + "/track#bd-1234567890123456");
            await input.press("Enter");
            await p.locator(".certificate." + coverage).waitFor();
            if (coverage === "active") {
                await p.waitForTimeout(310);
                await p.screenshot({
                    path: "storage/qa-audit/new/coverage-" + width + ".png",
                });
            }
            assert.ok(
                await p.evaluate(() => document.body.scrollWidth <= innerWidth),
            );
            await p.getByText("Check another watch").click();
        }
    }
} finally {
    await b.close();
}
