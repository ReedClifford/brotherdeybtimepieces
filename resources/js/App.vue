<script setup>
import { requestKey } from "./requestKey";
import Warranty from "./Warranty.vue";
import { editionLabels, watchEdition } from "./watchEdition";
import {
    ShieldCheck,
    ArrowUp,
    Package,
    SearchCheck,
    CircleCheck,
} from "lucide-vue-next";
const activeSection = ref("");
const bar = ref();
let scrollFrame;
const ids = ["collection", "transactions", "warranty", "faqs", "about"];
function highlight() {
    if (scrollFrame) return;
    scrollFrame = requestAnimationFrame(() => {
        scrollFrame = 0;
        const marker =
            (bar.value?.offsetHeight || 0) + Math.min(125, innerHeight * 0.14);
        const currentId = ids
            .filter(
                (id) =>
                    document.getElementById(id)?.getBoundingClientRect().top <=
                    marker,
            )
            .pop();
        activeSection.value =
            scrollY + innerHeight >= document.documentElement.scrollHeight - 2
                ? "about"
                : currentId || "";
    });
}
function closeMenu(e) {
    if (
        e.key === "Escape" ||
        (e.type === "pointerdown" && !bar.value?.contains(e.target))
    )
        menu.value = false;
}
function restore() {
    const id = location.hash.slice(1);
    if (ids.includes(id))
        navigate(id, new URLSearchParams(location.search).get("view"), false);
    else glide(() => 0);
}
onUnmounted(() => {
    window.removeEventListener("scroll", highlight);
    window.removeEventListener("popstate", restore);
    window.removeEventListener("keydown", closeMenu);
    window.removeEventListener("pointerdown", closeMenu);
    cancelAnimationFrame(scrollFrame);
});
import PaymentStatus from "./PaymentStatus.vue";
import TrackingPage from "./TrackingPage.vue";
import TrackingLink from "./TrackingLink.vue";
const tracking = location.pathname === "/track";
import Highlights from "./Highlights.vue";
import WatchPage from "./WatchPage.vue";
import { onMounted, onUnmounted, nextTick } from "vue";
import { glide, cancelScroll } from "./glide";
onUnmounted(cancelScroll);
const productId = Number(location.pathname.match(/^\/watches\/(\d+)/)?.[1]);
const current = computed(() => watches.value.find((w) => w.id === productId));
onMounted(() => {
    if (admin || tracking) return;
    window.addEventListener("scroll", highlight, { passive: true });
    window.addEventListener("popstate", restore);
    window.addEventListener("keydown", closeMenu);
    window.addEventListener("pointerdown", closeMenu);
    highlight();
    const section = location.hash.slice(1);
    if (!productId && section === "collection")
        jump(new URLSearchParams(location.search).get("view"));
    else if (["transactions", "about", "warranty", "faqs"].includes(section))
        navigate(section);
});
import Sequence from "./Sequence.vue";
import { ref, computed, watch } from "vue";
import axios from "axios";
import {
    Heart,
    Search,
    ArrowRight,
    ArrowDown,
    Menu,
    X,
    SlidersHorizontal,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    MessageCircle,
} from "lucide-vue-next";
import Photo from "./Photo.vue";
import WatchPrice from "./WatchPrice.vue";
import BrandIdentity from "./BrandIdentity.vue";
import Admin from "./Admin.vue";
const admin = location.pathname.replace(/\/+$/, "") === "/deployed12292026",
    watches = ref([]),
    fav = ref(readSaved()),
    query = ref(""),
    brand = ref(""),
    sort = ref(""),
    filters = ref(false),
    priceMin = ref(""),
    priceMax = ref(""),
    condition = ref(""),
    listingType = ref(""),
    collection = ref(""),
    edition = ref(""),
    movement = ref(""),
    size = ref(""),
    menu = ref(false),
    saved = ref(false),
    dialog = ref(),
    mode = ref(""),
    item = ref(),
    data = ref({}),
    result = ref(),
    error = ref(""),
    busy = ref(false);
const demoMode =
    document.querySelector('meta[name="bd-demo"]')?.content === "1";
const loading = ref(true),
    copied = ref(false);
