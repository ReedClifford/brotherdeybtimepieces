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
    if (id === 'collection' && !productId) jump(new URLSearchParams(location.search).get('view'), false);
    else if (ids.includes(id))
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
import CatalogCard from "./CatalogCard.vue";
import { caseSize, watchMovement } from "./watchInfo";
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
const collectionLabels = {
    men: "Men's Collection",
    ladies: "Ladies' Collection",
    unisex: "Unisex Collection",
};
const shortcuts = [
    { key: 'men', title: "Men's Collection" },
    { key: 'ladies', title: "Ladies' Collection" },
    { key: 'limited', title: 'Limited Editions' },
];
const shortcutPhotos = computed(() => {
    const used = new Set();
    return Object.fromEntries(shortcuts.map(({key}) => {
        const matches = watches.value.filter(w => w.photo && (key === 'limited' ? watchEdition(w) === 'limited' : w.collection === key));
        const match = matches.find(w => !used.has(w.id)) || matches[0];
        if (match) used.add(match.id);
        return [key,match];
    }));
});
const quickFilters = [
    { key:'men', title:"Men's", field:collection, value:'men' },
    { key:'ladies', title:"Ladies'", field:collection, value:'ladies' },
    { key:'unisex', title:'Unisex', field:collection, value:'unisex' },
    { key:'stock', title:'In stock', field:listingType, value:'in_stock' },
    { key:'preorder', title:'Pre-order', field:listingType, value:'preorder' },
    { key:'limited', title:'Limited Edition', field:edition, value:'limited' },
];
function toggleQuick(filter) {
    filter.field.value = filter.field.value === filter.value ? '' : filter.value;
    syncCollectionView();
    revealResults();
}
const mediaQuery = matchMedia('(max-width: 760px)');
const mobileFilters = ref(mediaQuery.matches), filterPanel = ref(null), filterTrigger = ref(null);
const syncViewport = () => {
    if (mobileFilters.value !== mediaQuery.matches && filters.value) {
        if (filterPanel.value?.open) filterPanel.value.close();
        filters.value = false;
    }
    mobileFilters.value = mediaQuery.matches;
};
onMounted(() => mediaQuery.addEventListener('change', syncViewport));
onUnmounted(() => mediaQuery.removeEventListener('change', syncViewport));
watch([filters, mobileFilters], async ([open, mobile]) => {
    await nextTick();
    if (!open || !filters.value || !filterPanel.value) return;
    if (mobile && mobileFilters.value && !filterPanel.value.open) filterPanel.value.showModal();
    else if (!mobile && !mobileFilters.value) {
        const panel = filterPanel.value;
        const offset = (bar.value?.offsetHeight || 0) + (document.querySelector('.catalogToolbar')?.offsetHeight || 0) + 12;
        const rect = panel.getBoundingClientRect();
        if (rect.top < offset || rect.top > innerHeight - 160) window.scrollTo({top:Math.max(0,rect.top+scrollY-offset),behavior:'instant'});
    }
});
function closeFilters() {
    if (filterPanel.value?.open) filterPanel.value.close();
    filters.value = false;
    nextTick(() => filterTrigger.value?.focus({preventScroll:true}));
}
function applyFilters() {
    closeFilters();
    syncCollectionView();
    revealResults();
}
const quoteUrl =
    "https://m.me/BrotherDeybTimepiece?text=" +
    encodeURIComponent(
        "Hi Brother Deyb! I'd like to request a quote for a specific watch.",
    );
const faqs = ref([]),
    socials = ref({}),
    contentLoading = ref(true),
    contentError = ref(false);
const socialLabels = {
    facebook: "Facebook",
    instagram: "Instagram",
    tiktok: "TikTok",
};
if (!admin && !tracking)
    axios
        .get("/storefront/content")
        .then(({ data }) => {
            faqs.value = data.faqs || [];
            socials.value = data.socials || {};
        })
        .catch(() => {
            contentError.value = true;
        })
        .finally(() => {
            contentLoading.value = false;
        });
