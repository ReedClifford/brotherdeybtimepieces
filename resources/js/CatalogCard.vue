<script setup>
import { computed } from 'vue';
import { Heart, ArrowUpRight } from 'lucide-vue-next';
import Photo from './Photo.vue';
import WatchPrice from './WatchPrice.vue';
import { editionLabels, watchEdition } from './watchEdition';
import { caseSize, watchMovement, watchAvailability } from './watchInfo';
const props = defineProps({ watch: {type:Object, required:true}, saved:Boolean });
defineEmits(['save']);
const availability = computed(() => watchAvailability(props.watch));
const summary = computed(() => [watchMovement(props.watch), caseSize(props.watch) ? caseSize(props.watch) + ' mm' : ''].filter(Boolean).join(' · ') || props.watch.details);
</script>

<template>
    <article class="relative catalogCard">
        <a class="catalogCardLink group" :href="'/watches/' + watch.id">
            <div class="catalogMedia">
                <Photo :w="watch" />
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
        <button class="catalogHeart" aria-label="Save watch" :aria-pressed="saved" @click="$emit('save')"><Heart :fill="saved?'black':'none'"/></button>
    </article>
</template>