const collectionLabels = { men: "Men's Collection", ladies: "Ladies' Collection", unisex: "Unisex Collection" };
const quoteUrl = "https://m.me/BrotherDeybTimepiece?text=" + encodeURIComponent("Hi Brother Deyb! I'd like to request a quote for a specific watch.");
const faqs = ref([]), socials = ref({}), contentLoading = ref(true), contentError = ref(false);
const socialLabels = { facebook: "Facebook", instagram: "Instagram", tiktok: "TikTok" };
if (!admin && !tracking) axios.get('/storefront/content').then(({data}) => {
    faqs.value = data.faqs || [];
    socials.value = data.socials || {};
}).catch(() => { contentError.value = true; }).finally(() => { contentLoading.value = false; });
function readSaved() {
    try {
        const value = JSON.parse(localStorage.saved || "[]");
        return Array.isArray(value) ? value.filter(Number.isInteger) : [];
    } catch {
        return [];
    }
}
const caseSize = (w) =>
    Number(
        (w.details + " " + (w.specifications || "")).match(
            /(\d+(?:\.\d+)?)\s*mm/i,
        )?.[1] || 0,
    );
const watchMovement = (w) =>
    (w.specifications || "").match(/^Movement:\s*(.+)$/im)?.[1]?.trim() || "";
const activeFilters = computed(
    () =>
        [
            brand.value,
            priceMin.value,
            priceMax.value,
            condition.value,
            movement.value,
            size.value,
            listingType.value,
            collection.value,
            edition.value,
        ].filter((v) => v !== "").length,
);
const invalidPrice = computed(
    () =>
        priceMin.value !== "" &&
        priceMax.value !== "" &&
        Number(priceMin.value) > Number(priceMax.value),
);
const filterValues = computed(() =>
    [...new Set(watches.value.map(watchMovement).filter(Boolean))].sort(),
);
const collectionPageSize = 12;
const catalogPage = ref(1);
const catalogResults = ref(null);
const aboutPhotoAvailable = ref(true);
watch(
    [
        query,
        brand,
        sort,
        saved,
        priceMin,
        priceMax,
        condition,
        movement,
        size,
        listingType,
        collection,
        edition,
    ],
    () => (catalogPage.value = 1),
);
const activeChips = computed(() =>
    [
        [brand, brand.value],
        [condition, condition.value],
        [collection, collectionLabels[collection.value]],
        [
            listingType,
            { preorder: "Pre-order", in_stock: "In stock" }[listingType.value],
        ],
        [
            edition,
            editionLabels[
                edition.value
            ],
        ],
        [movement, movement.value],
        [
            size,
            { small: "Under 38 mm", medium: "38–41 mm", large: "Over 41 mm" }[
                size.value
            ],
        ],
        [
            priceMin,
            priceMin.value !== ""
                ? "From " + money(Number(priceMin.value))
                : "",
        ],
        [
            priceMax,
            priceMax.value !== ""
                ? "Up to " + money(Number(priceMax.value))
                : "",
        ],
    ].filter(([_, label]) => label),
);
const catalogPages = computed(() =>
    Math.max(1, Math.ceil(list.value.length / collectionPageSize)),
);
const visibleWatches = computed(() =>
    list.value.slice(
        (catalogPage.value - 1) * collectionPageSize,
        catalogPage.value * collectionPageSize,
    ),
);
const catalogStart = computed(() =>
    list.value.length ? (catalogPage.value - 1) * collectionPageSize + 1 : 0,
);
const catalogEnd = computed(() =>
    Math.min(catalogPage.value * collectionPageSize, list.value.length),
);
const pageNumbers = computed(() => {
    const total = catalogPages.value,
        current = catalogPage.value;
    if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1);
    const start = Math.max(2, Math.min(current - 1, total - 3)),
        end = Math.min(total - 1, Math.max(current + 1, 4));
    return [
        1,
        ...(start > 2 ? ["start-gap"] : []),
        ...Array.from({ length: end - start + 1 }, (_, i) => start + i),
        ...(end < total - 1 ? ["end-gap"] : []),
        total,
    ];
});
async function goCatalogPage(n) {
    if (n < 1 || n > catalogPages.value || n === catalogPage.value) return;
    catalogPage.value = n;
    await nextTick();
    catalogResults.value?.scrollIntoView({
        block: "start",
        behavior: "instant",
    });
    catalogResults.value?.focus({ preventScroll: true });
}
const removeChip = (field) => (field.value = "");
async function copyCode() {
    try {
        await navigator.clipboard.writeText(result.value.code);
        copied.value = true;
    } catch {
        error.value = "Select the code above to copy it manually.";
    }
}
const money = (n) => "₱" + n.toLocaleString("en-PH");
if (!admin && !tracking)
    axios
        .get("/catalog")
        .then((r) => (watches.value = r.data))
        .catch(
            () => (error.value = "Unable to load watches. Refresh to retry."),
        )
        .finally(() => (loading.value = false));
