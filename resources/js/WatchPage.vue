<script setup>
import { ref, computed, watch as observe } from "vue";
import {
    ArrowLeft,
    ArrowRight,
    Heart,
    Expand,
    X,
    ArrowUpRight,
    MessageCircle,
    Wallet,
    PackageCheck,
    ZoomIn,
    ZoomOut,
} from "lucide-vue-next";
import Photo from "./Photo.vue";
import WatchPrice from "./WatchPrice.vue";
import ShareWatchButton from './ShareWatchButton.vue';
import { editionLabels, watchEdition } from "./watchEdition";
import { caseSize, watchMovement, watchSpecs } from './watchInfo';
const props = defineProps(["watch", "watches", "saved"]);
const demoMode=document.querySelector('meta[name="bd-demo"]')?.content==="1";
defineEmits(["order", "save"]);
const w = props.watch;
const isPreorder = computed(() => w.listing_type === "preorder");
document.title = w.brand + " " + w.model + " - Brother Deyb Timepieces";
const photos = (() => { try { const gallery=JSON.parse(w.gallery || '[]'); return [w.photo, ...(Array.isArray(gallery) ? gallery : [])].filter(Boolean); } catch { return [w.photo].filter(Boolean); } })();
const selected = ref(0),
    zoom = ref(),
    rail = ref(),
    zoomViewport = ref(),
    magnified = ref(false);
const shown = computed(() => ({ ...w, photo: photos[selected.value] }));
const money = (n) => "₱" + n.toLocaleString("en-PH");
const inquiry = ref(
    `Hi Brother Deyb! I'm interested in the ${w.brand} ${w.model}${w.reference ? ' (Ref. '+w.reference+')' : ''} listed at ${money(w.price)}. Is it still available, and what is your best price? Thank you!`,
);
const copyState = ref("");
const messengerUrl = computed(
    () =>
        "https://m.me/BrotherDeybTimepiece?text=" +
        encodeURIComponent(inquiry.value),
);
async function copyInquiry() {
    try {
        await navigator.clipboard.writeText(inquiry.value);
        copyState.value =
            "Copied! If the chat is blank, paste your message in Messenger.";
    } catch {
        copyState.value =
            "Copy the message below, then paste it into Messenger.";
    }
}
const specs = [
    ["Brand", w.brand],
    ["Model", w.model],
];
if (w.reference) specs.push(["Reference",w.reference]);
if (w.condition) specs.push(["Condition",w.condition]);
const collectionNames = {men:"Men's Collection",ladies:"Ladies' Collection",unisex:"Unisex Collection"};
if (collectionNames[w.collection]) specs.push(['Collection', collectionNames[w.collection]]);
const structured = watchSpecs(w);
const hasSpec = pattern => structured.some(([label]) => pattern.test(label));
if (watchMovement(w) && !hasSpec(/^movement$/i)) specs.push(['Movement',watchMovement(w)]);
if (caseSize(w) && !hasSpec(/^(case (size|diameter)|diameter)$/i)) specs.push(['Case size',caseSize(w)+' mm']);
for (const [label,value] of structured) if (!specs.some(([key]) => key.toLowerCase() === label.toLowerCase()) || label === 'Details') specs.push([label,value]);
if (w.details && !specs.some(([label,value])=>label==='Details' && value===w.details)) specs.push(['Description',w.details]);
const others = props.watches.filter((o) => o.id !== w.id)
    .sort((a,b)=>Number(b.brand===w.brand)-Number(a.brand===w.brand)||Number(!!w.collection&&b.collection===w.collection)-Number(!!w.collection&&a.collection===w.collection)||Math.abs(a.price-w.price)-Math.abs(b.price-w.price)).slice(0,8);
