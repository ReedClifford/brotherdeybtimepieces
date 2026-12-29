import {offline} from './offline-fixtures.mjs';
import { chromium } from "playwright-core";
import assert from "node:assert/strict";
const browser = await chromium.launch({ channel: "chrome" });
try {
    const p = await browser.newPage({ viewport: { width: 390, height: 844 } });
    p.setDefaultTimeout(6000);
await offline(p);
    const base = "http://127.0.0.1:8010";
    const watch = {
        id: 1,
        brand: "Sample",
        model: "One",
        price: 10000,
        stock: 1,
        listing_type: "preorder",
        details: "40 mm",
        photo: "grid0",
        cost: 8000,
    };
    const order = {
        id: 1,
        item: "Sample One",
        code: "BD-SAMPLE",
        status: "Pending",
        ordered: "2026-12-01",
        deposit: 0,
        price: 10000,
    };
    const mock = (path, json) =>
        p.route(base + path, (r) => r.fulfill({ json }));
    await mock("/records", {
        permissions:{dashboard:true},
        orders: [
            {
                ...order,
                customer: "Juan Dela Cruz",
                dp_required: 1000,
                dp_percent: 10,
            },
            {
                ...order,
                id: 2,
                code: "BD-SAMPLE2",
                status: "Paid",
                balance: 0,
                customer: "Maria Santos",
                sold: "2026-12-02",
                cost: 8000,
            },
            {
                ...order,
                id: 3,
                code: "BD-SAMPLE3",
                customer: "Ben Reyes",
                status: "Processing", balance: 9000,
                deposit: 1000,
            },
        ],
        watches: [watch, {...watch,id:2,model:"On hand",listing_type:"in_stock"}],
        expenses: [],
        posts: [],
    });
    await mock("/invoice/2", {
        ...order,
        status: "Paid",
        sold: "2026-12-02",
        customer: "Maria Santos",
        expires: "2027-12-02",
        payments: [
            { paid_on: "2026-12-01", kind: "Downpayment", amount: 1000 },
            { paid_on: "2026-12-01", kind: "Installment", amount: 3000 },
            { paid_on: "2026-12-02", kind: "Final payment", amount: 6000 },
        ],
    });
    await mock("/catalog", [watch]);
    await mock("/order", { code: order.code });
    await mock("/preorder-status", {
        ...order,
        customer: "Juan Dela Cruz",
        photo: "grid0",
        dp_percent: 10,
        eta: "2027-01-15",
        dp_required: 1000,
    });
    await mock("/sell", { code: order.code });
    await p.goto(base + "/watches/1");
    await p.getByText("Request pre-order").click();
    await p.getByPlaceholder("Full name").fill("Sample");
    await p.getByLabel("Contact (optional)").fill("qa@example.invalid");
    assert.equal(
        await p.locator("dialog form").evaluate((el) => el.checkValidity()),
        false,
    );
    await p.getByRole("checkbox").check();
    await p.locator("dialog form button.pill").click();
    const link = await p.locator(".tracking a").getAttribute("href");
    assert.equal(link, base + "/track#BD-SAMPLE");
    await p.goto(link);
    await p.getByText("₱9,000").waitFor();
    await p.getByText("Juan Dela Cruz").waitFor();
    await p.locator('time[datetime="2027-01-15"]').waitFor();
    await p.getByText("₱1,000").waitFor();
    await p.waitForTimeout(500);
    await p.screenshot({ path: "storage/qa-audit/new/tracking-demo.png", fullPage: true });
    assert.ok(await p.evaluate(() => document.body.scrollWidth <= innerWidth));
    await p.goto(base + "/deployed12292026");
    const go = async (t) => {
        await p.locator(".mobileNav").click();
        await p.locator("aside").getByText(t).click();
    };
    await go("Inventory");
    await p.getByText("Add watch").click();
    await p.getByLabel("Unit cost").fill("600");
    await p.getByLabel("Selling price").fill("800");
    await p.getByText("₱200", { exact: true }).waitFor();
    assert.ok(
        await p
            .locator("dialog")
            .evaluate((el) => el.scrollWidth <= el.clientWidth),
    );
    await p.keyboard.press("Escape");
    await p.getByText("Mark as sold").click();
    await p.getByText("Confirm sale").click();
    await p.getByText(/Sale recorded/).waitFor();
    assert.equal(await p.locator(".tracking").count(), 0);
    await p.locator(".mobileNav").click();
    assert.equal(await p.locator("aside").getByText("Invoices", { exact: true }).count(), 0);
    assert.equal(await p.locator("aside").getByText("Transaction proofs", { exact: true }).count(), 0);
    await p.locator("aside").getByText("Sales & expenses").click();
    assert.equal(await p.locator(".orderRow").count(), 1);
    await p.getByText("Details & actions").click(); assert.equal(await p.getByText("Upload proof", { exact: true }).count(), 1);
    await p.getByText("Invoice ↗").click();
    await p.getByText("Payment history").waitFor();
    assert.equal(await p.locator(".invoiceBody tbody tr").count(), 3);
    assert.ok(
        await p
            .locator("dialog")
            .evaluate((el) => el.scrollWidth <= el.clientWidth),
    );
    await p.keyboard.press("Escape");
    await go("Pre-orders");
    await p.locator(".orderRow").filter({hasText:"BD-SAMPLE2"}).getByText("Details & actions").click(); assert.equal(await p.getByText("Invoice ↗").count(), 1);
    await p.getByText("Dismiss").click();
    await p.locator(".paymentFilters").scrollIntoViewIfNeeded();
    await p.locator("main .paymentStatus.Paid").waitFor();
    await p.locator(".paymentFilters").getByText("Fully paid").click();
    assert.equal(await p.locator(".orderRow").count(), 1);
    assert.equal(await p.getByText("Mark fully paid").count(), 0);
    assert.equal(await p.locator("main").getByText("Cancel", { exact: true }).count(), 0);
    await p.locator(".paymentFilters").getByText("Pending").click();
    assert.equal(await p.locator(".orderRow").count(), 1);
    await p.locator(".orderRow").getByText("Details & actions").click(); await p.getByText("Set ETA", { exact: true }).click();
    await p.getByLabel("Estimated arrival (ETA)").fill("2027-01-15");
    await p.getByText("Clear date").click();
    await p.keyboard.press("Escape");
    await p.getByText("New order", { exact: true }).click();
    await p.getByLabel("Estimated arrival (ETA)").waitFor();
    await p.getByLabel("Select watch").selectOption("1");
    await p.getByLabel("Required downpayment (%)").fill("10");
    await p.getByLabel("Watch photo").setInputFiles("public/sequence/001.jpg");
    await p.getByAltText("Selected watch").waitFor();
    await p.getByRole("dialog",{name:"New pre-order"}).getByText("₱9,000", { exact: true }).waitFor();
    await p.keyboard.press("Escape");
    await p.getByText("Record downpayment").click();
    await p.getByLabel("Amount received").fill("3000");
    await p.getByText(/Balance ₱7,000/).waitFor();
    await p.keyboard.press("Escape");
    await p.locator(".paymentFilters").getByText("All").click();
    await p.setViewportSize({ width: 1280, height: 900 });
    await p.waitForTimeout(400);
    await p.screenshot({ path: "storage/qa-audit/new/status-preview.png" });
} finally {
    await browser.close();
}



