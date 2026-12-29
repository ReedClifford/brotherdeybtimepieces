import {offline} from './offline-fixtures.mjs';
import {chromium} from 'playwright-core'
import assert from 'node:assert/strict'
const b=await chromium.launch({channel:'chrome'})
try{
const p=await b.newPage({viewport:{width:390,height:844},deviceScaleFactor:.75})
p.setDefaultTimeout(5000)
await offline(p);
p.on('pageerror',console.error)
const base='http://127.0.0.1:8010'
const watch={brand:'Seiko',model:'Presage',stock:1,id:1,listing_type:'preorder',photo:'grid0',details:'40 mm · Stainless steel',price:25000,cost:20000}
const order={item:'Seiko Presage',customer:'Sample',id:1,status:'Pending',code:'BD-SAMPLE',ordered:'2026-12-01',price:25000,balance:25000}
let posts=0
await p.route(base+'/catalog',r=>r.fulfill({json:[watch]}))
await p.route(base+'/records',r=>r.fulfill({json:{orders:[order],watches:[watch],expenses:[],posts:[],permissions:{dashboard:true}}}))
await p.route(base+'/manage/*',r=>{posts++;return r.fulfill({json:{}})})
async function capture(name){
await p.waitForTimeout(450)
await p.screenshot({path:'storage/qa-audit/new/modal-'+name+'.png'})
}
await p.goto(base+'/watches/1')
await p.getByText('Request pre-order').click()
assert.equal(await p.getByRole('button',{name:'Done',exact:true}).count(),0)
await p.evaluate(async()=>{const img=new Image();img.src='/grid.png';await img.decode()})
await capture('shop')
await p.keyboard.press('Escape')
await p.setViewportSize({width:1200,height:860})
await p.goto(base+'/deployed12292026')
await p.locator('aside').getByText('Inventory').click()
await p.getByText('Add watch',{exact:true}).click()
await capture('watch')
await p.keyboard.press('Escape')
await p.locator('aside').getByText('Pre-orders').click()
await p.getByText('Details & actions').click()
await p.locator('main').getByText('Cancel',{exact:true}).click()
await capture('confirm')
await p.getByText('Keep order').click()
await p.locator('.swal2-popup').waitFor({state:'hidden'})
assert.equal(posts,0)
await p.getByText('Mark fully paid').click()
await p.keyboard.press('Escape')
await p.locator('.swal2-popup').waitFor({state:'hidden'})
assert.equal(posts,0)
await p.getByText('Mark fully paid').click()
await p.locator('.swal2-confirm').click()
await p.getByText('Payment confirmed').waitFor()
assert.equal(posts,1)
}finally{await b.close()}
