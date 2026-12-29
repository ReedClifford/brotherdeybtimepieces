import { chromium } from "playwright-core";
import fs from "node:fs";
const browser = await chromium.launch({ channel: "chrome", headless: true });
try {
    const p = await browser.newPage({
        viewport: { width: 1366, height: 880 },
        deviceScaleFactor: 0.6,
    });
    p.setDefaultTimeout(6000);
    p.on("pageerror", console.error);
    p.on("response", (r) => {
        if (r.status() > 399) console.log(r.status(), r.url());
    });
    await p.goto("http://127.0.0.1:8010/");
    await p.waitForSelector("article");
    await p.waitForTimeout(950);
    await p.screenshot({ path: "storage/desktop.png" });
    await p.setViewportSize({ width: 390, height: 844 });
    await p.screenshot({ path: "storage/mobile.png" });
    await p.getByText("Explore collection").click();
    await p.locator("article a").first().click();
    await p.getByText("Request pre-order").click();
    await p.getByPlaceholder("Full name").waitFor();
    await p.goto("http://127.0.0.1:8010/deployed12292026");
    await p
        .getByPlaceholder("Password")
        .fill(fs.readFileSync("storage/app/private/admin.txt", "utf8").trim());
    await p.getByText("Sign in", { exact: true }).click();
    const download = p.waitForEvent("download");
    await p.getByText("Export to Excel").click();
    await (await download).saveAs("storage/test.xlsx");
} finally {
    await browser.close();
}
