import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { offline } from './offline-fixtures.mjs';

const browser = await chromium.launch({channel:'chrome'});
try {
    for (const width of [1366,390]) {
        const p = await browser.newPage({viewport:{width,height:844},deviceScaleFactor:1});
        p.setDefaultTimeout(8000);
        await offline(p);
        let requests = 0;
        const errors = [];
        p.on('pageerror', e => errors.push(String(e)));
        await p.route('**/sequence/*.jpg', async r => {
            requests++;
            await new Promise(resolve => setTimeout(resolve,60));
            await r.fallback();
        });
        await p.goto('http://127.0.0.1:8010/');
        await p.locator('canvas[data-frame="1"]').waitFor();
        await p.locator('#bd-start').waitFor({state:'detached'});
        const frames = await p.evaluate(async () => {
            const canvas = document.querySelector('.hero canvas');
            const distance = canvas.clientHeight * .64;
            const top = document.querySelector('.track').getBoundingClientRect().top + scrollY;
            const observed = new Set();
            const began = performance.now();
            await new Promise(resolve => {
                function tick(now) {
                    const t = Math.min(1,(now-began)/900);
                    scrollTo({top:top+distance*.85*t,behavior:'instant'});
                    observed.add(Number(canvas.dataset.frame));
                    if(t<1) requestAnimationFrame(tick); else resolve();
                }
                requestAnimationFrame(tick);
            });
            return [...observed];
        });
        assert.ok(frames.length >= 6, 'Too few distinct frames during scroll: '+frames.join(','));
        await p.waitForFunction(() => Math.abs(Number(document.querySelector('canvas').dataset.frame) - 163) < 4);
        await p.evaluate(() => scrollTo({top:0,behavior:'instant'}));
        await p.locator('canvas[data-frame="1"]').waitFor();
        await p.evaluate(() => scrollTo({top:document.body.scrollHeight,behavior:'instant'}));
        await p.waitForTimeout(450);
        const offscreenRequests = requests;
        await p.waitForTimeout(500);
        assert.equal(requests,offscreenRequests,'Hero kept fetching offscreen');
        await p.emulateMedia({reducedMotion:'reduce'});
        await p.evaluate(() => scrollTo({top:200,behavior:'instant'}));
        await p.locator('canvas[data-frame="1"]').waitFor();
        await p.waitForTimeout(220);
        assert.equal(await p.locator('canvas').getAttribute('data-frame'),'1');
        assert.deepEqual(errors,[]);
        console.log('PASS',width,'distinct frames:',frames.length,'forward/reverse, offscreen pause, reduced motion');
        await p.close();
    }
} finally { await browser.close(); }
