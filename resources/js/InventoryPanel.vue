<script setup>
import { computed, ref, watch } from "vue";
import { Search, Watch as WatchPlaceholder, ChevronLeft, ChevronRight } from "lucide-vue-next";
import Photo from "./Photo.vue";
import { isConsigned, ownedStockCost } from './stockCapital';
const props = defineProps({ watches: { type: Array, default: () => [] }, initialFilter: { type: String, default: "All" }, preorder: Boolean });
defineEmits(["edit", "sale", "adjust", "history"]);
const query=ref(""), stock=ref(props.initialFilter), brand=ref(""), sort=ref("recent"), page=ref(1);
const money=n=>new Intl.NumberFormat("en-PH",{style:"currency",currency:"PHP",maximumFractionDigits:0}).format(Number(n)||0);
const qty=w=>Number(w.stock)||0;
const tally=computed(()=>({models:props.watches.length,units:props.watches.reduce((n,w)=>n+qty(w),0),out:props.watches.filter(w=>qty(w)===0).length,low:props.watches.filter(w=>qty(w)===1).length,value:props.watches.reduce((n,w)=>n+ownedStockCost(w),0),consigned:props.watches.filter(isConsigned).reduce((n,w)=>n+qty(w),0)}));
const statusFilters=computed(()=>props.preorder?["All","Available slots","Low slots","Fully booked"]:["All","In stock","Low stock","Sold out"]);
const brands=computed(()=>[...new Set(props.watches.map(w=>w.brand).filter(Boolean))].sort());
const result=computed(()=>props.watches.filter(w=>
    [w.brand,w.model,w.reference,w.details,w.condition,w.specifications].join(" ").toLowerCase().includes(query.value.trim().toLowerCase()) &&
    (!brand.value||w.brand===brand.value) &&
    (stock.value==="All" || (["In stock","Available slots"].includes(stock.value)&&qty(w)>0) || (["Low stock","Low slots"].includes(stock.value)&&qty(w)===1) || (["Sold out","Fully booked"].includes(stock.value)&&qty(w)===0))
).sort((a,b)=>({recent:()=>b.id-a.id,name:()=>(a.brand+" "+a.model).localeCompare(b.brand+" "+b.model),low:()=>a.price-b.price,high:()=>b.price-a.price,stock:()=>qty(a)-qty(b)})[sort.value]()));
const pageSize=12;
const pages=computed(()=>Math.max(1,Math.ceil(result.value.length/pageSize)));
const visible=computed(()=>result.value.slice((page.value-1)*pageSize,page.value*pageSize));
const start=computed(()=>result.value.length?(page.value-1)*pageSize+1:0);
const end=computed(()=>Math.min(page.value*pageSize,result.value.length));
const filtering=computed(()=>!!query.value||!!brand.value||stock.value!=="All"||sort.value!=="recent");
watch([query,stock,brand,sort],()=>page.value=1);
watch(pages,n=>page.value=Math.min(page.value,n));
watch(()=>props.initialFilter,n=>stock.value=n);
function reset(){query.value=brand.value="";stock.value="All";sort.value="recent";}
</script>

