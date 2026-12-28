<script setup>
import { ref, computed } from "vue";
const props = defineProps(["code"]);
const link = computed(() => location.origin + "/track#" + props.code);
const copied = ref(false),
    manual = ref();
async function copy() {
    try {
        await navigator.clipboard.writeText(link.value);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        manual.value.hidden = false;
        manual.value.select();
    }
}
</script>
<template>
    <div class="tracking">
        <button type="button" class="underline" @click="copy">
            {{ copied ? "Link copied ✓" : "Copy tracking link" }}
        </button>
        <a :href="link" target="_blank" rel="noreferrer" class="underline"
            >View ↗</a
        >
        <input
            hidden
            readonly
            aria-label="Tracking link"
            :value="link"
            ref="manual"
        />
    </div>
</template>
<style scoped>
.tracking {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    font-size: 13px;
    margin: 10px 0;
}
input[hidden] {
    display: none;
}
</style>
