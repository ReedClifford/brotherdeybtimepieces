<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import { Plus, ExternalLink, MessageSquareText } from 'lucide-vue-next';
import { notifySaved } from './notifications';

const platforms = { facebook: 'Facebook', instagram: 'Instagram', tiktok: 'TikTok' };
const socials = ref({ facebook: '', instagram: '', tiktok: '' });
const faqs = ref([]), loading = ref(true), loadError = ref(''), busy = ref(false), error = ref(''), editorOpen = ref(false);
const blank = () => ({ question: '', answer: '', sort_order: 0, published: true });
const draft = ref(blank());
const publishedCount = computed(() => faqs.value.filter(f => Number(f.published)).length);
const message = e => Object.values(e.response?.data?.errors || {}).flat().join(' ') || e.response?.data?.message || 'Unable to save. Please try again.';

async function load() {
    loading.value = true;
    loadError.value = '';
    try {
        const {data} = await axios.get('/storefront/manage');
        faqs.value = data.faqs || [];
        socials.value = Object.fromEntries(Object.keys(platforms).map(p => [p, data.socials?.[p] || '']));
    } catch { loadError.value = 'Unable to load storefront settings.'; }
    finally { loading.value = false; }
}
onMounted(load);
function edit(faq) {
    error.value = '';
    draft.value = faq ? { ...faq, published: !!Number(faq.published) } : { ...blank(), sort_order: Math.min(9999, Math.max(0, ...faqs.value.map(f => Number(f.sort_order))) + 1) };
    editorOpen.value = true;
}
async function saveSocials() {
    if (busy.value) return;
    busy.value = true; error.value = '';
    try {
        await axios.post('/storefront/socials', socials.value);
        notifySaved('Social links saved');
    } catch (e) { error.value = message(e); }
    finally { busy.value = false; }
}
async function saveFaq() {
    if (busy.value) return;
    busy.value = true; error.value = '';
    try {
        const {data} = await axios.post('/storefront/faq', draft.value);
        const updated = { ...draft.value, id: data.id };
        faqs.value = [...faqs.value.filter(f => f.id !== updated.id), updated].sort((a,b) => a.sort_order-b.sort_order || a.id-b.id);
        editorOpen.value = false;
        notifySaved('FAQ saved');
    } catch (e) { error.value = message(e); }
    finally { busy.value = false; }
}
async function removeFaq(faq) {
    if (busy.value || !window.confirm('Delete this FAQ? It will be removed from the storefront.')) return;
    busy.value = true; error.value = '';
    try {
        await axios.delete('/storefront/faq/' + faq.id);
        faqs.value = faqs.value.filter(f => f.id !== faq.id);
        if (draft.value.id === faq.id) editorOpen.value = false;
        notifySaved('FAQ deleted');
    } catch (e) { error.value = message(e); }
    finally { busy.value = false; }
}
</script>

<template>
    <div class="contentSettings">
        <p v-if="loading" role="status">Loading storefront settings…</p>
        <div v-else-if="loadError" class="workspaceEmpty"><p role="alert">{{loadError}}</p><button class="outlineBtn" @click="load">Try again</button></div>
        <template v-else>
            <section class="contentSettingsCard">
                <h3>Social media links</h3><p>Enter your official profile URLs. Empty links are hidden from the storefront.</p>
                <form @submit.prevent="saveSocials" class="socialSettingsForm">
                    <label v-for="(label, platform) in platforms" :key="platform">{{label}}<input type="url" v-model.trim="socials[platform]" maxlength="2048" :placeholder="'https://www.' + platform + '.com/…'" :disabled="busy"/></label>
                    <button class="pill" :disabled="busy">Save social links</button>
                </form>
            </section>
            <section class="contentSettingsCard">
                <div class="row flex-wrap gap-3"><div><h3>Frequently asked questions</h3><p>{{publishedCount}} published · {{faqs.length}} total</p></div><button class="pill" @click="edit()" :disabled="busy"><Plus/> Add FAQ</button></div>
                <form v-if="editorOpen" class="faqEditor" @submit.prevent="saveFaq">
                    <h4>{{draft.id ? 'Edit FAQ' : 'New FAQ'}}</h4>
                    <label>Question<input required maxlength="255" v-model.trim="draft.question" :disabled="busy" placeholder="Enter a question" /></label>
                    <label>Answer<textarea required rows="5" maxlength="5000" v-model.trim="draft.answer" :disabled="busy" placeholder="Enter your answer" /></label>
                    <label>Display order<input type="number" v-model.number="draft.sort_order" min="0" max="9999" required :disabled="busy"/></label>
                    <label class="faqPublish"><input type="checkbox" v-model="draft.published" :disabled="busy"/> Publish on storefront</label>
                    <div class="row justify-end gap-2"><button type="button" class="outlineBtn" @click="editorOpen=false" :disabled="busy">Cancel</button><button class="pill" :disabled="busy">Save FAQ</button></div>
                </form>
                <div v-if="!faqs.length && !editorOpen" class="workspaceEmpty"><MessageSquareText/><h3>No FAQs yet</h3><p>Add your first question and answer.</p></div>
                <div v-for="faq in faqs" :key="faq.id" class="faqAdminRow">
                    <div><div class="faqAdminMeta"><span>{{Number(faq.published) ? 'Published' : 'Draft'}}</span><span>Order {{faq.sort_order}}</span></div><h4>{{faq.question}}</h4><p>{{faq.answer}}</p></div>
                    <div class="faqAdminActions"><button class="outlineBtn" :disabled="busy" @click="edit(faq)">Edit</button><button class="outlineBtn faqDelete" :disabled="busy" @click="removeFaq(faq)">Delete</button></div>
                </div>
                <a href="/#faqs" target="_blank" rel="noopener" class="faqPreviewLink">View storefront FAQs <ExternalLink/></a>
            </section>
            <p v-if="error" role="alert" class="contentSettingsError">{{error}}</p>
        </template>
    </div>
</template>
