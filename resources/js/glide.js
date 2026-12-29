// Animate only explicit navigation. Wheel, keyboard and touch scrolling stay native.
let active;
export function cancelScroll() {
    if (!active) return;
    cancelAnimationFrame(active.frame);
    active.listeners.abort();
    active = null;
}

export function glide(destination, complete, startAt = window.scrollY) {
    cancelScroll();
    const start = startAt;
    const end = () =>
        Math.max(
            0,
            Math.min(
                destination(),
                document.documentElement.scrollHeight - innerHeight,
            ),
        );
    const finish = end();
    const distance = Math.abs(finish - start);
    const duration = Math.min(880, 280 + Math.sqrt(distance) * 11);
    const move = (top) => window.scrollTo({ top, behavior: "instant" });
    if (
        distance < 2 ||
        matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
        move(end());
        complete?.();
        return;
    }
    const listeners = new AbortController();
    const options = { passive: true, signal: listeners.signal };
    for (const event of [
        "wheel",
        "touchstart",
        "pointerdown",
        "popstate",
        "pagehide",
    ]) {
        window.addEventListener(event, cancelScroll, options);
    }
    window.addEventListener(
        "keydown",
        (e) => {
            if (
                [
                    "ArrowUp",
                    "ArrowDown",
                    "PageUp",
                    "PageDown",
                    "Home",
                    "End",
                    " ",
                    "Escape",
                    "Tab",
                ].includes(e.key)
            )
                cancelScroll();
        },
        options,
    );
    let began;
    function tick(now) {
        began ??= now;
        const t = Math.min(1, (now - began) / duration);
        // Smooth acceleration and deceleration, with zero velocity at either end.
        const eased = t * t * t * (10 + t * (-15 + 6 * t));
        move(start + (finish - start) * eased);
        if (t < 1) active.frame = requestAnimationFrame(tick);
        else {
            move(end());
            cancelScroll();
            complete?.();
        }
    }
    active = { listeners, frame: requestAnimationFrame(tick) };
}
