<script setup>
import { ref, computed, nextTick } from "vue";
import axios from "axios";
import {
    ShieldCheck,
    ArrowRight,
    ArrowUpRight,
    CheckCircle2,
    Clock,
    CircleAlert,
    ArrowLeft,
    X,
    LockKeyhole,
    ChevronDown,
    LoaderCircle,
} from "lucide-vue-next";
const field = ref(),
    value = ref(""),
    result = ref(),
    error = ref(""),
    busy = ref(false);
const states = {
    active: [
        "Active warranty",
        "Your watch is covered through the end date below.",
        CheckCircle2,
    ],
    expired: [
        "Warranty expired",
        "Your coverage has ended. Contact us to ask about service options.",
        Clock,
    ],
    pending: [
        "Not yet active",
        "Coverage starts once full payment is confirmed. You can track your pre-order for payment updates.",
        Clock,
    ],
    cancelled: [
        "No active warranty",
        "This order was cancelled. Contact us if you believe this is incorrect.",
        CircleAlert,
    ],
    unconfirmed: [
        "Dates unavailable",
        "Contact us to confirm the coverage dates for this watch.",
        CircleAlert,
    ],
};
const state = computed(() => states[result.value.coverage]);
const date = (s) =>
    new Date(s + "T00:00:00Z").toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
        timeZone: "UTC",
    });
const days = computed(() =>
    Math.round(
        (Date.parse(result.value.end) - Date.parse(result.value.today)) /
            86400000,
    ),
);
const duration = computed(()=>Math.max(1,(Date.parse(result.value?.end)-Date.parse(result.value?.start))/86400000));
const coveragePercent = computed(()=>Math.round(Math.min(1,Math.max(0,days.value/duration.value))*100));
function reset() {
    result.value = null;
    value.value = error.value = "";
    nextTick(() => field.value?.focus({ preventScroll: true }));
}
async function verify() {
    if (busy.value) return;
    const raw = value.value
        .trim()
        .split("#")
        .pop()
        .replace(/\s/g, "")
        .toUpperCase();
    const code = raw.replace(/^BD-?/, "");
    const normalized = raw.length === 16 ? raw : code;
    error.value = "";
    if (!/^[A-Z0-9]{16}$/.test(normalized)) {
        error.value =
            "Enter the 16 letters and numbers after BD- or paste your tracking link.";
        field.value.focus();
        return;
    }
    busy.value = true;
    try {
        const response = await axios.post(
            "/warranty",
            { code: "BD-" + normalized },
            { timeout: 12000 },
        );
        result.value = response.data;
        value.value = "";
    } catch (e) {
        error.value =
            {
                404: "No matching record. Check the code on your invoice or order confirmation.",
                429: "Too many attempts. Please wait a minute and try again.",
            }[e.response?.status] ||
            "Unable to check coverage right now. Please try again.";
    } finally {
        busy.value = false;
    }
}
</script>
<template>
    <section id="warranty" aria-labelledby="coverage-title">
        <div class="care">
            <div class="dial" aria-hidden="true"></div>
            <small><ShieldCheck /> After-sales service</small>
            <h2 id="coverage-title">Check your <br />warranty.</h2>
            <p>See your watch’s coverage status and expiry date.</p>
            <a
                v-if="result && result.coverage !== 'active'"
                href="https://m.me/BrotherDeybTimepiece"
                target="_blank"
                rel="noreferrer"
                >Contact support <ArrowUpRight
            /></a>
        </div>
        <div class="verify">
            <form v-if="!result" @submit.prevent="verify" :aria-busy="busy">
                <label for="warranty-code">Transaction code</label>
                <div class="codefield">
                    <input
                        id="warranty-code"
                        ref="field"
                        v-model="value"
                        autocomplete="off"
                        spellcheck="false"
                        placeholder="BD-… or paste tracking link"
                        maxlength="512"
                        :readonly="busy"
                        @input="error = ''"
                        :aria-invalid="!!error"
                        aria-describedby="code-help code-error"
                    />
                    <button
                        type="button"
                        aria-label="Clear code"
                        v-if="value && !busy"
                        @click="reset"
                    >
                        <X />
                    </button>
                </div>
                <div id="code-error" role="alert">{{ error }}</div>
                <button class="pill" :disabled="busy">
                    {{ busy ? "Checking coverage…" : "Check warranty"
                    }}<LoaderCircle
                        v-if="busy"
                        class="animate-spin"
                    /><ArrowRight v-else />
                </button>
                <details id="code-help">
                    <summary>Where can I find my code? <ChevronDown /></summary>
                    <p>
                        Look for the code starting with BD- below the Invoice
                        heading or in your order confirmation. For pre-orders,
                        you can also paste the full tracking link.
                    </p>
                </details>
                <div class="note">
                    <LockKeyhole />Keep your code private. It also gives access
                    to order details.
                </div>
            </form>
            <div
                v-else
                class="certificate"
                :class="result.coverage"
                role="status"
            >
                <small><component :is="state[2]" />{{ state[0] }}</small>
                <h3>{{ result.item }}</h3>
                <p>{{ state[1] }}</p>
                <div class="certificateSerial"><span>Buyer name</span><strong>{{result.customer || "Not recorded"}}</strong></div>
                <div class="certificateSerial"><span>Serial number</span><strong>{{result.serial_number || "Not recorded"}}</strong></div>
                <dl v-if="result.start && result.end">
                    <div>
                        <dt>Start date</dt>
                        <dd>{{ date(result.start) }}</dd>
                    </div>
                    <div>
                        <dt>End date</dt>
                        <dd>{{ date(result.end) }}</dd>
                    </div>
                </dl>
                <strong v-if="result.coverage === 'active'">{{
                    days === 0
                        ? "Expires today"
                        : days === 1
                          ? "Expires tomorrow"
                          : days + " days until expiry"
                }}</strong>
                <div v-if="result.coverage==='active' && result.start && result.end" class="coverageProgress"><div><span>Coverage remaining</span><b>{{coveragePercent}}%</b></div><div class="coverageTrack" role="progressbar" aria-label="Warranty coverage remaining" :aria-valuenow="coveragePercent" aria-valuemin="0" aria-valuemax="100"><i :style="{width:coveragePercent+'%'}"></i></div></div>
                <button @click="reset">
                    <ArrowLeft /> Check another watch
                </button>
            </div>
        </div>
    </section>
