import fs from 'node:fs';
import path from 'node:path';
export async function offline(p, demo = null) {
const manifest=JSON.parse(fs.readFileSync('public/build/manifest.json','utf8'));
const app=manifest['resources/js/app.js'];
const css=manifest['resources/css/app.css'];
const html=fs.readFileSync('resources/views/store.blade.php','utf8').replace(/<meta name="bd-demo"[^>]*>/,'<meta name="bd-demo" content="'+(demo?'1':'0')+'">').replace("@vite(['resources/css/app.css','resources/js/app.js'])",'<link rel="stylesheet" href="/build/'+css.file+'"><link rel="stylesheet" href="/build/'+app.css[0]+'"><script type="module" src="/build/'+app.file+'"></script>');
const catalog=[["Rolex","Submariner Date",685000],["Omega","Speedmaster Professional",345000],["Cartier","Santos de Cartier",410000],["Grand Seiko","Snowflake",295000]].map(([brand,model,price],i)=>({id:i+1,brand,model,price,cost:price-45000,stock:2,listing_type:i===0?"preorder":"in_stock",photo:"grid"+i,details:"40 mm · Stainless steel"}));
await p.route('http://127.0.0.1:8010/**',async r=>{
 const uri=new URL(r.request().url()).pathname;
 if(uri==="/"||uri==="/deployed12292026"||uri==="/track"||/^\/watches\/\d+$/.test(uri))return r.fulfill({status:200,contentType:"text/html",body:html});
 if(uri==="/catalog")return r.fulfill({json:demo?.catalog||catalog});
 if(uri==="/transactions")return r.fulfill({json:demo?.posts||[]});
 if(uri==="/storefront/content")return r.fulfill({json:demo?.content||{faqs:[],socials:{}}});
 const records = {permissions:{dashboard:true}, ...(demo?.records||{watches:catalog,orders:[],expenses:[],posts:[]})};
 if(uri==="/records")return r.fulfill({json:records});
 if(uri==="/dashboard/records")return records.permissions.dashboard ? r.fulfill({json:records}) : r.fulfill({status:403});
 const f=path.join("public",uri.replace(/^\//,""));
 if(fs.existsSync(f)&&fs.statSync(f).isFile()){
  const mime={".jpg":"image/jpeg",".jpeg":"image/jpeg",".png":"image/png",".js":"text/javascript",".css":"text/css",".woff2":"font/woff2",".webp":"image/webp"}[path.extname(f)]||"application/octet-stream";
  return r.fulfill({status:200,contentType:mime,body:fs.readFileSync(f)});
 }
 return r.fulfill({status:404,body:"Not Found"});
});
}
