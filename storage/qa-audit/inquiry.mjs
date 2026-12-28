import {offline} from './offline.mjs';
import { chromium } from "playwright-core";
import assert from "node:assert/strict";
const browser = await chromium.launch({ channel: "chrome" });
try {
    const context = await browser.newContext({
        permissions: ["clipboard-write", "clipboard-read"],
        viewport: { width: 360, height: 800 },
    });
    const p = await context.newPage();
    p.setDefaultTimeout(6000);
await offline(p);
    const url = "https://m.me/BrotherDeybTimepiece";
    await context.route("https://m.me/**", (r) =>
        r.fulfill({ body: "Test destination" }),
    );
    await p.goto("http://127.0.0.1:8010/watches/1");
    const pop = p.waitForEvent("popup");
    await p.getByText("Chat on Messenger").click();
    const tab = await pop;
    const target=new URL(tab.url());
    assert.equal(target.origin+target.pathname,url);
    assert.equal(target.searchParams.get("text"),await p.locator("#inquiry").inputValue());
    await tab.close();
    await p.getByText(/Copied!/).waitFor();
    const msg = await p.evaluate(() => navigator.clipboard.readText());
    assert.ok(msg.includes(await p.locator(".summary h1").innerText()));
    assert.ok(msg.includes(await p.locator(".summary strong").first().innerText()));
    assert.ok(await p.evaluate(() => document.body.scrollWidth <= innerWidth));
    await p.getByText("Customize your Messenger inquiry").click(); await p.locator('#inquiry').fill('Hello & hi ₱100?');
    assert.equal(new URL(await p.getByText("Chat on Messenger").getAttribute("href")).searchParams.get("text"),'Hello & hi ₱100?');
    await p.getByText("Request pre-order").click();
    await p.getByPlaceholder("Full name").waitFor();
} finally {
    await browser.close();
}

