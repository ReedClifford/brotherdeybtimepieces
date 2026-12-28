<script setup>
import ArrivalDate from "./ArrivalDate.vue";
import PaymentStatus from "./PaymentStatus.vue";
import { ref, computed, onMounted, onUnmounted, nextTick } from "vue";
import Photo from "./Photo.vue";
import BrandIdentity from "./BrandIdentity.vue";
import {
    RefreshCw,
    LockKeyhole,
    ArrowUpRight,
    Check,
    Download,
    Copy,
    Search,
} from "lucide-vue-next";
const downloading = ref(false);
const downloadError = ref("");
async function downloadInvoice() {
    if (downloading.value) return;
    downloading.value = true;
    downloadError.value = "";
    const code = order.value.code;
    try {
        const { data } = await axios.post(
            "/preorder-invoice",
            { code },
            { responseType: "blob" },
        );
        if (data.type !== "application/pdf")
            throw new Error("Unexpected file type");
        const link = document.createElement("a");
        link.href = URL.createObjectURL(data);
        link.download = "Invoice-" + code + ".pdf";
        document.body.append(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    } catch {
        downloadError.value =
            "Unable to download the invoice. Refresh your order and try again.";
    } finally {
        downloading.value = false;
    }
}
const photoURL = ref("");
function clearPhoto() {
    if (photoURL.value) URL.revokeObjectURL(photoURL.value);
    photoURL.value = "";
}
import axios from "axios";
const order = ref(),
    error = ref(""),
    busy = ref(false);
const money = (n) => "₱" + n.toLocaleString("en-PH");
const codeInput = ref(location.hash.slice(1));
const orderStage = o => o.fulfillment_status || (o.status === "Ready" ? "Ready" : "Awaiting arrival");
const paidAmount = computed(()=>!order.value?0:order.value.status==="Paid"?order.value.price:order.value.payments?.length?order.value.payments.reduce((n,p)=>n+Number(p.amount),0):Number(order.value.deposit||0));
const paidPercent = computed(()=>order.value?.price?Math.min(100,Math.max(0,Math.round(paidAmount.value/order.value.price*100))):0);
const copyState = ref("");
const contactCopyState = ref("");
const showContactDraft = ref(false);
const contactMessage = computed(() => {
    const o = order.value;
    if (!o) return "";
    const purpose = o.status === "Cancelled"
        ? "I'd like to ask about my cancelled pre-order."
        : o.status === "Pending"
            ? "I'd like to confirm my pre-order and ask for payment instructions."
            : orderStage(o) === "Handed over"
                ? "I'd like to ask about my completed pre-order."
                : orderStage(o) === "Ready"
                    ? "I'd like to coordinate the handover of my pre-ordered watch."
                    : "I'd like to follow up on my pre-order.";
    return `Hi Brother Deyb! ${purpose}\n\nWatch: ${o.item}\nTracking code: ${o.code}\n\nThank you!`;
});
const contactUrl = computed(() =>
    "https://m.me/BrotherDeybTimepiece?text=" + encodeURIComponent(contactMessage.value),
);
async function copyContactMessage() {
    const message = contactMessage.value;
    try {
        await navigator.clipboard.writeText(message);
        if (message !== contactMessage.value) return;
        contactCopyState.value = "Message copied. If Messenger opens with a blank chat, just paste it.";
        showContactDraft.value = false;
    } catch {
        if (message !== contactMessage.value) return;
        contactCopyState.value = "If Messenger opens with a blank chat, copy this message and paste it.";
        showContactDraft.value = true;
    }
}
async function copyTracking() {
    try {await navigator.clipboard.writeText(location.href);copyState.value="Tracking link copied";}
    catch {copyState.value="Select and copy the address from your browser.";}
}
function changeOrder() {
    if(busy.value||downloading.value)return;
    history.replaceState(null,"",location.pathname);
    order.value=null;codeInput.value="";error.value="";copyState.value="";clearPhoto();
    nextTick(()=>document.getElementById("tracking-code")?.focus());
}
function findOrder() {
    const code = codeInput.value.trim().split("#").pop().trim().toUpperCase();
    if (!code) { error.value = "Enter your tracking code."; return; }
    if (location.hash.slice(1) === code) refresh();
    else location.hash = code;
}
const labels = {
    Pending: "Awaiting downpayment",
    Processing: "Processing",
    Ready: "Ready for fulfillment",
    Paid: "Paid in full",
    Cancelled: "Cancelled",
};
async function refresh() {
    if (busy.value) return;
    const code = location.hash.slice(1);
    contactCopyState.value = "";
    showContactDraft.value = false;
    codeInput.value = code;
    if (!code) { order.value = null; error.value = ""; clearPhoto(); return; }
    downloadError.value = "";
    busy.value = true;
    error.value = "";
    try {
        const { data } = await axios.post("/preorder-status", { code });
        clearPhoto();
        order.value = data;
        if (data.photo === "private") {
            try {
                const response = await axios.post(
                    "/preorder-photo",
                    { code },
                    { responseType: "blob" },
                );
                photoURL.value = URL.createObjectURL(response.data);
            } catch {
                error.value = "Photo unavailable. Refresh to retry.";
            }
        }
    } catch (e) {
        clearPhoto();
        order.value = null;
        error.value =
            e.response?.status === 429
                ? "Too many requests. Please wait a minute."
                : e.response?.status === 404 ? "No pre-order found. Check the link or contact the store." : "Unable to check your order. Please try again.";
    } finally {
        busy.value = false;
        if (code !== location.hash.slice(1)) refresh();
    }
}
onMounted(() => {
    refresh();
    window.addEventListener("hashchange", refresh);
});
onUnmounted(clearPhoto);
onUnmounted(() => window.removeEventListener("hashchange", refresh));
</script>
<template>
    <header class="row">
        <a href="/" class="logo"><BrandIdentity/></a
        ><a href="/#collection">Shop watches ↗</a>
    </header>
    <main class="trackingPage">
        <div class="row top">
            <small>Pre-order tracking</small
            ><button v-if="order || busy" :disabled="busy" @click="refresh">
                <RefreshCw :size="16" /> {{ busy ? "Checking…" : "Refresh" }}
            </button>
        </div>
        <form v-if="!order" class="trackingLookup" @submit.prevent="findOrder">
            <h2>Track your watch</h2>
            <p>Enter your private transaction code or paste your tracking link.</p>
            <label for="tracking-code">Tracking code</label>
            <input id="tracking-code" required autocomplete="off" spellcheck="false" v-model="codeInput" placeholder="BD-… or tracking link"/>
            <button class="pill" :disabled="busy">{{busy?'Checking…':'Find pre-order'}}</button>
            <div class="trackingHelp"><LockKeyhole/><span>Your private code is in your order confirmation. Only share the link with someone you trust.</span></div>
        </form>
        <p role="alert">{{ error }}</p>
        <template v-if="order">
            <div class="trackingTitle"><div><h2>{{ order.customer }}</h2><p class="reference">{{ order.code }} · Ordered {{ order.ordered }}</p></div><div class="trackingTools"><button class="outlineBtn" :disabled="busy" @click="copyTracking"><Copy/> Copy link</button><button class="outlineBtn" :disabled="busy||downloading" @click="changeOrder"><Search/> Find another order</button></div></div><p v-if="copyState" role="status">{{copyState}}</p>
            <div class="sheet">
                <section class="visual">
                    <img v-if="photoURL" :src="photoURL" :alt="order.item" />
                    <Photo
                        v-else-if="order.photo && order.photo !== 'private'"
                        :w="{ model: order.item, photo: order.photo }"
                    />
                    <h3>{{ order.item }}</h3>
                </section>
                <section class="payment" :data-status="order.status">
                    <PaymentStatus :status="order.status" />
                    <h3
                        v-if="
                            order.status !== 'Paid' &&
                            order.status !== 'Cancelled'
                        "
                    >
                        {{ labels[order.status] }}
                    </h3>
                    <div class="timeline" v-if="order.status !== 'Cancelled'" aria-label="Payment progress">
                        <div class="done"><span></span>Requested</div>
                        <div :class="{done:order.deposit>0 || order.status==='Paid'}"><span></span>{{order.deposit>0?'DP received':'Payment'}}</div>
                        <div :class="{done:order.status==='Paid'}"><span></span>Fully paid</div>
                    </div>
                    <div v-if="order.status!=='Cancelled'" class="paymentProgress"><div><span>Amount paid</span><b>{{paidPercent}}%</b></div><div class="paymentProgressTrack" role="progressbar" aria-label="Order paid" :aria-valuenow="paidPercent" aria-valuemin="0" aria-valuemax="100"><i :style="{width:paidPercent+'%'}"></i></div><p>{{money(paidAmount)}} paid toward {{money(order.price)}}</p></div>
                    <div v-if="order.status!=='Cancelled'" class="fulfillmentBox">
                        <small>Fulfillment</small><strong>{{orderStage(order)}}</strong>
                        <div class="fulfillmentSteps" aria-label="Fulfillment progress"><span v-for="(s,i) in ['Awaiting arrival','Ready','Handed over']" :key="s" :class="{done:i<=['Awaiting arrival','Ready','Handed over'].indexOf(orderStage(order))}"><i></i>{{s==='Awaiting arrival'?'Arrival':s==='Handed over'?'Handover':s}}</span></div>
                        <p>{{orderStage(order)==='Handed over'?'Your watch has been handed over.':orderStage(order)==='Ready'?'Your watch is ready. Contact us to coordinate handover.':'Arrival and handover are tracked separately from payment.'}}</p>
                    </div>
                    <ArrivalDate
                        v-if="order.status !== 'Cancelled' && orderStage(order)!=='Handed over'"
                        :date="order.eta"
                    />
                    <div
                        class="due"
                        v-if="order.status === 'Pending' && order.dp_required"
                    >
                        <div>
                            Required downpayment ·
                            {{ Number(order.dp_percent) }}%
                        </div>
                        <strong>{{ money(order.dp_required) }}</strong>
                    </div>
                    <div class="due settled" v-if="order.status === 'Paid'">
                        <Check />
                        <div>
                            <strong>Payment complete</strong>No balance
                            remaining
                        </div>
                    </div>
                    <p v-if="order.status === 'Pending'">
                        Your downpayment is non-refundable. Contact Brother Deyb
                        for payment instructions. Processing begins once payment
                        is confirmed.
                    </p>
                    <p v-if="order.status === 'Ready'">
                        Contact Brother Deyb to arrange payment and handover.
                    </p>
                    <dl>
                        <div>
                            <dt>Order total</dt>
                            <dd>{{ money(order.price) }}</dd>
                        </div>
                        <template
                            v-if="
                                order.status === 'Pending' && order.dp_required
                            "
                        >
                            <div>
                                <dt>Balance after downpayment</dt>
                                <dd>
                                    {{ money(order.price - order.dp_required) }}
                                </dd>
                            </div>
                        </template>
                        <div v-for="(p, i) in order.payments" :key="i">
                            <dt>{{ p.kind }} · {{ p.paid_on }}</dt>
                            <dd>{{ money(p.amount) }}</dd>
                        </div>
                        <template v-if="order.status==='Cancelled'">
                            <div v-if="order.refund_amount!=null"><dt>Refund recorded</dt><dd>{{money(order.refund_amount)}}</dd></div>
                            <div v-if="order.retained_amount!=null"><dt>Amount retained</dt><dd>{{money(order.retained_amount)}}</dd></div>
                            <p v-if="order.refund_amount==null">Settlement to be confirmed. Contact the store for details.</p>
                        </template>
                        <div
                            v-if="
                                order.status !== 'Cancelled' &&
                                !(
                                    order.status === 'Pending' &&
                                    order.dp_required
                                )
                            "
                        >
                            <dt>Remaining balance</dt>
                            <dd>
                                {{ money(order.sold ? 0 : order.balance) }}
                            </dd>
                        </div>
                        <div v-if="order.sold">
                            <dt>Paid in full</dt>
                            <dd>{{ order.sold }}</dd>
                        </div>
                        <div v-if="order.expires">
                            <dt>Warranty through</dt>
                            <dd>{{ order.expires }}</dd>
                        </div>
                    </dl>
                    <button
                        v-if="
                            order.status === 'Paid' &&
                            order.sold &&
                            order.balance === 0
                        "
                        class="outlineBtn w-full mb-3"
                        :disabled="busy || downloading"
                        @click="downloadInvoice"
                    >
                        <Download />
                        {{
                            downloading
                                ? "Preparing PDF…"
                                : "Download invoice (PDF)"
                        }}
                    </button>
                    <p v-if="downloadError" role="alert">{{ downloadError }}</p>
                    <a
                        class="pill"
                        :href="contactUrl"
                        rel="noopener noreferrer"
                        target="_blank"
                        @click="copyContactMessage"
                        >Contact Brother Deyb <ArrowUpRight
                    /></a>
                    <p class="contactHelp">Your message includes the watch and tracking code. If the chat is blank, paste the prepared message.</p>
                    <p v-if="contactCopyState" class="contactHelp" role="status">{{ contactCopyState }}</p>
                    <textarea v-if="showContactDraft" class="contactDraft" aria-label="Prepared Messenger message" readonly :value="contactMessage" rows="7" @focus="$event.target.select()" />
                </section>
            </div>
            <p class="privacy">
                <LockKeyhole :size="15" />Keep this link private. Anyone with it
                can see your name and order details.
            </p>
            <button class="outlineBtn" @click="order=null; clearPhoto(); location.hash=''">Check another order</button>
        </template>
    </main>
</template>
<style scoped>
.trackingPage {
    max-width: 1150px;
    margin: auto;
    padding: clamp(22px, 4vw, 60px) 5vw;
    overflow-wrap: anywhere;
}
.top button,
.privacy {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
}
.top button {
    border: 1px solid #ddd;
    border-radius: 30px;
    padding: 9px 14px;
}
h2 {
    margin-top: 16px;
}
.reference {
    font-size: 14px;
    margin: 8px 0 26px;
}
.sheet {
    display: grid;
    grid-template-columns: 0.92fr 1.08fr;
    border: 1px solid #ddd;
    border-radius: 22px;
    overflow: hidden;
}
.visual {
    display: grid;
    justify-items: center;
    align-content: center;
    padding: 30px;
    background: #f7f7f7;
    text-align: center;
}
.visual img,
.visual .photo {
    width: 100%;
    height: clamp(240px, 30vw, 390px);
    object-fit: contain;
    aspect-ratio: auto;
    margin: 0 auto 18px;
    border-radius: 12px;
}
.visual :deep(.photo > *) {
    width: min(27vw, 100%, 350px);
}
.payment {
    padding: clamp(18px, 3vw, 42px);
    font-size: 14px;
}
h3 {
    font-size: clamp(22px, 2vw, 30px);
    line-height: 1.15;
    letter-spacing: -0.045em;
}
.timeline {
    display: flex;
    gap: 5px;
    margin: 22px 0 28px;
    font-size: 11px;
    color: #777;
}
.timeline div {
    flex: 1;
}
.timeline span {
    display: block;
    height: 4px;
    border-radius: 6px;
    margin-bottom: 7px;
    background: #eee;
}
.timeline .done {
    color: #111;
    font-weight: 600;
}
.done span {
    background: var(--ink);
}
.due {
    background: var(--wash);
    color: var(--ink);
    border: 1px solid var(--edge);
    padding: 20px 24px;
    border-radius: 15px;
    font-size: 14px;
}
.due strong {
    display: block;
    font-size: 36px;
    letter-spacing: -0.05em;
    font-weight: 500;
}
.settled {
    display: flex;
    align-items: center;
    gap: 16px;
    background: var(--ink);
    color: white;
    border: 0;
}
.settled strong {
    font-size: 21px;
}
.settled svg {
    flex: none;
}
dl {
    margin: 20px 0;
}
dl div {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 13px 0;
    border-top: 1px solid #eee;
}
dd {
    font-weight: 600;
}
.privacy {
    margin-top: 20px;
}
.privacy svg {
    flex: none;
}
.contactHelp {
    color: #595959;
    font-size: 12px;
    margin: 10px 0 0;
    line-height: 1.5;
}
.contactDraft {
    width: 100%;
    margin-top: 10px;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 10px;
    font-size: 13px;
    resize: vertical;
}
@media (max-width: 740px) {
    .sheet {
        grid-template-columns: 100%;
    }
    .visual {
        padding: 18px;
        grid-template-columns: 85px 1fr;
        text-align: left;
        gap: 16px;
        align-items: center;
        justify-items: start;
    }
    .visual .photo,
    .visual img {
        height: 95px;
        margin: 0;
    }
    .visual :deep(.photo > *) {
        width: 80px;
    }
    .timeline {
        font-size: 10px;
    }
    header a:last-child {
        font-size: 12px;
    }
}
</style>
