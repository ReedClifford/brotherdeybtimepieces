import {chromium} from 'playwright-core'
import assert from 'node:assert/strict'
const browser=await chromium.launch({channel:'chrome'})
try{
for(const width of [1366,390]){
 const p=await browser.newPage({viewport:{width,height:844},deviceScaleFactor:.55})
 p.setDefaultTimeout(7000)
 await p.route('**/sequence/001.jpg',async r=>{await new Promise(resolve=>setTimeout(resolve,700));await r.continue()})
 await p.goto('http://127.0.0.1:8010/',{waitUntil:'domcontentloaded'})
 await p.evaluate(async()=>{const img=new Image();img.src='/bd-logo.jpeg';await img.decode()})
 await p.screenshot({path:'storage/loading-'+width+'.png'})
 await p.waitForSelector('.hero canvas[data-frame]')
 await p.waitForSelector('#bd-start',{state:'detached'})
 await p.waitForTimeout(900)
 await p.screenshot({path:'storage/hero-'+width+'.png'})
 const y=()=>p.locator('#collection').evaluate(el=>el.getBoundingClientRect().top)
 const start=await y()
 const distance=await p.locator('.hero canvas').evaluate(c=>Math.round(c.clientHeight*.32))
 await p.evaluate(top=>scrollTo({top,behavior:'instant'}),distance)
 await p.waitForFunction(()=>Math.abs(Number(document.querySelector('.hero canvas').dataset.frame)-96)<3)
 assert(Math.abs(start-await y()-distance)<2)
 await p.waitForTimeout(600)
 await p.screenshot({path:'storage/scroll-'+width+'.png'})
 await p.evaluate(()=>scrollTo({top:0,behavior:'instant'}))
 await p.waitForFunction(()=>document.querySelector('.hero canvas').dataset.frame==='1')
 console.log(width,'passed',distance)
 await p.close()
}
}finally{await browser.close()}
