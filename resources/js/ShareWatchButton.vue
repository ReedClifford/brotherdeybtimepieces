<script setup>
import { ref } from 'vue';
import { Share2 } from 'lucide-vue-next';
import { notifySaved } from './notifications';

const props = defineProps({ watch: { type: Object, required: true } });
const busy = ref(false);

async function share() {
    if (busy.value) return;
    const url = new URL('/watches/' + props.watch.id, location.origin).href;
    const data = { title: `${props.watch.brand} ${props.watch.model}`, url };
    busy.value = true;
    try {
        if (typeof navigator.share === 'function') {
            try {
                await navigator.share(data);
                return;
            } catch (error) {
                if (error?.name === 'AbortError') return;
                // Fall back to copying if the native share sheet is unavailable.
            }
        }
        try {
            await navigator.clipboard.writeText(url);
            notifySaved('Watch link copied');
        } catch {
            // Also support HTTP development environments and denied clipboard permissions.
            window.prompt('Copy this watch link:', url);
        }
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <button type="button" aria-label="Share watch" title="Share watch link" :disabled="busy" @click.stop="share"><Share2 /></button>
</template>
