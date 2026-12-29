<script setup>
import { ref, onMounted, onUnmounted } from "vue";
const canvas = ref();
const last = 191;
const cache = new Map(), sources = new Map(), loading = new Set(), failed = new Set();
const anchors = Array.from(new Set([0, ...Array.from({length:11}, (_, i) => (i + 1) * 16), last]));
const motion = matchMedia("(prefers-reduced-motion: reduce)");
const network = navigator.connection;
const controller = new AbortController();
let raf = 0, observer, visibility, track, ctx, stopped = false, visible = true;
let trackTop = 0, distance = 1, width = 0, height = 0, mobile = false;
let position = 0, target = 0, direction = 1, drawn = -1, lastTime = 0;
let previousProgress = -1, previousTransform = "", velocity = 0;

function travel() {
    return canvas.value ? canvas.value.clientHeight * 0.64 : distance;
}
defineExpose({ travel });

function schedule() {
    if (!raf && visible && !stopped) raf = requestAnimationFrame(update);
}

// Geometry is measured only when the canvas changes size, not during scroll.
function measure() {
    if (stopped) return;
    const c = canvas.value;
    trackTop = track.getBoundingClientRect().top + window.scrollY;
    distance = Math.max(1, c.clientHeight * 0.64);
    mobile = innerWidth <= 760;
    const ratio = Math.min(devicePixelRatio, mobile ? 1.35 : 1.5);
    const w = Math.max(1, Math.round(c.clientWidth * ratio));
    const h = Math.max(1, Math.round(c.clientHeight * ratio));
    if (w !== width || h !== height) {
        width = c.width = w;
        height = c.height = h;
        drawn = -1;
    }
    schedule();
}

function frameAt(progress, step) {
    return Math.min(last, Math.max(0, Math.round(progress / step) * step));
}

function buffer(wanted, exact, ahead, step) {
    const saveData = network?.saveData;
    const reduced = motion.matches;
    // Keep a sparse set of decoded keyframes and a bounded nearby cache for
    // immediate feedback on long scrolls and reversals.
    const radius = mobile ? 14 : 11;
    for (const [i, image] of cache) {
        if (i !== drawn && i !== 0 && (saveData || !anchors.includes(i)) &&
            Math.min(Math.abs(i - exact), Math.abs(i - wanted), Math.abs(i - ahead)) > radius) {
            image.close();
            cache.delete(i);
        }
    }
    const candidates = reduced ? [0] : ahead !== exact ? [ahead, exact, wanted] : [wanted, exact];
    if (!reduced) {
        const count = saveData ? 1 : Math.abs(ahead - exact) > step * 3 ? 2 : 4;
        for (let d = 1; d <= count; d++) {
            candidates.push(ahead + d * step * direction, exact + d * step * direction, exact - d * step * direction);
        }
        // Start the first frame and nearby detail first, then warm sparse
        // anchors in the background on normal connections.
        if (!cache.size && exact === 0) candidates.unshift(0);
        if (!saveData && cache.size) {
            candidates.push(...anchors.slice().sort((a, b) => Math.abs(a - exact) - Math.abs(b - exact)));
        }
    }
    const limit = mobile ? 3 : 4;
    for (const i of new Set(candidates)) {
        if (loading.size >= limit) break;
        if (i < 0 || i > last || cache.has(i) || loading.has(i) || failed.has(i)) continue;
        load(i);
    }
}

function update(time) {
    raf = 0;
    const offset = Math.max(0, window.scrollY - trackTop);
    const next = motion.matches ? 0 : Math.min(last, offset / distance * last);
    const delta = next - target;
    if (delta) direction = Math.sign(delta);
    target = next;

    // Time-based easing takes the edge off irregular wheel/touch events
    // while leaving native page scrolling untouched.
    const dt = lastTime ? Math.min(64, time - lastTime) : 16.7;
    lastTime = time;
    velocity = delta ? .35 * velocity + .65 * delta / Math.max(8, dt) : velocity * Math.exp(-dt / 55);
    if (motion.matches || Math.abs(target - position) < 0.25) position = target;
    else position += (target - position) * (1 - Math.exp(-dt / 38));
    const progress = position / last;
    if (Math.abs(progress - previousProgress) > 0.0005 || progress === 0 || progress === 1) {
        if (progress !== previousProgress) track.style.setProperty("--progress", progress);
        previousProgress = progress;
    }
    const transform = !mobile && !motion.matches
        ? `translate3d(0,${progress * distance * 0.36}px,0)` : "";
    if (transform !== previousTransform) {
        canvas.value.style.transform = transform;
        previousTransform = transform;
    }

    const step = network?.saveData ? 4 : mobile ? 2 : 1;
    const wanted = frameAt(position, step), exact = frameAt(target, step);
    const ahead = frameAt(target + Math.max(-22, Math.min(22, velocity * 110)), step);
    buffer(wanted, exact, ahead, step);
    let best = -1;
    // Favor the already buffered frame closest to current eased progress.
    // Reduced-motion viewers must never be shown a moving frame.
    for (const i of cache.keys()) {
        if (motion.matches && i !== 0) continue;
        if (best < 0 || Math.abs(i - wanted) < Math.abs(best - wanted)) best = i;
    }
    if (best >= 0 && best !== drawn) draw(best);
    if (position !== target) schedule();
}

