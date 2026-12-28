import {offline} from './offline.mjs';
import {chromium} from 'playwright-core'
import fs from 'node:fs'
const b=await chromium.launch({channel:'chrome'})
try{
const p=await b.newPage({viewport:{width:1440,height:920},deviceScaleFactor:.55})
p.setDefaultTimeout(6500)
await offline(p);
p.on('pageerror',console.error)
await p.goto('http://127.0.0.1:8010/admin')
await p.getByPlaceholder('Password').fill(fs.readFileSync('storage/qa-audit/new/app/private/admin.txt','utf8').trim())
await p.getByText('Sign in',{exact:true}).click()
await p.waitForSelector('.metrics')
await p.screenshot({path:'storage/qa-audit/new/overview.png'})
const download=p.waitForEvent('download')
await p.getByText('Export to Excel').click()
await download
await p.getByText('Inventory',{exact:true}).click()
await p.getByPlaceholder('Search watches').fill('rolex')
await p.getByText('Edit',{exact:true}).first().click()
await p.waitForSelector('dialog[open]')
await p.keyboard.press('Escape')
await p.setViewportSize({width:390,height:844})
await p.locator('.mobileNav').click()
await p.getByText('Dashboard',{exact:true}).click()
await p.screenshot({path:'storage/qa-audit/new/mobileAdmin.png',fullPage:true})
for(const t of ['Inventory','Pre-orders','Sales & expenses','Warranty','Sold Gallery']){
await p.locator('.mobileNav').click()
await p.locator('aside').getByText(t,{exact:true}).click()
if(await p.evaluate(()=>document.body.scrollWidth>innerWidth))throw Error(t+' overflow')
}
}finally{await b.close()}