</template>
<style scoped>
#warranty {
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: #f6f6f5;
    overflow: hidden;
}
.care,
.verify {
    position: relative;
    padding: clamp(48px, 6vw, 104px) var(--pad);
    display: flex;
    flex-direction: column;
    justify-content: center;
    min-width: 0;
}
.care {
    isolation: isolate;
    overflow: hidden;
    background: linear-gradient(115deg, #090909, #222);
    color: white;
}
.dial {
    width: 85%;
    aspect-ratio: 1;
    position: absolute;
    right: -38%;
    bottom: -37%;
    border-radius: 50%;
    z-index: -1;
    background:
        repeating-conic-gradient(
            #ffffff80 0 0.42deg,
            transparent 0.42deg 30deg
        ),
        repeating-conic-gradient(#ffffff52 0 0.16deg, transparent 0.16deg 6deg);
    mask: radial-gradient(
        closest-side,
        transparent 80%,
        black 80% 81%,
        transparent 81% 87%,
        black 87% 94%,
        transparent 94% 97%,
        black 97% 97.5%,
        transparent 97.5%
    );
}
h2 {
    font-size: clamp(46px, 5.3vw, 95px);
    line-height: 1.01;
    margin: 32px 0 10px;
}
.care p {
    color: #cecece;
    max-width: 315px;
    font-size: 16px;
}
a,
.certificate button,
.note,
summary {
    display: flex;
    align-items: center;
    gap: 10px;
}
.care a {
    width: fit-content;
    margin-top: 36px;
    font-size: 14px;
    border-bottom: 1px solid #999;
    padding-bottom: 5px;
}
form,
.certificate {
    margin: 0;
    width: 100%;
    max-width: 520px;
    align-self: center;
    gap: 15px;
}
label {
    font-weight: 550;
    font-size: 19px;
    letter-spacing: -0.025em;
}
.codefield {
    position: relative;
}
input {
    background: #fff;
    padding: 17px 46px 17px 16px;
    font-size: 16px;
}
.codefield button {
    position: absolute;
    right: 0;
    top: 0;
    height: 100%;
    padding: 0 14px;
}
.pill {
    padding: 16px;
    justify-content: space-between;
    border-radius: 10px;
    font-size: 15px;
}
summary {
    justify-content: space-between;
    cursor: pointer;
    font-weight: 500;
    padding: 15px 0;
}
summary::-webkit-details-marker {
    display: none;
}
details {
    border-bottom: 1px solid #ddd;
}
details[open] svg {
    transform: rotate(180deg);
}
.note {
    font-size: 12px;
    color: #606060;
}
.note svg {
    flex: none;
    width: 15px;
}
#code-error:not(:empty) {
    font-size: 14px;
    color: #963524;
}
.certificate {
    animation: arrive 0.25s ease-out;
    overflow-wrap: anywhere;
}
@keyframes arrive {
    from {
        opacity: 0;
        transform: translateY(7px);
    }
}
.certificate small {
    background: #eee;
    color: #333;
    border-radius: 30px;
    padding: 9px 14px;
    letter-spacing: 0.08em;
    width: fit-content;
    gap: 7px;
}
.active small {
    background: #ddf4e8;
    color: #086343;
}
.expired small,
.pending small {
    background: #ffebc3;
    color: #714500;
}
.certificate h3 {
    font-size: clamp(26px, 2.2vw, 44px);
    line-height: 1.12;
    margin: 20px 0 10px;
}
.certificateSerial{display:grid;gap:5px;margin-top:15px;padding:13px 15px;border-radius:9px;border:1px solid #dedede;background:#fff}.certificateSerial span{font-size:12px;color:#666}.certificateSerial strong{font-size:16px;font-weight:650;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
dl {
    display: flex;
    gap: 10%;
    padding: 17px 0;
    margin: 18px 0;
    border-block: 1px solid #ddd;
}
dt {
    font-size: 13px;
    color: #666;
}
dd {
    font-weight: 550;
    margin-top: 4px;
}
strong {
    font-size: 14px;
    font-weight: 500;
}
.certificate button {
    margin-top: 24px;
    font-size: 14px;
}
@media (max-width: 800px) {
    #warranty {
        grid-template-columns: 100%;
    }
    .care,
    .verify {
        padding-block: 34px;
    }
    .care h2 {
        font-size: 40px;
        margin-top: 19px;
    }
    .care h2 br {
        display: none;
    }
    .care p {
        font-size: 14px;
        margin: 4px 0;
        max-width: 75%;
    }
    .care a {
        margin-top: 14px;
    }
    .dial {
        bottom: -55%;
        right: -40%;
    }
}
</style>
