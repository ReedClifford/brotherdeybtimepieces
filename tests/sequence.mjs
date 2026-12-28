import {chromium} from 'playwright-core'
const b=await chromium.launch({channel:'chrome'})
try{
const p=await b.newPage({deviceScaleFactor:.5})
p.on('pageerror',console.error)
await p.goto('http://127.0.0.1:8010/')
p.setDefaultTimeout(5000)
for(const width of [1366,390]){
await p.setViewportSize({width,height:840})
const frames=Array.from({length:192},(_,i)=>i+1)
for(const i of width===1366?[...frames,96,1]:[1,96,192,48,1]){
await p.evaluate(i=>window.scrollTo({top:(document.querySelector('.track').offsetHeight-document.querySelector('.pin').offsetHeight)*(i-1)/191,behavior:'instant'}),i)
await p.waitForSelector('canvas[data-frame="'+i+'"]')
if(await p.locator(".pin").evaluate(el=>Math.abs(el.getBoundingClientRect().top)>1))throw Error("offscreen hero")
if(i===96||i===1)await p.screenshot({path:'storage/view'+width+'-'+i+'.png'})
}
}
await p.emulateMedia({reducedMotion:'reduce'})
await p.waitForFunction(()=>document.querySelector('.track').offsetHeight===document.querySelector('.pin').offsetHeight)
await p.getByText('Explore collection').click()
await p.waitForFunction(()=>document.querySelector('#collection').getBoundingClientRect().top<2)
}finally{await b.close()}


