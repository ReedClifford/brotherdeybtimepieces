<script setup>
import { mediaUrl } from "./media";
import { ref, watch } from "vue";
import { Watch } from "lucide-vue-next";
const props=defineProps({w:Object,eager:Boolean});
const failed=ref(false);
watch(()=>props.w?.photo,()=>failed.value=false);
</script>
<template>
    <div class="photo">
        <div v-if="/^demo(?:[0-9]|1[0-9]|2[0-4])$/.test(w?.photo || '')" class="demoSprite"
            role="img" :aria-label="w.model || 'Illustrative watch'"
            :style="{ backgroundImage: 'url(/demo-watches.png)', backgroundSize: '500% 500%', backgroundPosition: (Number(w.photo.slice(4))%5*25)+'% '+(Math.floor(Number(w.photo.slice(4))/5)*25)+'%' }">
        </div>
        <div
            v-else-if="w?.photo?.startsWith('grid')"
            :style="{
                backgroundImage: 'url(/grid.png)',
                backgroundSize: '200%',
                backgroundPosition: [
                    'left top',
                    'right top',
                    'left bottom',
                    'right bottom',
                ][w.photo[4]],
            }"
        ></div>
        <img v-else-if="w?.photo && !failed" :src="mediaUrl(w.photo)" :alt="w.model || w.title || 'Watch photo'" :loading="eager?'eager':'lazy'" decoding="async" @error="failed=true"/>
        <span v-else class="photoFallback"><Watch/> Photo unavailable</span>
    </div>
</template>
