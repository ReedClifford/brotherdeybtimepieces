import {offline} from './offline-fixtures.mjs';
import { chromium } from "playwright-core";
import assert from "node:assert/strict";
const b = await chromium.launch({ channel: "chrome" });
try {
    const p = await b.newPage();
    p.setDefaultTimeout(6000);
await offline(p);
    const base = "http://127.0.0.1:8010";
    await p.goto(base);
    await p.waitForSelector("article");
    for (const width of [1366, 390]) {
        await p.setViewportSize({ width, height: 844 });
        for (const [label, id] of [
            ["Watches", "collection"],
            ["Transactions", "transactions"],
            ["Warranty checker", "warranty"],
            ["About", "about"],
        ]) {
            await p.evaluate(() => scrollTo({ top: 0, behavior: "instant" }));
            if (width < 768)
                await p.getByLabel("Menu", { exact: true }).click();
            await p.locator("nav").getByText(label, { exact: true }).click();
            await p.waitForFunction(() => scrollY > 10);
            const mid = await p.evaluate(() => scrollY);
            await p.waitForFunction(
                (id) => document.activeElement.id === id,
                id,
            );
            const end = await p.evaluate(
                (id) => [
                    scrollY,
                    document.getElementById(id).getBoundingClientRect().top,
                    document.documentElement.scrollHeight - innerHeight,
                ],
                id,
            );
            assert.ok(
                mid < end[0] &&
                    (Math.abs(end[1] - (width < 761 ? 66 : 80)) < 2 ||
                        Math.abs(end[0] - end[2]) < 2),
            );
            console.log(width, label, "OK");
        }
    }
    await p.evaluate(() => scrollTo({ top: 0, behavior: "instant" }));
    await p.getByText("Explore collection").click();
    await p.waitForFunction(() => scrollY > 120);
    await p.mouse.wheel(0, 40);
    await p.waitForTimeout(1150);
    assert.ok(
        await p.evaluate(
            () =>
                scrollY < document.querySelector("#collection").offsetTop - 100,
        ),
    );
    await p.goto(base + "/watches/1");
    await p.getByLabel("Search", { exact: true }).click();
    await p.waitForFunction(() => document.activeElement.id === "search");
    await p.emulateMedia({ reducedMotion: "reduce" });
    await p.evaluate(() => scrollTo({ top: 0, behavior: "instant" }));
    await p.getByText("Explore collection").click();
    await p.waitForFunction(
        () =>
            Math.abs(
                document.querySelector("#collection").getBoundingClientRect()
                    .top - 66,
            ) < 2,
    );
} finally {
    await b.close();
}
