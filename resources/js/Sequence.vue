<script setup>
import { ref, onMounted, onUnmounted } from "vue";
const canvas = ref();
const last = 191;
const cache = new Map(),
    loading = new Set(),
    failed = new Set();
let target = 0,
    direction = 1,
    drawn = -1,
    raf,
    observer,
    track,
    ctx,
    stopped = false;
const motion = matchMedia("(prefers-reduced-motion: reduce)");
function schedule() {
    if (!raf && !stopped) raf = requestAnimationFrame(update);
}
// Keep compressed frames for reverse scrolling. Only nearby frames stay decoded.
const sources = new Map();
let lastTarget;
function travel() {
    return canvas.value.clientHeight * 0.64;
}
defineExpose({ travel });
function update(time) {
    raf = 0;
    const offset = Math.max(0, -track.getBoundingClientRect().top);
    const progress = motion.matches ? 0 : Math.min(1, offset / (travel() || 1));
    const step = innerWidth <= 760 || navigator.connection?.saveData ? 4 : 2;
    const next = Math.min(last, Math.round(progress * last / step) * step);
    canvas.value.style.transform = innerWidth > 760 && !motion.matches
        ? `translateY(${Math.min(offset, travel()) * 0.36}px)` : "";
    if (next !== target) direction = Math.sign(next - target);
    target = next;
    const stride = Math.abs(target - (lastTarget ?? target));
    lastTarget = target;
    const c = canvas.value;
    const ratio = Math.min(devicePixelRatio, 1.5);
    const w = Math.round(c.clientWidth * ratio),
        h = Math.round(c.clientHeight * ratio);
    if (stride || !track.style.getPropertyValue("--progress"))
        track.style.setProperty("--progress", target / last);
    if (w !== c.width || h !== c.height) {
        c.width = w;
        c.height = h;
        drawn = -1;
    }
    for (const [i, image] of cache) {
        if (Math.abs(i - target) > 14 && i !== 0) {
            image.close();
            cache.delete(i);
        }
    }
    // Decode the nearest frames first, favoring the scroll direction.
    for (let d = 0; d < (stride > 2 ? 2 : 6) && loading.size < 3; d++) {
        for (const i of [target + d * step * direction, target - d * step * direction]) {
            if (
                i < 0 ||
                i > last ||
                cache.has(i) ||
                loading.has(i) ||
                failed.has(i) ||
                loading.size >= 3
            )
                continue;
            if (motion.matches && i !== 0) continue;
            load(i);
        }
    }
    let best = cache.has(drawn) ? drawn : -1;
    for (const i of cache.keys())
        if (best < 0 || Math.abs(i - target) < Math.abs(best - target))
            best = i;
    if (best < 0 || best === drawn) return;
    const image = cache.get(best);
    const mobile = innerWidth <= 760;
    // Hold the close-up while the watch is intact, then ease out to fit the parts.
    const edge = Math.min(best, last - best);
    const t = Math.min(1, Math.max(0, (edge - 15) / 35));
    const zoom = 1 - t * t * (3 - 2 * t);
    const spread = Math.min(w * (mobile ? 1.15 : 1.05), h * 2.18);
    const closeUp = Math.min(
        w * (mobile ? 3.5 : 1.52),
        h * (mobile ? 1.52 : 2.02),
    );
    const width = Math.round(spread + (closeUp - spread) * zoom);
    const height = Math.round((width * image.height) / image.width);
    const x = Math.round(w * (0.5) - width / 2),
        y = Math.round(
            (h - height) / 2 - height * zoom * (mobile ? 0.105 : 0.067),
        );
    ctx.drawImage(image, x, y, width, height);
    // Extend the studio backdrop to fill different aspect ratios without distorting the watch.
    if (x > 0) ctx.drawImage(image, 0, 0, 1, image.height, 0, y, x, height);
    if (x + width < w)
        ctx.drawImage(
            image,
            image.width - 1,
            0,
            1,
            image.height,
            x + width,
            y,
            w - x - width,
            height,
        );
    if (y > 0 || y + height < h) {
        ctx.imageSmoothingEnabled = false;
        ctx.drawImage(c, 0, y, w, 1, 0, 0, w, y);
        ctx.drawImage(
            c,
            0,
            y + height - 1,
            w,
            1,
            0,
            y + height,
            w,
            h - y - height,
        );
    }
    ctx.imageSmoothingEnabled = true;
    drawn = best;
    const firstPaint = !c.dataset.frame;
    c.dataset.frame = best + 1;
    if (firstPaint) window.dispatchEvent(new Event("bd:ready"));
}
async function load(i) {
    loading.add(i);
    try {
        if (!sources.has(i)) {
            const r = await fetch(
                "/sequence/" + String(i + 1).padStart(3, "0") + ".jpg",
            );
            if (!r.ok) throw Error(r.status);
            sources.set(i, await r.blob());
            if (sources.size > 36) sources.delete(sources.keys().next().value);
        }
        const image = await createImageBitmap(sources.get(i));
        if (stopped) image.close();
        else cache.set(i, image);
    } catch {
        failed.add(i);
    } finally {
        loading.delete(i);
        schedule();
    }
}
onMounted(() => {
    track = canvas.value.closest(".track");
    ctx = canvas.value.getContext("2d", { alpha: false });
    observer = new ResizeObserver(schedule);
    observer.observe(canvas.value);
    window.addEventListener("scroll", schedule, { passive: true });
    motion.addEventListener("change", schedule);
    schedule();
});
onUnmounted(() => {
    stopped = true;
    observer.disconnect();
    window.removeEventListener("scroll", schedule);
    motion.removeEventListener("change", schedule);
    cancelAnimationFrame(raf);
    cache.forEach((image) => image.close());
});
</script>
<template>
    <canvas
        style="background-image: url(/sequence/001.jpg)"
        aria-hidden="true"
        ref="canvas"
    ></canvas>
</template>