function move(step) {
    if (photos.length > 1) selected.value = (selected.value + step + photos.length) % photos.length;
}
observe(selected, () => { magnified.value=false; zoomViewport.value?.scrollTo(0,0); });
function openZoom() {
    if (!photos.length) return;
    magnified.value = false;
    zoom.value.showModal();
}
function toggleZoom() {
    magnified.value = !magnified.value;
    if (!magnified.value) zoomViewport.value?.scrollTo(0,0);
}
function galleryKey(event, step) {
    if (magnified.value) return;
    event.preventDefault();
    move(step);
}
function slide(step) {
    const el = rail.value;
    const end = el.scrollWidth - el.clientWidth;
    const next =
        el.scrollLeft +
        step * (el.children[1].offsetLeft - el.children[0].offsetLeft);
    el.scrollTo({
        left:
            step > 0 && el.scrollLeft >= end - 2
                ? 0
                : step < 0 && el.scrollLeft <= 2
                  ? end
                  : next,
    });
}
let start;
function swipe(e) {
    if (magnified.value) return;
    const dx = e.changedTouches[0].clientX - start;
    if (Math.abs(dx) > 45) move(dx < 0 ? 1 : -1);
}
</script>
<template>
    <main class="product">
        <div v-if="demoMode" class="demoNotice"><strong>Presentation sample</strong><span>Illustrative product and price.</span></div>
        <a class="back" href="/#collection"><ArrowLeft /> All watches</a>
        <section class="showcase">
            <div
                class="min-w-0"
                @keydown.left.prevent="move(-1)"
                @keydown.right.prevent="move(1)"
            >
                <div class="productStageWrap"><button
                    class="stage"
                    aria-label="Enlarge photo"
                    @click="openZoom"
                    @touchstart="start = $event.touches[0].clientX"
                    @touchend="swipe"
                >
                    <Photo :w="shown" :key="selected" eager /><Expand /><span
                        >{{ photos.length ? selected + 1 : 0 }} / {{ photos.length }}</span
                    >
                </button>
                <template v-if="photos.length > 1"><button class="stageArrow stagePrev" aria-label="Previous product photo" @click="move(-1)"><ArrowLeft/></button><button class="stageArrow stageNext" aria-label="Next product photo" @click="move(1)"><ArrowRight/></button></template></div>
                <div class="thumbs" v-if="photos.length > 1">
                    <button
                        v-for="(photo, i) in photos"
                        :aria-label="'Photo ' + (i + 1)"
                        :aria-pressed="i === selected"
                        @click="selected = i"
                    >
                        <Photo :w="{ ...w, photo }" />
                    </button>
                </div>
            </div>
            <div class="summary">
                <small>{{ w.brand }}</small>
                <h1>{{ w.model }}</h1>
                <div class="row">
                    <WatchPrice :watch="w"/><span class="badge" :class="{preorderBadge:isPreorder}">{{ isPreorder ? "Available for pre-order" : "In stock" }}</span>
                </div>
                <div class="productMeta"><span v-if="w.reference">Ref. {{w.reference}}</span><span v-if="w.condition">{{w.condition}}</span><span v-if="watchEdition(w) !== 'standard'" class="catalogEdition">{{editionLabels[watchEdition(w)]}}</span><span>{{w.details}}</span></div>
                <div class="productActions">
                    <button v-if="isPreorder" class="pill primaryOrder" @click="$emit('order')">Request pre-order <ArrowRight/></button>
                    <div class="secondaryActions productInquiryBar"><a class="pill" :href="messengerUrl" target="_blank" rel="noopener noreferrer" @click="copyInquiry"><MessageCircle/> Chat on Messenger <ArrowUpRight/></a><ShareWatchButton :watch="w" class="outlineBtn productShare" /><button class="outlineBtn" aria-label="Save watch" :aria-pressed="saved" @click="$emit('save')"><Heart :fill="saved?'black':'none'"/></button></div>
                </div>
                <div v-if="isPreorder" class="purchaseNote"><strong>How pre-orders work</strong><div class="purchaseSteps">
                    <div><MessageCircle/><p><b>Request & confirm</b>We'll confirm availability and payment instructions.</p></div>
                    <div><Wallet/><p><b>Reserve your watch</b>Pay the required non-refundable downpayment.</p></div>
                    <div><PackageCheck/><p><b>Track your order</b>Follow payment, arrival and handover updates.</p></div>
                </div></div>
                <details class="inquiryDetails"><summary>Customize your Messenger inquiry</summary><div class="row"><label for="inquiry">Your inquiry</label><button class="text-sm underline" @click="copyInquiry">Copy message</button></div><textarea id="inquiry" rows="3" class="w-full border border-neutral-300 rounded-lg p-3 mt-2" v-model="inquiry" @input="copyState=''"></textarea></details>
                <p class="inquiryStatus text-sm" role="status">{{copyState || ''}}</p>
                <h3>Specifications</h3>
                <dl>
                    <div v-for="[key, value] in specs">
                        <dt>{{ key }}</dt>
                        <dd>{{ value }}</dd>
                    </div>
                </dl>
            </div>
        </section>
        <section class="related" v-if="others.length">
            <div class="row">
                <h2>Related watches</h2>
                <div class="flex gap-2" v-if="others.length > 1">
                    <button
                        class="circle"
                        aria-label="Previous watches"
                        @click="slide(-1)"
                    >
                        <ArrowLeft /></button
                    ><button
                        class="circle"
                        aria-label="Next watches"
                        @click="slide(1)"
                    >
                        <ArrowRight />
                    </button>
                </div>
            </div>
            <div class="rail" ref="rail">
                <a v-for="o in others" :key="o.id" :href="'/watches/' + o.id"
                    ><Photo :w="o" /><small>{{ o.brand }}</small>
                    <h3>{{ o.model }}</h3>
                    <span v-if="watchEdition(o) !== 'standard'" class="catalogEdition">{{editionLabels[watchEdition(o)]}}</span><WatchPrice :watch="o"/></a
                >
            </div>
        </section>
    </main>
    <dialog
        ref="zoom"
        class="lightbox"
        :aria-label="w.brand + ' ' + w.model + ' gallery'"
        @click.self="zoom.close()"
        @close="magnified=false"
        @keydown.left="galleryKey($event,-1)"
        @keydown.right="galleryKey($event,1)"
        @touchstart="start = $event.touches[0].clientX"
        @touchend="swipe"
    >
        <div class="row galleryHeader">
            <span class="galleryTitle">{{ w.brand }} {{ w.model }}</span
            ><div class="galleryHeaderActions"><button :aria-label="magnified ? 'Zoom out' : 'Zoom in'" :aria-pressed="magnified" @click="toggleZoom"><ZoomOut v-if="magnified"/><ZoomIn v-else/></button><button aria-label="Close photo" @click="zoom.close()">
                <X />
            </button></div>
        </div>
        <div ref="zoomViewport" class="galleryViewport" :class="{magnified}" tabindex="0" aria-label="Product photo, scroll to explore when zoomed" @click="toggleZoom"><Photo :w="shown" /></div>
        <div v-if="photos.length > 1" class="row mediaControls">
            <button aria-label="Previous photo" @click="move(-1)">
                <ArrowLeft /></button
            ><span aria-live="polite"
                >{{ selected + 1 }} / {{ photos.length }}</span
            ><button aria-label="Next photo" @click="move(1)">
                <ArrowRight />
            </button>
        </div>
    </dialog>
