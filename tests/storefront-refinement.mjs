import {chromium} from "playwright-core";
import assert from "node:assert/strict";
import {offline} from "./offline-fixtures.mjs";
const browser=await chromium.launch({channel:"chrome",headless:true});
try{
 const p=await browser.newPage({viewport:{width:1366,height:900}});
 p.setDefaultTimeout(7000);
 await offline(p);
 const base="http://127.0.0.1:8010";
 const watches=Array.from({length:32},(_,i)=>({id:i+1,brand:"QA",model:"Watch "+(i+1),price:1000+i*100,stock:1,photo:"grid"+i%4,details:"40 mm",gallery:"[]"}));
 await p.route(base+"/catalog",r=>r.fulfill({json:watches}));
 let attempts=0;
 await p.route(base+"/transactions",r=>{attempts++;return attempts===1?r.fulfill({status:503,json:{message:"Temporary unavailable"}}):r.fulfill({json:[{id:1,title:"QA sold",caption:"Collected",photo:"grid0",gallery:"[]",date:"2026-12-28"}]})});
 await p.goto(base+"/#collection");
 await p.locator(".catalogCard").first().waitFor();
 assert.equal(await p.locator(".catalogCard").count(),12);
 await p.getByRole("button",{name:"Next page"}).click();
 assert.equal(await p.locator(".catalogCard").count(),12);
 await p.getByRole("button",{name:"Page 3",exact:true}).click();
 assert.equal(await p.locator(".catalogCard").count(),8);
 assert.ok(await p.getByRole("button",{name:"Next page"}).isDisabled());
 await p.getByRole("button",{name:"Previous page"}).click();
 assert.equal(await p.locator(".catalogCard").count(),12);
 await p.getByLabel("Search watches").fill("Watch 32");
 assert.equal(await p.locator(".catalogCard").count(),1);
 await p.getByLabel("Search watches").fill("Unknown reference 987654");
 await p.getByRole("heading",{name:"Looking for a specific watch?"}).waitFor();
 assert.equal(await p.getByRole("link",{name:"Inquire on Messenger"}).getAttribute("href"),"https://m.me/BrotherDeybTimepiece");
 assert.equal(await p.locator(".catalogCard").count(),0);
 await p.getByLabel("Search watches").fill("");
 assert.equal(await p.locator(".catalogCard").count(),12);
 await p.locator("#transactions").getByText("Unable to load transactions").waitFor();
 await p.locator("#transactions").getByRole("button",{name:"Try again"}).click();
 await p.locator("#transactions").getByText("QA sold",{exact:true}).waitFor();
 for(const width of [320,390,768,1366]){
   await p.setViewportSize({width,height:844});
   await p.locator("#about").scrollIntoViewIfNeeded();
   assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),"Footer overflow at "+width);
 }
 assert.equal(await p.locator("#about a").count(),1);
 await p.waitForFunction(()=>{const img=document.querySelector('#about .aboutImage img');return img?.complete&&img.naturalWidth>0});
 assert.equal(await p.locator('#about .aboutImage img').getAttribute('src'),'/about-seiko.png');
 await p.locator("#about").getByRole("link",{name:"Get in touch"}).waitFor();
 assert.equal(await p.locator(".storeServices").count(),0);
 await p.getByRole("link",{name:"Track order",exact:true}).click();
 await p.getByRole("heading",{name:"Track your watch"}).waitFor();
 console.log("PASS collection pagination, filter reset, gallery retry and footer navigation");
} finally {await browser.close();}
