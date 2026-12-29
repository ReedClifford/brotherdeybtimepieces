<script setup>
import { ref, computed } from "vue";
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
} from "lucide-vue-next";
import Photo from "./Photo.vue";
import WatchPrice from "./WatchPrice.vue";
import { editionLabels, watchEdition } from "./watchEdition";
const props = defineProps(["watch", "watches", "saved"]);
const demoMode=document.querySelector('meta[name="bd-demo"]')?.content==="1";
defineEmits(["order", "save"]);
const w = props.watch;
const isPreorder = computed(() => w.listing_type === "preorder");
document.title = w.brand + " " + w.model + " - Brother Deyb Timepieces";
const photos = [w.photo, ...JSON.parse(w.gallery || "[]")];
const selected = ref(0),
    zoom = ref(),
    rail = ref();
const shown = computed(() => ({ ...w, photo: photos[selected.value] }));
const money = (n) => "₱" + n.toLocaleString("en-PH");
const inquiry = ref(
    `Hi Brother Deyb! I'm interested in the ${w.brand} ${w.model} listed at ${money(w.price)}. Is it still available, and what is your best price? Thank you!`,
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
const details = w.details.split("·").map((v) => v.trim());
if (details.length === 2 && /mm$/i.test(details[0]))
    specs.push(["Case size", details[0]], ["Material", details[1]]);
else specs.push(["Details", w.details]);
for (const line of (w.specifications || "")
    .split("\n")
    .filter((v) => v.trim())) {
    const i = line.indexOf(":");
    specs.push(
        i > 0
            ? [line.slice(0, i), line.slice(i + 1).trim()]
            : ["Details", line],
    );
}
const others = props.watches.filter((o) => o.id !== w.id)
    .sort((a,b)=>Number(b.brand===w.brand)-Number(a.brand===w.brand)||Math.abs(a.price-w.price)-Math.abs(b.price-w.price));
function move(step) {
    selected.value = (selected.value + step + photos.length) % photos.length;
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
                <button
                    class="stage"
                    aria-label="Enlarge photo"
                    @click="zoom.showModal()"
                    @touchstart="start = $event.touches[0].clientX"
                    @touchend="swipe"
                >
                    <Photo :w="shown" :key="selected" eager /><Expand /><span
                        >{{ selected + 1 }} / {{ photos.length }}</span
                    >
                </button>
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
                    <div class="secondaryActions"><a :class="isPreorder ? 'outlineBtn' : 'pill'" :href="messengerUrl" target="_blank" rel="noopener noreferrer" @click="copyInquiry">Chat on Messenger <ArrowUpRight/></a><button class="outlineBtn" aria-label="Save watch" :aria-pressed="saved" @click="$emit('save')"><Heart :fill="saved?'black':'none'"/></button></div>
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
                <h2>More watches</h2>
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
        @keydown.left.prevent="move(-1)"
        @keydown.right.prevent="move(1)"
        @touchstart="start = $event.touches[0].clientX"
        @touchend="swipe"
    >
        <div class="row">
            <span class="galleryTitle">{{ w.brand }} {{ w.model }}</span
            ><button aria-label="Close photo" @click="zoom.close()">
                <X />
            </button>
        </div>
        <Photo :w="shown" />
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
</style>