const list = computed(() =>
    watches.value
        .filter(
            (w) =>
                (!saved.value || fav.value.includes(w.id)) &&
                (!brand.value || w.brand === brand.value) &&
                (!condition.value || w.condition === condition.value) &&
                (!listingType.value || w.listing_type === listingType.value) &&
                (!collection.value || w.collection === collection.value) &&
                (!edition.value || edition.value === watchEdition(w)) &&
                (!movement.value || watchMovement(w) === movement.value) &&
                (!size.value ||
                    (caseSize(w) > 0 &&
                        (size.value === "small"
                            ? caseSize(w) < 38
                            : size.value === "medium"
                              ? caseSize(w) >= 38 && caseSize(w) <= 41
                              : caseSize(w) > 41))) &&
                (priceMin.value === "" || w.price >= Number(priceMin.value)) &&
                (priceMax.value === "" || w.price <= Number(priceMax.value)) &&
                [w.brand, w.model, w.details, w.reference, w.specifications]
                    .join(" ")
                    .toLowerCase()
                    .includes(query.value.trim().toLowerCase()),
        )
        .sort((a, b) => sort.value * (a.price - b.price)),
);
watch(
    catalogPages,
    (n) => (catalogPage.value = Math.min(catalogPage.value, n)),
);
function toggle(id) {
    fav.value = fav.value.includes(id)
        ? fav.value.filter((i) => i !== id)
        : [...fav.value, id];
    try {
        localStorage.saved = JSON.stringify(fav.value);
    } catch {}
}
function reset() {
    saved.value = false;
    resetFilters();
}
function resetFilters() {
    catalogPage.value = 1;
    query.value = brand.value = sort.value = "";
    priceMin.value =
        priceMax.value =
        condition.value =
        movement.value =
        size.value =
            "";
    listingType.value = edition.value = collection.value = "";
    filters.value = menu.value = false;
}
const sequence = ref();
function seek(fraction) {
    const track = document.querySelector(".track");
    glide(() => track.offsetTop + fraction * sequence.value.travel());
}
async function navigate(id, type, record = true) {
    menu.value = false;
    await nextTick();
    const section = document.getElementById(id);
    if (!section) return;
    const url = new URL(location.href);
    url.hash = id;
    if (type) url.searchParams.set("view", type);
    else url.searchParams.delete("view");
    if (record && url.href !== location.href) history.pushState(null, "", url);
    glide(
        () =>
            section.getBoundingClientRect().top +
            scrollY -
            bar.value.offsetHeight,
        () => {
            const focus =
                type === "search" ? document.getElementById("search") : section;
            if (!focus) return;
            if (focus === section) focus.tabIndex = -1;
            focus.focus({ preventScroll: true });
        },
    );
}
function home() {
    menu.value = false;
    if (productId) {
        location.href = "/";
        return;
    }
    if (location.hash) history.pushState(null, "", "/");
    glide(() => 0);
}
function jump(type) {
    if (productId) {
        location.href = "/" + (type ? "?view=" + type : "") + "#collection";
        return;
    }
    reset();
    saved.value = type === "saved";
    filters.value = type === "search";
    navigate("collection", type);
}
function open(name, w) {
    if (w && w.listing_type !== "preorder") return;
    cancelScroll();
    menu.value = false;
    mode.value = name;
    item.value = w;
    result.value = null;
    copied.value = false;
    error.value = "";
    data.value = w
        ? { watch_id: w.id, expected_price: w.price, request_key: requestKey() }
        : {};
    nextTick(() => {
        dialog.value.showModal();
        dialog.value.scrollTop = 0;
        if (!matchMedia("(pointer:coarse)").matches)
            dialog.value.querySelector("input")?.focus({ preventScroll: true });
    });
}
function closeShop() {
    if (busy.value) return;
    dialog.value.close();
    error.value = "";
}
async function send() {
    if (busy.value) return;
    if (!item.value)
        data.value.code = data.value.code
            .trim()
            .split("#")
            .pop()
            .trim()
            .toUpperCase();
    busy.value = true;
    error.value = "";
    result.value = null;
    copied.value = false;
    try {
        result.value = (
            await axios.post(item.value ? "/order" : "/lookup", data.value)
        ).data;
        await nextTick();
        dialog.value.scrollTop = 0;
        dialog.value
            .querySelector(".resultBox")
            ?.focus({ preventScroll: true });
    } catch (e) {
        error.value = e.response?.data?.message || "Please try again.";
    } finally {
        busy.value = false;
    }
}
const reloadPage = () => location.reload();
const today = new Date().toLocaleDateString("sv-SE", {
    timeZone: "Asia/Manila",
});
</script>
<template>
    <Admin v-if="admin" /><TrackingPage v-else-if="tracking" />
    <template v-else>
        <header class="row storebar" ref="bar">
            <a href="/" @click.prevent="home" class="logo"><BrandIdentity /></a>
            <nav id="store-links" aria-label="Main" :class="{ shown: menu }">
                <button
                    :aria-current="
                        activeSection === 'collection' ? 'location' : null
                    "
                    @click="jump()"
                >
                    Watches</button
                ><a
                    href="#transactions"
                    :aria-current="
                        activeSection === 'transactions' ? 'location' : null
                    "
                    @click.prevent="navigate('transactions')"
                >
                    Transactions</a
                ><a
                    href="#warranty"
                    :aria-current="
                        activeSection === 'warranty' ? 'location' : null
                    "
                    @click.prevent="navigate('warranty')"
                >
                    Warranty checker</a
                ><a
                    href="#about"
                    :aria-current="
                        activeSection === 'about' ? 'location' : null
                    "
                    @click.prevent="navigate('about')"
                    >About</a
                ><a href="#faqs" :aria-current="activeSection === 'faqs' ? 'location' : null" @click.prevent="navigate('faqs')">FAQs</a>
                <a class="quoteNav" :href="quoteUrl" target="_blank" rel="noopener noreferrer" @click="menu = false" title="Get a quote for a specific watch on Messenger"><MessageCircle /> Get a quote</a>
            </nav>
            <div class="storeActions">
                <a href="/track" class="trackNav" aria-label="Track order"
                    ><Package /><span>Track order</span></a
                >
                <button aria-label="Search" @click="jump('search')">
                    <Search /></button
                ><button aria-label="Saved watches" @click="jump('saved')">
                    <Heart :fill="fav.length ? 'white' : 'none'" /></button
                ><button
                    class="storeMenuToggle"
                    aria-label="Menu"
                    aria-controls="store-links"
                    :aria-expanded="menu"
                    @click="menu = !menu"
                >
                    <X v-if="menu" /><Menu v-else />
                </button>
            </div>
        </header>
        <div :class="{ track: !productId }">
            <div :class="{ pin: !productId, productOffset: productId }">
                <section v-if="!productId" class="hero">
                    <Sequence ref="sequence" />

                    <div class="intro">
                        <small>CRAFTSMANSHIP · CHARACTER · DESIGN</small>
                        <h1><span>BEYOND</span> <span>ORDINARY</span></h1>
                        <div class="heroActions">
                            <button class="pill white" @click="jump()">
                                Explore collection <ArrowRight />
                            </button>
                        </div>
                    </div>
                    <div class="row base">
                        <span class="flex gap-3 items-center"
                            ><ArrowDown /> Scroll to explore</span
                        >

                        <div class="chapters">
                            <button
                                v-for="(label, i) in [
                                    'Assembled',
                                    'Inside the watch',
                                    'Reassembled',
                                ]"
                                :aria-label="label"
                                :title="label"
                                @click="seek(i / 2)"
                            >
                                <span></span></button
                            ><span class="meter"></span>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        <template v-if="productId">
            <WatchPage
                v-if="current"
                :watch="current"
                :watches="watches"
                :saved="fav.includes(current.id)"
                @save="toggle(current.id)"
                @order="open('Pre-order', current)"
            />
            <main v-else>
                <p>
                    {{
                        loading
                            ? "Loading watch…"
                            : error || "This watch is no longer available."
                    }}
                </p>
                <a href="/#collection" class="underline"
                    >Browse available watches</a
                >
            </main>
        </template>
        <main v-else id="collection" class="collectionMain">
            <div class="demoNotice" v-if="demoMode">
                <strong>Presentation catalogue</strong
                ><span
                    >Sample products, illustrative prices and images. No live
                    inventory.</span
                >
            </div>
            <div class="row title">
                <div>
                    <h2>{{ saved ? "Saved" : "Available" }} watches</h2>
                    <p v-if="saved" class="collectionSubtitle">
                        Your personal shortlist.
                    </p>
                </div>
                <div class="collectionTools">
                    <button
                        class="outlineBtn"
                        :aria-expanded="filters"
                        @click="filters = !filters"
                    >
                        <SlidersHorizontal /> Filters
                        <span v-if="activeFilters" class="filterCount">{{
                            activeFilters
                        }}</span>
                    </button>
                    <label class="outlineBtn relative"
                        >{{
                            sort == 1
                                ? "Price: low to high"
                                : sort == -1
                                  ? "Price: high to low"
                                  : "Sort by"
                        }}
                        <ChevronDown /><select
                            aria-label="Sort by"
                            class="absolute inset-0 opacity-0 cursor-pointer"
                            v-model="sort"
                        >
                            <option value="">Featured</option>
                            <option value="1">Price low to high</option>
                            <option value="-1">Price high to low</option>
                        </select></label
                    >
                </div>
            </div>
            <div class="catalogSearch">
                <label
                    ><Search /><input
                        type="search"
                        id="search"
                        placeholder="Search watches"
                        aria-label="Search watches"
                        v-model="query"
                /></label>
                <div
                    class="brandChips"
                    role="group"
                    aria-label="Browse by brand"
                >
                    <button :aria-pressed="!brand" @click="brand = ''">
                        All brands</button
                    ><button
                        v-for="b in [
                            ...new Set(watches.map((w) => w.brand)),
                        ].sort()"
                        :key="b"
                        :aria-pressed="brand === b"
                        @click="brand = b"
                    >
                        {{ b }}
                    </button>
                </div>
            </div>
            <div class="catalogFilters" v-if="filters">
                <label>Collection<select v-model="collection" aria-label="Collection"><option value="">All collections</option><option v-for="(label,value) in collectionLabels" :key="value" :value="value">{{label}}</option></select></label>
                <label
                    >Brand<select v-model="brand" aria-label="Brand">
                        <option value="">All brands</option>
                        <option
                            v-for="b in [
                                ...new Set(watches.map((w) => w.brand)),
                            ].sort()"
                            :key="b"
                        >
                            {{ b }}
                        </option>
                    </select></label
                >
                <label
                    >Condition<select
                        v-model="condition"
                        aria-label="Condition"
                    >
                        <option value="">All conditions</option>
                        <option
                            v-for="c in [
                                'New',
                                'Like new',
                                'Pre-owned',
                                'Vintage',
                            ]"
                            :key="c"
                        >
                            {{ c }}
                        </option>
                    </select></label
                >
                <label
                    >Availability<select
                        v-model="listingType"
                        aria-label="Availability"
                    >
                        <option value="">All availability</option>
                        <option value="in_stock">In stock</option>
                        <option value="preorder">Pre-order</option>
                    </select></label
                >
                <label
                    >Edition<select v-model="edition" aria-label="Edition">
                        <option value="">All editions</option>
                        <option value="limited">Limited Edition</option>
                        <option value="standard">Standard edition</option>
                        <option value="discontinued">Discontinued Model</option>
                    </select></label
                >
                <label
                    >Movement<select v-model="movement" aria-label="Movement">
                        <option value="">All movements</option>
                        <option v-for="m in filterValues" :key="m">
                            {{ m }}
                        </option>
                    </select></label
                >
                <label
                    >Case size<select v-model="size" aria-label="Case size">
                        <option value="">Any size</option>
                        <option value="small">Under 38 mm</option>
                        <option value="medium">38–41 mm</option>
                        <option value="large">Over 41 mm</option>
                    </select></label
                >
                <label
                    >Min. price (₱)<input
                        type="number"
                        min="0"
                        placeholder="Any"
                        v-model="priceMin"
                /></label>
                <label
                    >Max. price (₱)<input
                        type="number"
                        min="0"
                        placeholder="Any"
                        v-model="priceMax"
                /></label>
                <button class="outlineBtn" @click="resetFilters">Reset</button>
                <p v-if="invalidPrice" role="alert">
                    Maximum price must be at least the minimum.
                </p>
            </div>
            <div
                v-if="activeChips.length"
                class="activeChips"
                aria-label="Active filters"
            >
                <button
                    v-for="[field, label] in activeChips"
                    :key="label"
                    @click="removeChip(field)"
                    :aria-label="'Remove filter ' + label"
                >
                    {{ label }} <X />
                </button>
            </div>
            <div class="catalogResults" ref="catalogResults" tabindex="-1">
                <span role="status">{{
                    list.length
                        ? "Showing " +
                          catalogStart +
                          "–" +
                          catalogEnd +
                          " of " +
                          list.length +
                          (list.length === 1 ? " watch" : " watches")
                        : "0 watches"
                }}</span><button
                    v-if="saved || activeFilters || query"
                    @click="reset"
                    class="underline"
                >
                    Show all watches
                </button>
            </div>
            <p v-if="loading" role="status">Loading watches…</p>
            <div v-else-if="!list.length" class="catalogEmpty">
                <template v-if="error || saved">
                    <h3>
                        {{
                            error
                                ? "Collection unavailable"
                                : "No saved watches"
                        }}
                    </h3>
                    <p>{{ error || "Tap a heart to save a watch." }}</p>
                    <button
                        class="outlineBtn"
                        @click="error ? reloadPage() : reset()"
                    >
                        {{ error ? "Try again" : "Browse all watches" }}
                    </button>
                </template>
                <template v-else>
                    <h3>Looking for a specific watch?</h3>
                    <a
                        class="pill catalogInquiry"
                        href="https://m.me/BrotherDeybTimepiece"
                        target="_blank"
                        rel="noopener noreferrer"
                        ><MessageCircle /> Inquire on Messenger</a
                    >
                </template>
            </div>
            <div class="catalogGrid">
                <article
                    v-for="w in visibleWatches"
                    :key="w.id"
                    class="relative catalogCard"
                >
                    <a
                        class="block w-full text-left group"
                        :href="'/watches/' + w.id"
                    >
                        <Photo :w="w" />
                        <div class="catalogInfo">
                            <small>{{ w.brand }}</small>
                            <h3>{{ w.model }}</h3>
                            <div v-if="w.reference" class="catalogReference">
                                Ref. {{ w.reference }}
                            </div>
                            <div class="details">{{ w.details }}</div>
                            <span v-if="w.condition" class="catalogCondition">{{
                                w.condition
                            }}</span><span
                                class="catalogAvailability"
                                :class="{
                                    preorder: w.listing_type === 'preorder',
                                }"
                                >{{
                                    w.listing_type === "preorder"
                                        ? "Pre-order"
                                        : "In stock"
                                }}</span
                            >
                            <span
                                v-if="watchEdition(w) !== 'standard'"
                                class="catalogEdition"
                                >{{ editionLabels[watchEdition(w)] }}</span
                            >
                            <div class="row price">
                                <WatchPrice :watch="w" /> <ArrowRight />
                            </div>
                        </div>
                    </a>
                    <button
                        class="catalogHeart"
                        aria-label="Save watch"
                        :aria-pressed="fav.includes(w.id)"
                        @click="toggle(w.id)"
                    >
                        <Heart :fill="fav.includes(w.id) ? 'black' : 'none'" />
                    </button>
                </article>
            </div>
            <div
                v-if="catalogPages > 1"
                class="catalogPagination"
                role="navigation"
                aria-label="Watch pages"
            >
                <span class="catalogPageInfo"
                    >Page {{ catalogPage }} of {{ catalogPages }}</span
                >
                <div class="catalogPageControls">
                    <button
                        class="catalogPageArrow"
                        aria-label="Previous page"
                        :disabled="catalogPage === 1"
                        @click="goCatalogPage(catalogPage - 1)"
                    >
                        <ChevronLeft /><span>Previous</span>
                    </button>
                    <template v-for="n in pageNumbers" :key="n"
                        ><span
                            class="catalogPageEllipsis"
                            v-if="typeof n === 'string'"
                            aria-hidden="true"
                            >…</span
                        ><button
                            v-else
                            class="catalogPageNumber"
                            :aria-label="'Page ' + n"
                            :aria-current="catalogPage === n ? 'page' : null"
                            @click="goCatalogPage(n)"
                        >
                            {{ n }}
                        </button></template
                    >
                    <button
                        class="catalogPageArrow"
                        aria-label="Next page"
                        :disabled="catalogPage === catalogPages"
                        @click="goCatalogPage(catalogPage + 1)"
                    >
                        <span>Next</span><ChevronRight />
                    </button>
                </div>
            </div>
        </main>
        <Highlights />
        <Warranty />
        <section id="faqs" class="storeFaqs" aria-labelledby="faq-title">
            <div class="faqIntro"><h2 id="faq-title">Frequently asked questions</h2><p>Need help with a watch or your order?</p><a :href="quoteUrl" target="_blank" rel="noopener noreferrer" class="outlineBtn"><MessageCircle /> Ask us on Messenger</a></div>
            <div class="faqList">
                <p v-if="contentLoading" role="status">Loading FAQs…</p>
                <p v-else-if="contentError">FAQs are unavailable right now. Please message us for help.</p>
                <p v-else-if="!faqs.length">Have a question? Send us a message and we’ll be happy to help.</p>
                <details v-for="faq in faqs" :key="faq.id"><summary>{{ faq.question }} <ChevronDown /></summary><p>{{ faq.answer }}</p></details>
            </div>
        </section>
        <footer id="about">
            <section
                class="aboutEditorial"
                :class="{ withoutImage: !aboutPhotoAvailable }"
                aria-labelledby="about-title"
            >
                <div class="aboutCopy">
                    <div class="aboutIdentity"><BrandIdentity /></div>
                    <h2 id="about-title">
                        Selected with purpose.<br /><em>Worn with meaning.</em>
                    </h2>
                    <p>
                        Brother Deyb Timepiece brings together authentic,
                        carefully selected timepieces, from exclusive Japan
                        releases to limited editions and rare finds.
                    </p>
                    <p>
                        Discover watches worth owning and collecting, with
                        confidence in every transaction.
                    </p>
                    <a
                        class="aboutContact"
                        href="https://m.me/BrotherDeybTimepiece"
                        target="_blank"
                        rel="noopener noreferrer"
                        >Get in touch <ArrowRight
                    /></a>
                </div>
                <div v-if="aboutPhotoAvailable" class="aboutImage">
                    <img
                        :src="'/about-seiko.png'"
                        alt="Seiko 5 Sports GMT with black dial and steel bracelet"
                        loading="lazy"
                        @error="aboutPhotoAvailable = false"
                    />
                </div>
            </section>
            <div class="aboutBottom">
                <div v-if="Object.values(socials).some(Boolean)" class="storeSocials"><strong>Follow us on social media</strong><div><a v-for="(label, platform) in socialLabels" v-show="socials[platform]" :key="platform" :href="socials[platform] || undefined" target="_blank" rel="noopener noreferrer">{{label}} <ArrowRight /></a></div></div>
                <span>Brother Deyb Timepiece</span
                ><span
                    >© {{ new Date().getFullYear() }} Brother Deyb
                    Timepiece</span
                >
            </div>
        </footer>
        <dialog
            class="sheetModal"
            ref="dialog"
            aria-labelledby="shopTitle"
            @cancel.prevent="closeShop"
            @click.self="closeShop"
        >
            <div class="panel">
                <div class="modalHead">
                    <span class="modalIcon"
                        ><CircleCheck v-if="result" /><Package
                            v-else-if="item" /><SearchCheck v-else
                    /></span>
                    <div>
                        <small>Brother Deyb</small>
                        <h2 id="shopTitle">
                            {{
                                item
                                    ? result
                                        ? "Request received"
                                        : "Pre-order request"
                                    : result
                                      ? "Order details"
                                      : "Track your order"
                            }}
                        </h2>
                    </div>
                    <button
                        aria-label="Close"
                        :disabled="busy"
                        @click="closeShop"
                    >
                        <X />
                    </button>
                </div>
                <form v-if="!result" @submit.prevent="send">
                    <template v-if="item">
                        <div class="selection">
                            <Photo :w="item" />
                            <div>
                                <small>{{ item.brand }}</small>
                                <h3>{{ item.model }}</h3>
                                <p>{{ item.details }}</p>
                                <b>{{ money(item.price) }}</b>
                            </div>
                        </div>
                        <label
                            >Full name<input
                                required
                                maxlength="120"
                                autocomplete="name"
                                v-model.trim="data.customer"
                                placeholder="Full name"
                        /></label>
                        <label
                            >Contact (optional)<input
                                maxlength="150"
                                autocomplete="on"
                                v-model.trim="data.contact"
                                placeholder="Email, phone or Messenger name"
                        /></label>
                        <div class="termsBox">
                            <strong>Downpayment required</strong>
                            <p>
                                Use your tracking code to contact us on
                                Messenger for the amount and payment
                                instructions. Processing starts when we confirm
                                payment.
                            </p>
                            <label
                                ><input
                                    type="checkbox"
                                    required
                                    v-model="data.terms"
                                />I understand that the required downpayment is
                                non-refundable.</label
                            >
                        </div>
                    </template>
                    <template v-else>
                        <label
                            >Transaction code<input
                                required
                                v-model="data.code"
                                placeholder="Transaction code (BD-…)"
                                autocomplete="off"
                                spellcheck="false"
                        /></label>
                        <p>
                            Enter the code on your invoice or paste your private
                            tracking link.
                        </p>
                    </template>
                    <div class="modalActions">
                        <p role="alert">{{ error }}</p>
                        <button
                            class="outlineBtn"
                            type="button"
                            :disabled="busy"
                            @click="closeShop"
                        >
                            Cancel
                        </button>
                        <button class="pill" :disabled="busy">
                            {{
                                busy
                                    ? "Please wait…"
                                    : item
                                      ? "Request pre-order"
                                      : "Find transaction"
                            }}
                            <ArrowRight />
                        </button>
                    </div>
                </form>
                <div v-else class="resultBox" tabindex="-1" aria-live="polite">
                    <p role="alert">{{ error }}</p>
                    <div class="row flex-wrap gap-2">
                        <strong>{{ result.code }}</strong><button
                            class="underline"
                            @click="copyCode"
                        >
                            {{ copied ? "Copied ✓" : "Copy code" }}
                        </button>
                    </div>
                    <TrackingLink
                        v-if="
                            item ||
                            result.direct_sale === 0 ||
                            result.direct_sale === false
                        "
                        :code="result.code"
                    />
                    <p v-if="item">
                        Awaiting downpayment. Save this private code to track
                        your request and warranty.
                    </p>
                    <template v-else
                        ><h3>{{ result.item }}</h3>
                        <p v-if="mode === 'Transactions'">
                            {{ result.ordered }} · {{ money(result.price) }} ·
                            <PaymentStatus :status="result.status" />
                        </p>
                        <p>
                            {{
                                result.expires
                                    ? (result.expires >= today
                                          ? "Warranty active through "
                                          : "Warranty expired ") +
                                      result.expires
                                    : "No active warranty · " + result.status
                            }}
                        </p></template
                    >
                </div>
                <div v-if="result" class="modalActions">
                    <button
                        v-if="!item"
                        class="outlineBtn"
                        @click="open('Transactions')"
                    >
                        Check another</button
                    ><button class="pill" @click="closeShop">Done</button>
                </div>
            </div>
        </dialog>
    </template>
</template>