function draw(best) {
    const c = canvas.value, image = cache.get(best);
    const w = width, h = height;
    // Hold the close-up while the watch is intact, then ease out to fit the parts.
    const edge = Math.min(best, last - best);
    const t = Math.min(1, Math.max(0, (edge - 15) / 35));
    const zoom = 1 - t * t * (3 - 2 * t);
    const spread = Math.min(w * (mobile ? 1.15 : 1.05), h * 2.18);
    const closeUp = Math.min(w * (mobile ? 3.5 : 1.52), h * (mobile ? 1.52 : 2.02));
    const dw = Math.round(spread + (closeUp - spread) * zoom);
    const dh = Math.round(dw * image.height / image.width);
    const x = Math.round((w - dw) / 2);
    const y = Math.round((h - dh) / 2 - dh * zoom * (mobile ? 0.105 : 0.067));

    // Extend the studio background directly from the image's edge pixels;
    // avoid reading and redrawing the large canvas into itself every frame.
    const right = x + dw, bottom = y + dh;
    ctx.imageSmoothingEnabled = false;
    if (x > 0) ctx.drawImage(image, 0, 0, 1, image.height, 0, y, x, dh);
    if (right < w) ctx.drawImage(image, image.width - 1, 0, 1, image.height, right, y, w - right, dh);
    function extendRow(sourceY, dy, height) {
        if (height <= 0) return;
        ctx.drawImage(image, 0, sourceY, image.width, 1, x, dy, dw, height);
        if (x > 0) ctx.drawImage(image, 0, sourceY, 1, 1, 0, dy, x, height);
        if (right < w) ctx.drawImage(image, image.width - 1, sourceY, 1, 1, right, dy, w - right, height);
    }
    extendRow(0, 0, y);
    extendRow(image.height - 1, bottom, h - bottom);
    ctx.imageSmoothingEnabled = true;
    ctx.drawImage(image, x, y, dw, dh);
    drawn = best;
    const firstPaint = !c.dataset.frame;
    c.dataset.frame = best + 1;
    if (firstPaint) window.dispatchEvent(new Event("bd:ready"));
}

async function load(i) {
    loading.add(i);
    try {
        if (!sources.has(i)) {
            const r = await fetch("/sequence/" + String(i + 1).padStart(3, "0") + ".jpg", {
                signal: controller.signal,
                priority: i === 0 ? "high" : "auto",
            });
            if (!r.ok) throw Error(r.status);
            sources.set(i, await r.blob());
            if (sources.size > 48) sources.delete(sources.keys().next().value);
        }
        // Decode a smaller bitmap on mobile to reduce memory and canvas work.
        const blob = sources.get(i);
        const bitmap = mobile
            ? await createImageBitmap(blob, {resizeWidth: 960, resizeQuality: "medium"}).catch(() => createImageBitmap(blob))
            : await createImageBitmap(blob);
        if (stopped) bitmap.close();
        else cache.set(i, bitmap);
    } catch {
        if (!stopped) failed.add(i);
    } finally {
        loading.delete(i);
        schedule();
    }
}

onMounted(() => {
    track = canvas.value.closest(".track");
    ctx = canvas.value.getContext("2d", { alpha: false });
    observer = new ResizeObserver(measure);
    observer.observe(canvas.value);
    visibility = new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        lastTime = 0;
        if (visible) schedule();
        else {
            cancelAnimationFrame(raf);
            raf = 0;
        }
    }, {rootMargin: "150px 0px"});
    visibility.observe(track);
    window.addEventListener("scroll", schedule, { passive: true });
    window.addEventListener("resize", measure, { passive: true });
    motion.addEventListener("change", schedule);
    measure();
});
onUnmounted(() => {
    stopped = true;
    controller.abort();
    observer.disconnect();
    visibility.disconnect();
    window.removeEventListener("scroll", schedule);
    window.removeEventListener("resize", measure);
    motion.removeEventListener("change", schedule);
    cancelAnimationFrame(raf);
    cache.forEach(image => image.close());
    cache.clear();
    sources.clear();
});
</script>
<template>
    <canvas
        style="background-image: url(/sequence/001.jpg)"
        aria-hidden="true"
        ref="canvas"
    ></canvas>
</template>