function readSaved() {
    try {
        const value = JSON.parse(localStorage.saved || "[]");
        return Array.isArray(value) ? value.filter(Number.isInteger) : [];
    } catch {
        return [];
    }
}
function readRecent() {
    try {
        const data = JSON.parse(localStorage.getItem('bd-recent-watches') || '[]');
        return Array.isArray(data) ? data.filter(Number.isInteger).slice(0, 8) : [];
    } catch { return []; }
}
const recentIds = ref(readRecent());
const recentWatches = computed(() => recentIds.value.map(id => watches.value.find(w => w.id === id)).filter(w => w && w.id !== productId).slice(0,4));
function clearRecent() {
    recentIds.value = [];
    try { localStorage.removeItem('bd-recent-watches'); } catch {}
}
watch(current, w => {
    if (!w) return;
    recentIds.value = [w.id, ...recentIds.value.filter(id => id !== w.id)].slice(0,8);
    try { localStorage.setItem('bd-recent-watches', JSON.stringify(recentIds.value)); } catch {}
});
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
        [edition, editionLabels[edition.value]],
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
const removeChip = (field) => { field.value = ""; syncCollectionView(); };
function syncCollectionView() {
    if (productId || location.hash !== '#collection') return;
    const view = saved.value ? 'saved' : collection.value || (edition.value==='limited'?'limited':listingType.value==='preorder'?'preorder':'');
    const url = new URL(location.href);
    if (view) url.searchParams.set('view',view);
    else url.searchParams.delete('view');
    if (url.href !== location.href) history.replaceState(null,'',url);
}
async function revealResults() {
    await nextTick();
    const el = catalogResults.value;
    if (!el) return;
    const offset = (bar.value?.offsetHeight || 0) + (document.querySelector('.catalogToolbar')?.offsetHeight || 0) + 12;
    if (el.getBoundingClientRect().top < offset) glide(() => el.getBoundingClientRect().top + scrollY - offset);
}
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
function reset(record = true) {
    saved.value = false;
    resetFilters();
    if (record !== false && location.hash === '#collection') {
        const url = new URL(location.href);
        url.searchParams.delete('view');
        history.replaceState(null, '', url);
    }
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
    if (filterPanel.value?.open) filterPanel.value.close();
    filters.value = menu.value = false;
}
const sequence = ref();
function seek(fraction) {
    const track = document.querySelector(".track");
    glide(() => track.offsetTop + fraction * sequence.value.travel());
}
async function navigate(id, type, record = true) {
    menu.value = false;
    if (id !== 'collection' && filters.value) {
        if (filterPanel.value?.open) filterPanel.value.close();
        filters.value = false;
    }
    await nextTick();
    const section = document.getElementById(id);
    if (!section) return;
    const url = new URL(location.href);
    url.hash = id;
    if (type) url.searchParams.set("view", type);
    else url.searchParams.delete("view");
    if (record && url.href !== location.href) history.pushState(null, "", url);
    const target = id === 'collection' && type ? document.getElementById('catalog-browse') || section : section;
    glide(
        () =>
            target.getBoundingClientRect().top +
            scrollY -
            bar.value.offsetHeight - (target === section ? 0 : 12),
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
function jump(type, record = true) {
    if (productId) {
        location.href = "/" + (type ? "?view=" + type : "") + "#collection";
        return;
    }
    reset(false);
    saved.value = type === "saved";
    if (['men','ladies','unisex'].includes(type)) collection.value = type;
    if (type === 'limited') edition.value = 'limited';
    if (type === 'preorder') listingType.value = 'preorder';
    navigate("collection", type, record);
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
                <span class="navGroupLabel">Shop</span>
                <button
                    :aria-current="
                        activeSection === 'collection' ? 'location' : null
                    "
                    @click="jump()"
                >
                    Watches <ChevronRight class="navArrow"/></button>
                <div class="mobileShopLinks">
                    <button v-for="entry in shortcuts" :key="entry.key" @click="jump(entry.key)">{{entry.title}} <ChevronRight/></button>
                    <button @click="jump('unisex')">Unisex Collection <ChevronRight/></button>
                    <button @click="jump('preorder')">Pre-orders <ChevronRight/></button>
                </div>
                <span class="navGroupLabel">Discover &amp; support</span>
                <a
                    href="#transactions"
                    :aria-current="
                        activeSection === 'transactions' ? 'location' : null
                    "
                    @click.prevent="navigate('transactions')"
                >
                    Transactions <ChevronRight class="navArrow"/></a
                ><a
                    href="#warranty"
                    :aria-current="
                        activeSection === 'warranty' ? 'location' : null
                    "
                    @click.prevent="navigate('warranty')"
                >
                    Warranty checker <ChevronRight class="navArrow"/></a
                ><a
                    href="#about"
                    :aria-current="
                        activeSection === 'about' ? 'location' : null
                    "
                    @click.prevent="navigate('about')"
                    >About <ChevronRight class="navArrow"/></a
                ><a
                    href="#faqs"
                    :aria-current="activeSection === 'faqs' ? 'location' : null"
                    @click.prevent="navigate('faqs')"
                    >FAQs <ChevronRight class="navArrow"/></a
                >
                <a class="mobileTrackLink" href="/track" @click="menu=false">Track your order <ChevronRight/></a>
                <a
                    class="quoteNav"
                    :href="quoteUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    @click="menu = false"
                    title="Get a quote for a specific watch on Messenger"
                    ><MessageCircle /> Get a quote</a
                >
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
                        <small>CRAFTSMANSHIP · CHARACTER · PRECISION </small>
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
            <section v-if="!saved" class="collectionShortcuts" aria-label="Shop by collection">
                <div class="collectionIntro"><h2>Explore our collections</h2></div>
                <div class="collectionShortcutGrid">
                    <button v-for="entry in shortcuts" :key="entry.key" class="collectionShortcut" :class="['shortcut-'+entry.key, {'has-photo':!!shortcutPhotos[entry.key]}]" :aria-pressed="entry.key === 'limited' ? edition==='limited' : collection===entry.key" @click="jump(entry.key)">
                        <div v-if="shortcutPhotos[entry.key]" class="shortcutImage" aria-hidden="true"><Photo :w="shortcutPhotos[entry.key]"/></div>
                        <div v-else class="shortcutBackdrop" aria-hidden="true"></div>
                        <div class="shortcutCopy"><strong>{{entry.title}}</strong><div class="shortcutLink">Shop collection <ArrowRight/></div></div>
                    </button>
                </div>
            </section>
            <div id="catalog-browse" class="row title catalogTitle">
                <div>
                    <h2>{{ saved ? 'Saved watches' : collectionLabels[collection] || (edition === 'limited' ? 'Limited Editions' : listingType === 'preorder' ? 'Pre-order watches' : 'Available watches') }}</h2>
                    <p v-if="saved" class="collectionSubtitle">
                        Your personal shortlist.
                    </p>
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
                    /><button v-if="query" type="button" aria-label="Clear search" @click="query=''" class="searchClear"><X/></button></label>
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
            <div class="catalogToolbar" aria-label="Collection filters and sorting">
                <div class="quickFilters" role="group" aria-label="Quick filters">
                    <button :aria-pressed="!activeFilters && !saved && !query" @click="reset(); revealResults()">All watches</button>
                    <button v-for="filter in quickFilters" :key="filter.key" :aria-pressed="filter.field.value===filter.value" @click="toggleQuick(filter)">{{filter.title}}</button>
                </div>
                <div class="collectionTools">
                    <button
                        class="outlineBtn"
                        ref="filterTrigger"
                        :aria-expanded="filters"
                        aria-controls="catalog-filter-panel"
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
            <component :is="mobileFilters ? 'dialog' : 'div'" v-if="filters" ref="filterPanel" id="catalog-filter-panel" class="catalogFilterPanel" :class="{mobileFilterSheet:mobileFilters}" aria-label="Filter watches" @cancel.prevent="closeFilters" @click.self="mobileFilters && closeFilters()">
                <div class="filterPanelHead"><h3>Filter watches</h3><button type="button" aria-label="Close filters" @click="closeFilters"><X/></button></div>
                <div class="catalogFilters">
                <label
                    >Collection<select
                        v-model="collection"
                        aria-label="Collection"
                    >
                        <option value="">All collections</option>
                        <option
                            v-for="(label, value) in collectionLabels"
                            :key="value"
                            :value="value"
                        >
                            {{ label }}
                        </option>
                    </select></label
                >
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
                <p v-if="invalidPrice" role="alert">
                    Maximum price must be at least the minimum.
                </p>
                </div>
                <div class="filterPanelActions"><button class="outlineBtn" @click="resetFilters(); syncCollectionView(); revealResults()">Reset</button><button class="pill" @click="applyFilters" :disabled="invalidPrice">Show {{ list.length }} {{list.length === 1 ? 'watch' : 'watches'}}</button></div>
            </component>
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
                <CatalogCard v-for="w in visibleWatches" :key="w.id" :watch="w" :saved="fav.includes(w.id)" @save="toggle(w.id)" />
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
            <section v-if="recentWatches.length && !saved" class="recentWatches" aria-label="Recently viewed watches">
                <div class="row"><h2>Recently viewed</h2><button class="underline" @click="clearRecent">Clear history</button></div>
                <div class="recentGrid"><a v-for="w in recentWatches" :key="w.id" :href="'/watches/'+w.id"><Photo :w="w"/><div><small>{{w.brand}}</small><h3>{{w.model}}</h3><WatchPrice :watch="w"/></div><ChevronRight/></a></div>
            </section>
        </main>
        <Highlights />
        <Warranty />
        <section id="faqs" class="storeFaqs" aria-labelledby="faq-title">
            <div class="faqIntro">
                <h2 id="faq-title">Frequently asked questions</h2>
                <p>Need help with a watch or your order?</p>
                <a
                    :href="quoteUrl"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="outlineBtn"
                    ><MessageCircle /> Ask us on Messenger</a
                >
            </div>
            <div class="faqList">
                <p v-if="contentLoading" role="status">Loading FAQs…</p>
                <p v-else-if="contentError">
                    FAQs are unavailable right now. Please message us for help.
                </p>
                <p v-else-if="!faqs.length">
                    Have a question? Send us a message and we’ll be happy to
                    help.
                </p>
                <details v-for="faq in faqs" :key="faq.id">
                    <summary>{{ faq.question }} <ChevronDown /></summary>
                    <p>{{ faq.answer }}</p>
                </details>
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
                <div
                    v-if="Object.values(socials).some(Boolean)"
                    class="storeSocials"
                >
                    <strong>Follow us on social media</strong>
                    <div>
                        <a
                            v-for="(label, platform) in socialLabels"
                            v-show="socials[platform]"
                            :key="platform"
                            :href="socials[platform] || undefined"
                            target="_blank"
                            rel="noopener noreferrer"
                            >{{ label }} <ArrowRight
                        /></a>
                    </div>
                </div>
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
