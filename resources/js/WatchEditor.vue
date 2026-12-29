<script setup>
import { computed, ref } from 'vue';
import { Camera, ImagePlus, X, ChevronLeft, ChevronRight, Plus, Watch, Info } from 'lucide-vue-next';
import Photo from './Photo.vue';
import { editionLabels, watchEdition } from './watchEdition';

const props = defineProps({form:Object, pictures:Array, specifications:Array, brands:Array, busy:Boolean, photoError:String, fieldErrors:Object});
const emit = defineEmits(['add-photos','remove-photo','set-cover','move-photo','clear-error']);
const edition = computed({
    get: () => watchEdition(props.form),
    set: value => {
        props.form.limited_edition = value === 'limited';
        props.form.discontinued_model = value === 'discontinued';
        emit('clear-error', 'limited_edition');
        emit('clear-error', 'discontinued_model');
    },
});
const picker = ref(null);
const dragging = ref(false);
const brandOptions = computed(() => [...new Set(props.brands.filter(Boolean))].sort((a,b)=>a.localeCompare(b)));
const validPrice = computed(() => props.form.price !== '' && props.form.price != null && Number(props.form.price)>0);
const validCost = computed(() => props.form.cost !== '' && props.form.cost != null && Number(props.form.cost)>=0);
const profit = computed(() => validPrice.value && validCost.value ? Number(props.form.price)-Number(props.form.cost) : null);
const money = value => '₱'+Number(value).toLocaleString('en-PH');
const status = computed(() => Number(props.form.stock)>0 ? props.form.listing_type==='preorder' ? 'Available for pre-order' : 'In stock' : 'No availability');
const specText = computed(() => props.specifications.filter(([,v])=>v.trim()).map(([k,v])=>(k.trim()||'Details')+': '+v.trim()).join('\n'));
const message = key => props.fieldErrors?.[key]?.[0];
function filesSelected(e){ emit('add-photos',Array.from(e.target.files)); e.target.value=''; }
function drop(e){ dragging.value=false; if(!props.busy) emit('add-photos',Array.from(e.dataTransfer.files)); }
</script>

