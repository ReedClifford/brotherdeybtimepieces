<script setup>
import { computed } from 'vue';
const props = defineProps({ watch: { type: Object, required: true } });
const money = n => '₱' + Number(n).toLocaleString('en-PH');
const changed = computed(() => Number(props.watch.previous_price) > 0 && Number(props.watch.previous_price) !== Number(props.watch.price));
const reduced = computed(() => Number(props.watch.previous_price) > Number(props.watch.price));
</script>

<template>
    <span class="watchPrice">
        <strong>{{money(watch.price)}}</strong>
        <del v-if="changed" :aria-label="'Previous price '+money(watch.previous_price)">{{money(watch.previous_price)}}</del>
        <span v-if="changed" class="priceChange" :class="{reduced}">{{reduced ? 'Price reduced' : 'Price increased'}}</span>
    </span>
</template>

<style scoped>
.watchPrice{display:inline-flex;flex-wrap:wrap;align-items:baseline;gap:3px 9px;min-width:0;line-height:1.35}
.watchPrice strong{font-size:inherit;font-weight:650;white-space:nowrap}
.watchPrice del{font-size:.78em;color:#777;font-weight:450;white-space:nowrap;text-decoration:line-through}
.priceChange{font-size:10px;font-weight:600;color:#555;flex-basis:100%;line-height:1.2}
.priceChange.reduced{color:#166534}
</style>