<template>
  <div class="inventorySimple">
    <div class="stockSummary" :aria-label="preorder?'Pre-order summary':'Inventory summary'">
      <div><span>{{preorder?'Listings':'Watch models'}}</span><strong>{{tally.models}}</strong></div>
      <div><span>{{preorder?'Reservation slots':'Units in stock'}}</span><strong>{{tally.units}}</strong></div>
      <div><span>{{preorder?'Fully booked':'Sold out'}}</span><strong>{{tally.out}}</strong></div>
      <div v-if="!preorder"><span>Inventory cost</span><strong>{{money(tally.value)}}</strong><span>Revolving capital · {{tally.consigned}} consigned units excluded</span></div>
      <div v-else><span>Last slot</span><strong>{{tally.low}}</strong></div>
    </div>

    <div class="stockList">
      <div class="stockControls">
        <label class="stockSearch"><Search/><input v-model="query" type="search" placeholder="Search watches" aria-label="Search watches"/></label>
        <select v-model="stock" aria-label="Stock filter"><option v-for="s in statusFilters" :key="s" :value="s">{{s==='All'?'All statuses':s}}</option></select>
        <select v-model="brand" aria-label="Filter inventory brand"><option value="">All brands</option><option v-for="b in brands" :key="b">{{b}}</option></select>
        <select v-model="sort" aria-label="Sort inventory"><option value="recent">Newest first</option><option value="name">Name A-Z</option><option value="low">Price low to high</option><option value="high">Price high to low</option><option value="stock">{{preorder?'Fewest slots':'Lowest stock'}}</option></select>
        <button v-if="filtering" class="stockClear" @click="reset">Clear filters</button>
      </div>
      <div class="stockResults"><span role="status">{{result.length?'Showing '+start+'–'+end+' of '+result.length+' watches':'0 watches'}}</span></div>
      <div v-if="!visible.length" class="stockEmpty"><WatchPlaceholder/><h3>{{preorder?'No pre-order listings found':'No watches found'}}</h3><p>{{filtering?'Try another search or clear your filters.':preorder?'Add a pre-order listing to get started.':'Add an on-hand watch to get started.'}}</p><button v-if="filtering" class="outlineBtn" @click="reset">Clear filters</button></div>
      <table v-else class="stockTable">
        <thead><tr><th scope="col">Watch</th><th scope="col">{{preorder?'Slots':'Stock'}}</th><th scope="col">Unit cost</th><th scope="col">Selling price</th><th scope="col">Actions</th></tr></thead>
        <tbody>
          <tr v-for="w in visible" :key="w.id" class="stockRecord" :data-listing-type="preorder?'preorder':'in_stock'">
            <td class="stockProduct"><div class="stockProductCell"><div class="stockThumb"><Photo :w="w"/></div><div><span>{{w.brand}}</span><strong>{{w.model}}</strong><small v-if="w.reference">Ref. {{w.reference}}</small><small v-if="w.condition">{{w.condition}}</small><span v-if="isConsigned(w)" class="consignedTag">Consigned</span><small v-if="w.collection">{{ {men:"Men's",ladies:"Ladies'",unisex:"Unisex"}[w.collection] }} collection</small></div></div></td>
            <td class="stockQty"><span class="mobileStockLabel">{{preorder?'Slots':'Stock'}}</span><strong class="stockStatus" :class="qty(w)===0?'empty':qty(w)===1?'low':preorder?'reservation':'available'">{{qty(w)===0?(preorder?'Fully booked':'Sold out'):qty(w)+(preorder?' slots':qty(w)===1?' unit':' units')}}</strong></td>
            <td class="stockMoney"><span class="mobileStockLabel">Unit cost</span>{{money(w.cost)}}</td>
            <td class="stockMoney stockPrice"><span class="mobileStockLabel">Selling price</span>{{money(w.price)}}</td>
            <td class="stockRowActions"><div class="stockActionGroup">
                <button v-if="!preorder && qty(w)>0" class="stockSell" @click="$emit('sale',w)">Mark as sold</button>
                <button class="stockAction" @click="$emit('edit',w)">Edit</button>
                <button :class="preorder||!qty(w)?'stockSell':'stockAction'" @click="$emit('adjust',w)">{{preorder?'Adjust slots':'Adjust stock'}}</button>
                <button class="stockAction stockHistoryAction" @click="$emit('history',w)">{{preorder?'Slot history':'Stock history'}}</button>
            </div></td>
          </tr>
        </tbody>
      </table>
      <div class="stockPagination" v-if="pages>1"><button class="outlineBtn" :disabled="page===1" @click="page--"><ChevronLeft/> Previous</button><span>Page {{page}} of {{pages}}</span><button class="outlineBtn" :disabled="page===pages" @click="page++">Next <ChevronRight/></button></div>
    </div>
  </div>
</template>
