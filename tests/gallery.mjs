import {offline} from './offline-fixtures.mjs';
import {chromium} from 'playwright-core'
import assert from 'node:assert/strict'
const browser=await chromium.launch({channel:'chrome'})
try{
 const p=await browser.newPage({viewport:{width:1366,height:900},deviceScaleFactor:.55})
 p.setDefaultTimeout(5000)
await offline(p);
 p.on('pageerror',console.error)
 const url='http://127.0.0.1:8010'
 await p.route('**/transactions',r=>r.fulfill({json:[1,2,3].map(id=>({id,title:'Test '+id,date:'2026-12-28',caption:'Sample',photo:'sequence/001.jpg',gallery:'["sequence/096.jpg"]'}))}))
 await p.route('**/catalog',r=>r.fulfill({json:[1,2,3,4].map(id=>({id,stock:1,brand:'Seiko',model:'Sample '+id,price:12300,details:'40 mm',photo:'sequence/001.jpg',gallery:'["sequence/096.jpg"]'}))}))
 await p.route('**/records',r=>r.fulfill({json:{orders:[],watches:[],expenses:[],posts:[],permissions:{dashboard:true}}}))
 await p.goto(url+'/watches/1')
 await p.waitForSelector('.stage')
 await p.screenshot({path:'storage/qa-audit/new/product.png'})
 await p.getByLabel('Photo 2',{exact:true}).click()
 await p.locator('.stage').click()
 await p.locator('.lightbox[open]').waitFor()
 await p.keyboard.press('Escape')
 await p.setViewportSize({width:390,height:844})
 await p.getByLabel('Photo 1',{exact:true}).click()
 await p.screenshot({path:'storage/qa-audit/new/productMobile.png',fullPage:true})
 if(await p.evaluate(()=>document.body.scrollWidth>innerWidth))throw Error('overflow')
 await p.getByLabel('Next watches').click()
 await p.waitForFunction(()=>document.querySelector('.rail').scrollLeft>5)
 await p.getByLabel('Pause carousel').click()
 await p.getByLabel('Next transaction').click()
 await p.locator('.highlights button').nth(1).click()
 await p.locator('dialog.story[open]').waitFor()
 await p.waitForFunction(()=>{
   const el=document.querySelector('dialog.story[open]');
   const r=el?.getBoundingClientRect();
   return r && Math.abs(r.top+r.height/2-innerHeight/2)<1 && Math.abs(r.left+r.width/2-innerWidth/2)<1;
 })
 assert.ok(await p.locator('dialog.story[open]').evaluate(el=>el.getBoundingClientRect().left>=15))
 await p.getByLabel('Next picture').click()
 await p.locator('dialog[open] img[src="/sequence/096.jpg"]').waitFor()
 await p.goto(url+'/deployed12292026')
 await p.locator('.mobileNav').click()
 await p.locator('aside').getByText('Sold Gallery',{exact:true}).click()
 await p.getByText('Add gallery post').click()
 await p.locator('input[multiple]').setInputFiles(['public/sequence/001.jpg','public/sequence/096.jpg'])
 await p.getByText('Set cover').click()
 await p.locator('.uploads img').nth(1).waitFor()
}finally{await browser.close()}