</template>
<style scoped>
.product {
    padding-top: 30px;
}
.back {
    display: inline-flex;
    gap: 10px;
    align-items: center;
    font-size: 14px;
    margin-bottom: 30px;
}
.showcase {
    display: grid;
    grid-template-columns: 1.22fr 1fr;
    gap: 7vw;
}
.stage {
    width: 100%;
    position: relative;
    cursor: zoom-in;
    touch-action: pan-y;
}
.stage:hover {
    opacity: 1;
}
.stage svg,
.stage span {
    position: absolute;
    bottom: 20px;
    right: 20px;
    background: white;
    border-radius: 5px;
}
.stage span {
    left: 20px;
    right: auto;
    font-size: 12px;
    padding: 3px 6px;
}
.photo {
    margin: 0;
    border: 1px solid #eee;
    border-radius: 15px;
    aspect-ratio: 1;
}
.stage .photo {
    height: min(46vw, 68vh);
    width: 100%;
}
.stage :deep(.photo > *),
.lightbox :deep(.photo > *) {
    width: min(90%, 60vh);
}
.thumbs {
    display: flex;
    gap: 10px;
    overflow: auto;
    margin-top: 14px;
}
.thumbs button {
    flex: 0 0 76px;
    border: 1px solid transparent;
    border-radius: 15px;
}
.thumbs [aria-pressed="true"] {
    border-color: black;
}
.summary {
    padding-top: 3vw;
    overflow-wrap: anywhere;
}
.summary h1 {
    font-size: clamp(38px, 4.5vw, 80px);
    margin: 14px 0 25px;
    line-height: 1.06;
}
.summary strong {
    font-size: 23px;
    font-weight: 500;
}
.summary .watchPrice{font-size:23px}
.summary .pill {
    padding: 17px;
}
.summary h3 {
    margin-top: 36px;
}
dl div {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    padding: 14px 0;
    border-top: 1px solid #eee;
    font-size: 14px;
}
dt {
    color: #666;
}
dd {
    text-align: right;
}
.related {
    margin-top: 7vw;
    border-top: 1px solid #ddd;
    padding-top: 46px;
}
.rail {
    margin-top: 28px;
    display: flex;
    gap: 18px;
    overflow: auto;
    scroll-snap-type: x mandatory;
    scroll-behavior: smooth;
    scrollbar-width: none;
}
.rail a {
    flex: 0 0 36%;
    scroll-snap-align: start;
    min-width: 0;
    overflow-wrap: anywhere;
}
.rail .photo {
    margin-bottom: 20px;
}
.lightbox {
    width: min(94vw, 90vh);
    padding: 20px;
    touch-action: pan-y;
}
.lightbox .photo {
    height: 70dvh;
    width: 100%;
    border: 0;
}
.lightbox button {
    padding: 8px;
}
@media (max-width: 760px) {
    .showcase {
        grid-template-columns: 100%;
    }
    .stage .photo {
        height: 84vw;
    }
    .rail a {
        flex-basis: 68%;
    }
    .related h2 {
        font-size: 27px;
    }
    .related {
        margin-top: 44px;
    }
    .thumbs button {
        flex-basis: 60px;
    }
}
@media (prefers-reduced-motion: reduce) {
    .rail {
        scroll-behavior: auto;
    }
}
.productStageWrap{position:relative}
.stageArrow{position:absolute;top:50%;transform:translateY(-50%);width:39px;height:39px;border:1px solid #dfdfdf;background:#fff;box-shadow:0 2px 9px #0001;border-radius:50%;display:grid;place-items:center;z-index:1}
.stageArrow svg{width:18px;height:18px}.stagePrev{left:12px}.stageNext{right:12px}
.stage :deep(.photo){background:#f5f5f4;border-radius:9px;border-color:#e9e9e9}
.stage :deep(.photo > *){width:90%;height:90%;max-width:100%;max-height:100%;object-fit:contain}
.thumbs button{border-radius:8px}.thumbs :deep(.photo){border-radius:7px;margin:0;background:#f4f4f4}
.summary{padding-top:12px}.summary h1{font-size:clamp(34px,4vw,66px);font-weight:560;letter-spacing:-.045em;margin:11px 0 20px}.summary>small{font-weight:650;color:#666}
.productMeta{margin:15px 0;gap:5px}.productMeta span{border:1px solid #e6e6e6;background:#f8f8f8;border-radius:4px;font-size:12px}
.productActions .pill{border-radius:7px}.productInquiryBar{grid-template-columns:minmax(0,1fr) auto auto}.productInquiryBar .pill{justify-content:center;gap:9px}.productInquiryBar .pill svg{width:17px;height:17px;flex:none}.productInquiryBar .outlineBtn{border-radius:7px}
.summary h3{font-size:22px;font-weight:600;margin:28px 0 11px}dl{border-bottom:1px solid #eee}dl div{padding:13px 0}dd{max-width:65%;font-weight:520;overflow-wrap:anywhere}
.related .rail>a{border:1px solid #e4e4e4;border-radius:8px;padding:12px;flex-basis:31%;display:flex;flex-direction:column;min-width:0;gap:3px}
.related .rail :deep(.photo){background:#f5f5f4;border:0;border-radius:5px;margin:0 0 10px;aspect-ratio:1.2}.related .rail h3{font-size:17px;font-weight:600;margin:4px 0}.related .rail small{font-size:10px;color:#777}.related .rail :deep(.watchPrice){font-size:15px;margin-top:auto}
dialog.lightbox{position:fixed;inset:0;margin:0;width:100vw;height:100dvh;max-width:100vw;max-height:100dvh;border:0;border-radius:0;padding:0;background:#111;color:white;overflow:hidden;touch-action:auto}
dialog.lightbox[open]{display:flex;flex-direction:column}
.galleryHeader{padding:11px clamp(13px,3vw,32px);flex:none;gap:15px;color:#fff;background:#111;border-bottom:1px solid #333}
.galleryTitle{font-size:14px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.galleryHeaderActions{display:flex;gap:8px;flex:none}.galleryHeaderActions button,.lightbox .mediaControls button{color:#111;background:#fff;display:grid;place-items:center;width:40px;height:40px;border-radius:50%}.galleryHeaderActions button svg{width:19px;height:19px}
.galleryViewport{flex:1;min-height:0;min-width:0;overflow:auto;overscroll-behavior:contain;background:#f6f6f6;cursor:zoom-in;touch-action:pan-x pan-y}
dialog.lightbox .galleryViewport :deep(.photo){display:grid;place-items:center;width:100%;height:100%;margin:0;border:0;border-radius:0;aspect-ratio:auto;background:#f6f6f6;min-height:0}
dialog.lightbox .galleryViewport :deep(.photo > *){width:min(90vw,100dvh);height:90%;max-width:100%;max-height:100%;object-fit:contain}
.galleryViewport.magnified{cursor:zoom-out}
dialog.lightbox .galleryViewport.magnified :deep(.photo){width:200%;height:200%;min-height:100%}
dialog.lightbox .galleryViewport.magnified :deep(.photo > *){width:min(180vw,200dvh);height:90%;max-width:100%;max-height:100%}
.lightbox .mediaControls{flex:none;justify-content:center;padding:10px 16px max(10px,env(safe-area-inset-bottom));background:#111;gap:23px;color:#fff;font-size:13px}
@media(max-width:760px){
 .summary{padding-top:5px}.summary h1{font-size:clamp(33px,9vw,46px);margin:9px 0 16px}.stageArrow{width:34px;height:34px}.stagePrev{left:8px}.stageNext{right:8px}
 .productInquiryBar{position:fixed;z-index:19;bottom:0;left:0;right:0;display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:7px;background:#fff;box-shadow:0 -4px 20px #0002;padding:10px max(12px,var(--pad)) max(10px,env(safe-area-inset-bottom));border-top:1px solid #ddd}
 .productInquiryBar .pill{min-width:0;min-height:46px;white-space:normal;text-align:center;font-size:13px;padding:9px 11px;gap:8px}.productInquiryBar .outlineBtn{min-width:46px;min-height:46px;padding:10px}
 :global(body:has(.productInquiryBar)){padding-bottom:calc(68px + env(safe-area-inset-bottom))}
 .related .rail>a{flex-basis:67%;padding:10px}.related .rail h3{font-size:16px}
}
@media(max-width:380px){.productInquiryBar .pill svg:last-child{display:none}}
</style>