<template>
  <div class="watchEditor">
    <div class="watchEditorFields">
      <section class="editorCard">
        <div class="editorSectionHead"><h3>Product details</h3><span>Required fields *</span></div>
        <div class="editorGrid">
          <label>Brand <span aria-hidden="true">*</span><input required maxlength="150" aria-label="Brand" list="watch-brands" placeholder="e.g. Seiko" v-model.trim="form.brand" :aria-invalid="!!message('brand')" @input="emit('clear-error','brand')"/><span v-if="message('brand')" class="editorError">{{message('brand')}}</span></label>
          <datalist id="watch-brands"><option v-for="brand in brandOptions" :key="brand" :value="brand"/></datalist>
          <label>Model <span aria-hidden="true">*</span><input required maxlength="150" aria-label="Model" placeholder="e.g. Presage Cocktail Time" v-model.trim="form.model" :aria-invalid="!!message('model')" @input="emit('clear-error','model')"/><span v-if="message('model')" class="editorError">{{message('model')}}</span></label>
          <label>Reference number<input maxlength="100" placeholder="e.g. SRPB43J1" v-model.trim="form.reference" @input="emit('clear-error','reference')"/><span v-if="message('reference')" class="editorError">{{message('reference')}}</span></label>
          <label>Condition<select v-model="form.condition" @change="emit('clear-error','condition')"><option :value="null">Not specified</option><option v-for="c in ['New','Like new','Pre-owned','Vintage']" :key="c">{{c}}</option></select><span v-if="message('condition')" class="editorError">{{message('condition')}}</span></label>
          <label class="editorSpan">Collection<select v-model="form.collection" aria-label="Collection" @change="emit('clear-error','collection')"><option :value="null">Not specified</option><option value="men">Men's Collection</option><option value="ladies">Ladies' Collection</option><option value="unisex">Unisex Collection</option></select><span v-if="message('collection')" class="editorError">{{message('collection')}}</span></label>
          <label class="editorSpan">Edition<select aria-label="Edition" v-model="edition"><option v-for="(label, value) in editionLabels" :key="value" :value="value">{{label}}</option></select><span v-if="message('limited_edition') || message('discontinued_model')" class="editorError">{{message('limited_edition') || message('discontinued_model')}}</span></label>
          <label class="editorSpan">Short description <span aria-hidden="true">*</span><textarea required aria-label="Short description" rows="2" maxlength="150" placeholder="e.g. 40 mm · Automatic · Stainless steel" v-model.trim="form.details" :aria-invalid="!!message('details')" @input="emit('clear-error','details')"/><span class="editorCount">{{(form.details||'').length}} / 150</span><span v-if="message('details')" class="editorError">{{message('details')}}</span></label>
        </div>
      </section>

      <section class="editorCard">
        <div class="editorSectionHead"><h3>Pricing &amp; availability</h3></div>
        <div class="editorGrid">
          <label class="editorSpan">Stock ownership<select v-model="form.consigned" aria-label="Stock ownership" @change="emit('clear-error','consigned')"><option :value="false">Owned stock</option><option :value="true">Consigned</option></select><span v-if="message('consigned')" class="editorError">{{message('consigned')}}</span></label>
          <p v-if="form.consigned" class="editorSpan editorHint"><Info/> Consigned stock does not count toward revolving capital. Enter the amount payable to the consignor as unit cost to calculate profit correctly.</p>
          <label>Unit cost (₱) <span aria-hidden="true">*</span><input type="number" aria-label="Unit cost (₱)" min="0" max="999999999" step="1" required placeholder="0" v-model.number="form.cost" :aria-invalid="!!message('cost')" @input="emit('clear-error','cost')"/><span v-if="message('cost')" class="editorError">{{message('cost')}}</span></label>
          <label>Selling price (₱) <span aria-hidden="true">*</span><input type="number" aria-label="Selling price (₱)" min="1" max="999999999" step="1" required placeholder="0" v-model.number="form.price" :aria-invalid="!!message('price')" @input="emit('clear-error','price')"/><span v-if="message('price')" class="editorError">{{message('price')}}</span></label>
          <div class="editorProfit editorSpan" :class="{loss:profit!==null && profit<0}"><div><span>Profit per unit</span><strong>{{profit===null?'—':money(profit)}}</strong></div><div><span>Gross margin</span><strong>{{profit===null?'—':(profit/Number(form.price)*100).toFixed(1)+'%'}}</strong></div><p v-if="profit!==null && profit<0" class="editorSpan"><Info/> Selling price is below cost.</p></div>
          <p v-if="form.original_price && validPrice && Number(form.original_price)!==Number(form.price)" class="editorSpan editorHint"><Info/> Previous price {{money(form.original_price)}} will be crossed out on the storefront.</p>
          <label class="editorListingType">Listing type<select v-model="form.listing_type" @change="emit('clear-error','listing_type')"><option value="in_stock">In stock (on hand)</option><option value="preorder">Pre-order (reservation slots)</option></select><span v-if="message('listing_type')" class="editorError">{{message('listing_type')}}</span></label>
          <label v-if="!form.id">{{form.listing_type==='preorder'?'Available pre-order slots':'Available units'}} <span aria-hidden="true">*</span><input type="number" min="0" max="999999999" step="1" required v-model.number="form.stock" :aria-invalid="!!message('stock')" @input="emit('clear-error','stock')"/><span v-if="message('stock')" class="editorError">{{message('stock')}}</span></label>
          <div v-else class="editorStock"><span>{{form.listing_type==='preorder'?'Available pre-order slots':'Available stock'}}</span><strong>{{form.stock}} {{form.listing_type==='preorder'?'slots':'units'}}</strong><p>Use Adjust stock for changes.</p></div>
          <p class="editorSpan editorHint"><Info/> {{form.listing_type==='preorder'?'Customers can request a pre-order while reservation slots are available.':'Customers can inquire about a watch when units are available.'}}</p>
        </div>
      </section>

      <section class="editorCard">
        <div class="editorSectionHead"><h3>Specifications <small>Optional</small></h3></div>
        <p class="editorSub">Add technical details buyers may want to know.</p>
        <datalist id="watch-specs"><option v-for="s in ['Movement','Case size','Case material','Dial','Crystal','Bracelet','Water resistance','Power reserve','Year','Warranty']" :key="s" :value="s"/></datalist>
        <div class="editorSpecs" v-if="specifications.length"><div class="editorSpecLabels"><span>Specification</span><span>Value</span></div><div class="editorSpecRow" v-for="(pair,i) in specifications" :key="i"><input aria-label="Specification" list="watch-specs" placeholder="e.g. Movement" v-model="pair[0]" maxlength="150"/><input aria-label="Value" placeholder="e.g. Automatic" v-model="pair[1]" maxlength="400"/><button type="button" class="editorIcon" aria-label="Remove specification" title="Remove specification" @click="specifications.splice(i,1)"><X/></button></div></div>
        <button type="button" class="editorTextButton" @click="specifications.push(['',''])"><Plus/> Add field</button>
        <span v-if="specText.length>2000 || message('specifications')" class="editorError">{{specText.length>2000?'Specifications exceed the 2,000-character limit. Please shorten them.':message('specifications')}}</span>
      </section>
    </div>

    <div class="watchEditorMedia">
      <section class="editorCard editorPreview">
        <div class="editorSectionHead"><h3>Listing preview</h3><span class="editorLive"><i></i> Live</span></div>
        <div class="editorPreviewImage"><template v-if="pictures.length"><img v-if="pictures[0].url" :src="pictures[0].url" alt="Cover preview"/><Photo v-else :w="{photo:pictures[0].path,model:form.model}" eager/></template><div v-else class="editorPlaceholder"><Watch/><span>Your cover photo appears here</span></div></div>
        <div class="editorPreviewInfo"><div class="editorPreviewMeta"><span>{{form.brand||'Watch brand'}}</span><span class="editorStatus" :class="{unavailable:Number(form.stock)<=0,preorder:form.listing_type==='preorder'}">{{status}}</span></div><h3>{{form.model||'Watch model'}}</h3><p>{{form.details||'Short product description'}}</p><strong>{{validPrice?money(form.price):'₱ —'}}</strong></div>
      </section>
      <section class="editorCard" id="watch-photos">
        <div class="editorSectionHead"><h3>Product photos *</h3><span>{{pictures.length}} / 10</span></div>
        <input ref="picker" type="file" class="editorFile" multiple accept="image/jpeg,image/png,image/webp" aria-label="Add watch photos" @change="filesSelected"/>
        <div class="editorDrop" :class="{dragging}" @dragover.prevent="dragging=true" @dragleave.prevent="dragging=false" @drop.prevent="drop"><ImagePlus/><strong>Drag and drop your photos</strong><p>JPG, PNG or WebP · Up to 4 MB each</p><button type="button" class="editorUpload" :disabled="busy||pictures.length>=10" @click="picker.click()"><Camera/> Choose photos</button></div>
        <p v-if="photoError" role="alert">{{photoError}}</p>
        <div v-if="pictures.length" class="editorGallery"><div v-for="(p,i) in pictures" :key="p.path||p.url" class="editorPhotoRow"><div class="editorThumb"><img v-if="p.url" :src="p.url" alt="Upload preview"/><Photo v-else :w="{photo:p.path}"/></div><div class="editorPhotoInfo"><strong>{{i===0?'Cover photo':'Photo '+(i+1)}}</strong><button v-if="i" type="button" class="editorTextButton" @click="emit('set-cover',i)">Set cover</button><span v-else>Shown first in store</span></div><div class="editorPhotoActions"><button type="button" class="editorIcon" :disabled="i===0" title="Move earlier" :aria-label="'Move photo '+(i+1)+' earlier'" @click="emit('move-photo',i,-1)"><ChevronLeft/></button><button type="button" class="editorIcon" :disabled="i===pictures.length-1" title="Move later" :aria-label="'Move photo '+(i+1)+' later'" @click="emit('move-photo',i,1)"><ChevronRight/></button><button type="button" class="editorIcon remove" title="Remove photo" :aria-label="'Remove photo '+(i+1)" @click="emit('remove-photo',i)"><X/></button></div></div></div>
        <p class="editorSub">The first photo is used as the storefront cover.</p>
      </section>
    </div>
  </div>
</template>
