import {offline} from './offline-fixtures.mjs';
import {chromium} from 'playwright-core';
import assert from 'node:assert/strict';
const b=await chromium.launch({channel:'chrome'});
try {
 const p=await b.newPage({viewport:{width:1366,height:900}});
 p.setDefaultTimeout(7000);
 const base='http://127.0.0.1:8010';
 const w={id:1,brand:'Seiko',model:'5 Sports GMT',reference:'SSK001',condition:'New',price:18000,cost:12000,stock:2,photo:'grid0',gallery:'[]',details:'42 mm Automatic',listing_type:'in_stock',version:1};
 const preorder={...w,id:2,model:'Pre-order model',listing_type:'preorder',stock:3};
 const orders=[];
 const code='BD-1234567890123456';
 const errors=[];p.on('pageerror',e=>errors.push(String(e)));
 await offline(p);
 await p.route(base+'/records',r=>r.fulfill({json:{watches:[w,preorder],orders,expenses:[],posts:[],permissions:{dashboard:true}}}));
 await p.route(base+'/catalog',r=>r.fulfill({json:[w,preorder]}));
 let sent='';
 const getField=(body,key)=>body.match(new RegExp('name="'+key+'"\\r\\n\\r\\n([^\\r\\n]*)'))?.[1]??'';
 await p.route(base+'/sell',r=>{
   sent=r.request().postData()||'';
   orders.push({id:1,watch_id:1,code,item:w.brand+' '+w.model,serial_number:getField(sent,'serial_number')||null,customer:'Walk-in customer',contact:'-',ordered:'2026-12-28',sold:'2026-12-28',expires:'2027-12-28',status:'Paid',direct_sale:true,price:18000,cost:12000,balance:0,payments:[]});
   w.stock--;w.version++;
   return r.fulfill({json:{code}});
 });
 await p.route(base+'/manage/1',r=>{
   sent=r.request().postData()||'';
   orders[0].serial_number=getField(sent,'serial_number')||null;
   return r.fulfill({json:{}});
 });
 await p.route(base+'/warranty',r=>r.fulfill({json:{item:orders[0].item,serial_number:orders[0].serial_number,start:orders[0].sold,end:orders[0].expires,coverage:'active',today:'2026-12-28'}}));
 await p.goto(base+'/deployed12292026');
 await p.locator('aside').getByText('Inventory',{exact:true}).click();
 const row=p.locator('.stockRecord');
 assert.equal(await row.count(),1);
 await row.getByText('2 units',{exact:true}).waitFor();
 for(const width of [1366,1100,1024,768,390,320]){
   await p.setViewportSize({width,height:844});
   assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Inventory overflow '+width);
 }
 await p.setViewportSize({width:1366,height:900});
 await p.screenshot({path:'storage/qa-audit/new/inventory-simple.png'});
 await row.getByRole('button',{name:'Mark as sold'}).click();
 const dialog=p.getByRole('dialog');
 assert.equal(await dialog.getByLabel('Final sale price').inputValue(),'18000');
 assert.equal(await dialog.getByLabel('Serial number').getAttribute('required'),null);
 await dialog.getByLabel('Serial number').fill('000012-AB');
 for(const width of [1366,390,320]){
   await p.setViewportSize({width,height:844});
   assert.ok(await dialog.evaluate(e=>e.scrollWidth<=e.clientWidth+1),'Sale modal overflow '+width);
 }
 await p.setViewportSize({width:1366,height:900});
 await p.screenshot({path:'storage/qa-audit/new/sale-serial.png'});
 await dialog.getByRole('button',{name:'Confirm sale'}).click();
 await p.getByText('Sale recorded',{exact:true}).waitFor();
 assert.match(sent,/000012-AB/);
 await row.getByText('1 unit',{exact:true}).waitFor();
 await p.locator('aside').getByText('Warranty',{exact:true}).click();
 await p.getByText('000012-AB',{exact:true}).waitFor();
 await p.getByRole('button',{name:'Edit warranty',exact:true}).click();
 assert.equal(await dialog.getByLabel('Serial number').inputValue(),'000012-AB');
 await dialog.getByLabel('Serial number').fill('000012-CD');
 await dialog.getByRole('button',{name:'Update warranty'}).click();
 await p.getByText('000012-CD',{exact:true}).waitFor();
 await p.goto(base+'/#warranty');
 await p.locator('#warranty-code').fill(code);
 await p.locator('#warranty').getByRole('button',{name:'Check warranty'}).click();
 await p.locator('.certificateSerial').getByText('000012-CD',{exact:true}).waitFor();
 for(const width of [390,320,1366]){
    await p.setViewportSize({width,height:844});await p.locator('.certificateSerial').scrollIntoViewIfNeeded();
    assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'Warranty overflow '+width);
 }
 await p.screenshot({path:'storage/qa-audit/new/warranty-serial.png'});
 await p.getByRole('button',{name:'Check another watch'}).click();
 orders[0].serial_number=null;
 await p.locator('#warranty-code').fill(code);
 await p.locator('#warranty').getByRole('button',{name:'Check warranty'}).click();
 await p.locator('.certificateSerial').getByText('Not recorded',{exact:true}).waitFor();
 assert.deepEqual(errors,[]);
 console.log('PASS simple inventory, sale with optional text serial, stock decrement, warranty edit and public checker with/without serial, responsive layouts');
}finally{await b.close();}
