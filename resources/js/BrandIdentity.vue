<script setup>
import { ref } from 'vue';
const source = ref('/bd-logo-new.png');
const approved = ref(true);
function fallback() { approved.value = false; source.value = '/bd-logo.jpeg'; }
</script>

<template>
    <img v-if="approved" :src="source" class="approvedLogo" alt="Brother Deyb Timepieces" @error="fallback"/>
    <template v-else>
        <span class="brandMark"><img :src="source" alt="" /></span><span class="brandName">Brother Deyb<small>Timepieces</small></span>
    </template>
</template>
