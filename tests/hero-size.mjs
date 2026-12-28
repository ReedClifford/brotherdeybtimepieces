import {chromium} from 'playwright-core'
const b=await chromium.launch({channel:'chrome'})
try{
const p=await b.newPage({deviceScaleFactor:.5})
await p.goto('http://127.0.0.1:8010/')
for(const [width,height] of [[1440,900],[390,844],[360,640],[1920,1080]]){
await p.setViewportSize({width,height})
for(const i of [1,36,96,192]){
await p.evaluate(i=>scrollTo({top:(document.querySelector('.track').offsetHeight-document.querySelector('.pin').offsetHeight)*(i-1)/191,behavior:'instant'}),i)
await p.waitForSelector('canvas[data-frame="'+i+'"]',{timeout:5000})
if(i===1)await p.waitForTimeout(900)
await p.screenshot({path:'storage/hero'+width+'-'+i+'.png'})
}
}
}finally{await b.close()}
