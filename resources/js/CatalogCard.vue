<script setup>
import { computed, ref, watch as observe, onBeforeUnmount } from 'vue';
import { Heart, ArrowUpRight } from 'lucide-vue-next';
import Photo from './Photo.vue';
import WatchPrice from './WatchPrice.vue';
import ShareWatchButton from './ShareWatchButton.vue';
import { editionLabels, watchEdition } from './watchEdition';
import { caseSize, watchMovement, watchAvailability } from './watchInfo';
import { mediaUrl } from './media';
const props = defineProps({ watch: {type:Object, required:true}, saved:Boolean });
defineEmits(['save']);
const availability = computed(() => watchAvailability(props.watch));
const summary = computed(() => [watchMovement(props.watch), caseSize(props.watch) ? caseSize(props.watch) + ' mm' : ''].filter(Boolean).join(' · ') || props.watch.details);
const photos = computed(() => {
    let gallery = props.watch.gallery;
    if (typeof gallery === 'string') {
        try { gallery = JSON.parse(gallery); } catch { gallery = []; }
    }
    return [...new Set([props.watch.photo, ...(Array.isArray(gallery) ? gallery : [])].filter(p => typeof p === 'string' && p.trim()))];
});
const activePhoto = ref(0);
const photoAnnouncement = ref('');
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
const loaded = new Map();
let timer, generation = 0, hovering = false, touchOrigin, preventTapUntil = 0, swiped = false;

// Load only the next photo for the interacted-with card; keep its cover visible
// until the next image is available, including for slow mobile connections.
function preparePhoto(path) {
    const src = path.startsWith('grid') ? '/grid.png' : /^demo(?:[0-9]|1[0-9]|2[0-4])$/.test(path) ? '/demo-watches.png' : mediaUrl(path);
    if (!loaded.has(src)) loaded.set(src, new Promise(resolve => {
        const image = new Image();
        image.onload = () => resolve(true);
        image.onerror = () => resolve(false);
        image.src = src;
    }));
    return loaded.get(src);
}
function stopPreview(reset = false) {
    clearTimeout(timer);
    hovering = false;
    generation++;
    if (reset) { activePhoto.value = 0; photoAnnouncement.value = ''; }
}
async function advance(step, token, manual = false) {
    const total = photos.value.length;
    for (let offset = 1; offset < total; offset++) {
        const index = (activePhoto.value + step * offset + total) % total;
        const ready = index === 0 || await preparePhoto(photos.value[index]);
        if (token !== generation) return;
        if (ready) {
            activePhoto.value = index;
            if (manual) photoAnnouncement.value = `Photo ${index + 1} of ${total}`;
            return;
        }
    }
}
function schedulePreview(token, delay) {
    timer = setTimeout(async () => {
        if (!hovering || token !== generation || reducedMotion.matches || document.hidden) return;
        await advance(1, token);
        if (hovering && token === generation) schedulePreview(token, 1400);
    }, delay);
}
function startPreview(event) {
    if (event.pointerType !== 'mouse' || photos.value.length < 2 || reducedMotion.matches) return;
    stopPreview();
    hovering = true;
    schedulePreview(generation, 450);
}
function leavePreview(event) {
    if (event.pointerType === 'mouse') stopPreview(true);
}
function manualPreview(step) {
    if (photos.value.length < 2) return;
    stopPreview();
    advance(step, generation, true);
}
function keyboardPreview(event, step) {
    if (photos.value.length < 2 || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    manualPreview(step);
}
function beginTouch(event) {
    preventTapUntil = 0;
    touchOrigin = event.touches.length === 1 ? { x: event.touches[0].clientX, y: event.touches[0].clientY, at: Date.now() } : null;
}
function endTouch(event) {
    if (!touchOrigin || photos.value.length < 2) return;
    const touch = event.changedTouches[0];
    const dx = touch.clientX - touchOrigin.x;
    const dy = touch.clientY - touchOrigin.y;
    const duration = Date.now() - touchOrigin.at;
    touchOrigin = null;
    if (Math.abs(dx) > 35 && Math.abs(dx) > Math.abs(dy) * 1.3) {
        preventTapUntil = Date.now() + 600;
        swiped = true;
        manualPreview(dx < 0 ? 1 : -1);
    } else if (swiped && Math.abs(dx) < 10 && Math.abs(dy) < 10 && duration < 650 && event.touches.length === 0) {
        // Some touch browsers suppress the first native click after a swipe.
        // A separate, intentional short tap should still activate the link.
        swiped = false;
        if (event.cancelable) event.preventDefault();
        event.currentTarget.closest('a')?.click();
    }
}
function guardTap(event) {
    if (event.detail && event.target.closest('.catalogMedia') && Date.now() < preventTapUntil) event.preventDefault();
}
observe(photos, () => stopPreview(true));
function motionChanged() { if (reducedMotion.matches) stopPreview(true); }
reducedMotion.addEventListener('change', motionChanged);
onBeforeUnmount(() => { stopPreview(); reducedMotion.removeEventListener('change', motionChanged); });
</script>

<template>
    <article class="relative catalogCard" @pointerenter="startPreview" @pointerleave="leavePreview">
        <a class="catalogCardLink group" :href="'/watches/' + watch.id" @click.capture="guardTap" @keydown.left="keyboardPreview($event,-1)" @keydown.right="keyboardPreview($event,1)">
            <div class="catalogMedia" :class="{'has-gallery':photos.length>1}" @touchstart.passive="beginTouch" @touchcancel="touchOrigin=null" @touchend="endTouch">
                <Photo :w="{...watch,photo:photos[0] || watch.photo}" />
                <Transition name="cardPhotoFade">
                    <Photo v-if="activePhoto>0" :key="photos[activePhoto]" :w="{...watch,photo:photos[activePhoto]}" class="catalogPreviewPhoto" aria-hidden="true" eager />
                </Transition>
                <div v-if="photos.length>1" class="catalogPhotoDots" aria-hidden="true">
                    <span v-for="(_,index) in photos" :key="index" :class="{active:index===activePhoto}"/>
                </div>
                <span class="catalogAvailability" :class="{preorder:availability==='Pre-order', soldOut:availability==='Sold out'}"><i/>{{availability}}</span>
            </div>
            <div class="catalogInfo">
                <small>{{watch.brand}}</small>
                <h3>{{watch.model}}</h3>
                <div v-if="watch.reference" class="catalogReference">Ref. {{watch.reference}}</div>
                <div v-if="summary" class="details">{{summary}}</div>
                <div class="catalogTags" v-if="watch.condition || watchEdition(watch)!=='standard'">
                    <span v-if="watch.condition" class="catalogCondition">{{watch.condition}}</span>
                    <span v-if="watchEdition(watch)!=='standard'" class="catalogEdition">{{editionLabels[watchEdition(watch)]}}</span>
                </div>
                <div class="price"><WatchPrice :watch="watch"/></div>
                <span class="catalogView">View timepiece <ArrowUpRight/></span>
            </div>
        </a>
        <span v-if="photos.length>1" class="sr-only" role="status">{{photoAnnouncement}}</span>
        <div class="catalogCardActions">
            <ShareWatchButton :watch="watch" class="catalogShare" />
            <button class="catalogHeart" aria-label="Save watch" :aria-pressed="saved" @click="$emit('save')"><Heart :fill="saved?'black':'none'"/></button>
        </div>
    </article>
</template>
