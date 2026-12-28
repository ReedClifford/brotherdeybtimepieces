<script setup>
import { mediaUrl } from "./media";
import axios from "axios";
import { ref, onMounted, onUnmounted, nextTick } from "vue";
import { Pause, Play, ArrowRight, ArrowLeft, X } from "lucide-vue-next";
const posts = ref([]),
    rail = ref(),
    dialog = ref(),
    active = ref(),
    index = ref(0),
    failed = ref(false), loading = ref(true);
const paused = ref(matchMedia("(prefers-reduced-motion: reduce)").matches);
let frame,
    last = 0,
    pos = 0,
    hold = false,
    until = 0;
function loop(time) {
    const el = rail.value;
    if (
        el &&
        !paused.value &&
        !hold &&
        !active.value &&
        time > until &&
        el.getBoundingClientRect().top < innerHeight &&
        el.getBoundingClientRect().bottom > 0
    ) {
        const cycle = el.children[posts.value.length].offsetLeft;
        pos = (pos + Math.min(time - last, 50) * 0.035) % cycle;
        el.scrollLeft = pos;
    }
    last = time;
    frame = requestAnimationFrame(loop);
}
function step(dir) {
    const el = rail.value,
        cycle = el.children[posts.value.length].offsetLeft;
    pos = (pos + dir * el.children[1].offsetLeft + cycle) % cycle;
    el.scrollLeft = pos;
    until = performance.now() + 2500;
}
function view(post) {
    active.value = post;
    index.value = 0;
    nextTick(() => {
        dialog.value.showModal();
        dialog.value.scrollTop = 0;
    });
}
function move(dir) {
    const n = active.value.photos.length;
    index.value = (index.value + dir + n) % n;
}
let start;
async function loadPosts() {
    loading.value=true;failed.value=false;
    cancelAnimationFrame(frame);
    try {
        const { data } = await axios.get("/transactions");
        posts.value = data.map((p) => {
            let gallery=[];try { const g=JSON.parse(p.gallery||"[]"); if(Array.isArray(g))gallery=g; } catch {}
            return {...p,photos:[p.photo,...gallery].filter(Boolean)};
        });
        if (posts.value.length > 1 && dialog.value)
            frame = requestAnimationFrame(loop);
    } catch {
        failed.value = true;
    } finally {loading.value=false;}
}
onMounted(loadPosts);
onUnmounted(() => cancelAnimationFrame(frame));
</script>
<template>
    <section id="transactions">
        <div class="row flex-wrap gap-4">
            <div><h2>Recent transactions</h2><p class="galleryLead">Timepieces that found their next owner.</p></div>
            <div class="flex gap-2 items-center">
                <template v-if="posts.length > 1"
                    ><button
                        class="circle"
                        aria-label="Previous transaction"
                        @click="step(-1)"
                    >
                        <ArrowLeft /></button
                    ><button
                        class="circle"
                        :aria-label="
                            paused ? 'Play carousel' : 'Pause carousel'
                        "
                        @click="paused = !paused"
                    >
                        <Play v-if="paused" /><Pause v-else /></button
                    ><button
                        class="circle"
                        aria-label="Next transaction"
                        @click="step(1)"
                    >
                        <ArrowRight /></button
                ></template>
            </div>
        </div>
        <p v-if="loading" role="status">Loading recent transactions…</p>
        <div v-else-if="failed" class="galleryFallback"><p>Unable to load transactions.</p><button class="outlineBtn" @click="loadPosts">Try again</button></div>
        <div v-else-if="!posts.length" class="galleryFallback"><p>No public transactions yet.</p></div>
        <div
            v-if="posts.length"
            ref="rail"
            class="highlights"
            @mouseenter="hold = true"
            @mouseleave="hold = false"
            @touchstart="
                start = $event.touches[0].clientX;
                hold = true;
            "
            @touchcancel="hold = false"
            @touchend="
                hold = false;
                if (
                    posts.length > 1 &&
                    Math.abs($event.changedTouches[0].clientX - start) > 40
                )
                    step($event.changedTouches[0].clientX < start ? 1 : -1);
            "
        >
            <component
                :is="post.facebook_url ? 'a' : 'button'"
                v-for="(post, i) in posts.length === 1
                    ? posts
                    : [...posts, ...posts, ...posts]"
                :key="i"
                :tabindex="i < posts.length ? 0 : -1"
                :aria-hidden="i >= posts.length"
                :href="post.facebook_url || undefined"
                :target="post.facebook_url ? '_blank' : undefined"
                :rel="post.facebook_url ? 'noopener noreferrer' : undefined"
                @focus="hold = true"
                @blur="hold = false"
                @click="!post.facebook_url && view(post)"
            >
                <img :src="mediaUrl(post.photo)" loading="lazy" alt="" />
                <small>{{ post.date }}</small>
                <h3>{{ post.title }}</h3>
                <p>{{ post.caption }}</p>
                <span class="storyLink">{{post.facebook_url ? 'View on Facebook' : 'View story'}} <ArrowRight/></span>
            </component>
        </div>
    </section>
    <dialog
        ref="dialog"
        class="sheetModal story"
        aria-label="Transaction details"
        @click.self="dialog.close()"
        @close="active = null"
        @keydown.left.prevent="move(-1)"
        @keydown.right.prevent="move(1)"
    >
        <div class="panel" v-if="active">
            <div class="modalHead">
                <div>
                    <small>{{ active.date }}</small>
                    <h2>{{ active.title }}</h2>
                </div>
                <button aria-label="Close" @click="dialog.close()">
                    <X />
                </button>
            </div>
            <img :src="mediaUrl(active.photos[index])" :alt="active.title" />
            <div v-if="active.photos.length > 1" class="row my-3 mediaControls">
                <button aria-label="Previous picture" @click="move(-1)">
                    <ArrowLeft /></button
                >{{ index + 1 }} / {{ active.photos.length
                }}<button aria-label="Next picture" @click="move(1)">
                    <ArrowRight />
                </button>
            </div>

            <p class="whitespace-pre-wrap">{{ active.caption }}</p>
        </div>
    </dialog>
</template>
<style scoped>
section {
    padding: 5vw var(--pad);
    border-top: 1px solid #eee;
}
.highlights {
    display: flex;
    gap: 20px;
    overflow: hidden;
    position: relative;
    touch-action: pan-y;
    margin-top: 28px;
}
.highlights button, .highlights a {
    flex: 0 0 32%;
    min-width: 0;
    text-align: left;
    align-self: flex-start;
}
.highlights img {
    aspect-ratio: 4/3;
    width: 100%;
    object-fit: cover;
    border-radius: 14px;
    margin-bottom: 20px;
}
.highlights p,
.highlights h3 {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.panel img {
    width: 100%;
    max-height: 55vh;
    object-fit: contain;
}
.panel {
    overflow-wrap: anywhere;
}
@media (max-width: 760px) {
    section {
        padding-block: 40px;
    }
    .highlights button, .highlights a {
        flex-basis: 82%;
    }
    .outlineBtn {
        font-size: 13px;
    }
}
</style>
