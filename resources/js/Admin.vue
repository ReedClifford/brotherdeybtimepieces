<script setup>
import {requestKey} from "./requestKey";
import ArrivalDate from "./ArrivalDate.vue";
import InventoryPanel from "./InventoryPanel.vue";
import WatchEditor from "./WatchEditor.vue";
import StorefrontContent from "./StorefrontContent.vue";
import BrandIdentity from "./BrandIdentity.vue";
import PaymentStatus from "./PaymentStatus.vue";
import { confirmOrder, notifySaved, showError } from "./notifications";
import { buildExcelReport } from "./excelReport";
import { ref, computed, nextTick } from "vue";
import axios from "axios";
import {
    LayoutDashboard,
    Watch,
    ListChecks,
    Package,
    Receipt,
    ChartColumn,
    ShieldCheck,
    Files,
    Download,
    LogOut,
    Store,
    Menu,
    X,
    Search,
    ArrowUpRight,
    Plus,
    Eye,
    EyeOff,
    Images,
    CalendarDays,
    Clock3,
    CircleCheck,
    Wallet,
    ArrowRight,
    MessageSquareText,
} from "lucide-vue-next";
import TrackingLink from "./TrackingLink.vue";
const specifications = ref([]);
const activeOrder = (o) =>
    ["Pending", "Processing", "Ready"].includes(o.status);
const available = ref("All");
const stockHistory = ref([]), historyLoading = ref(false);
const orderDetails = ref(new Set());
const latest = ref("");
const latestPreorder = ref(false);
const demoMode=document.querySelector('meta[name="bd-demo"]')?.content==="1";
const financePeriod = ref("");
const fulfillmentFilter = ref("All");
const warrantyFilter = ref("All");
const orderSort = ref("newest");
const galleryFilter = ref("All");
const salesView = ref("Sales");
const todayKey = () => new Date().toLocaleDateString("sv-SE",{timeZone:"Asia/Manila"});
const coverage = o => !o.expires ? "Unconfirmed" : o.expires < todayKey() ? "Expired" : (Date.parse(o.expires)-Date.parse(todayKey()))/86400000 <= 30 ? "Expiring soon" : "Active";
const isDue = o => o.status !== "Cancelled" && fulfillment(o) === "Awaiting arrival" && o.eta && o.eta <= todayKey();
async function copyWarrantyCode(code) {
    try { await navigator.clipboard.writeText(code); notifySaved("Warranty code copied"); }
    catch { showError("Select the transaction code on the record to copy it manually."); }
}
import Photo from "./Photo.vue";
const icons = [
    LayoutDashboard,
    Watch,
    ListChecks,
    Package,
    ChartColumn,
    ShieldCheck,
    Images,
    MessageSquareText,
];
const nav = ref(false),
    show = ref(false),
    query = ref(""),
    ready = ref(false);
const modalTitle = computed(
    () =>
        ({
            Sale: "New pre-order",
            watch: form.value.id ? "Edit watch" : "Add watch",
            expense: "Add expense",
            "Supplier sale": "Record supplier-direct sale",
            "Edit sale": "Edit recorded sale",
            Proof: "Upload payment proof",
            Warranty: "Edit warranty",
            Transaction: form.value.id ? "Edit transaction" : "New transaction",
            Downpayment: "Record downpayment",
            "Set required DP": "Required downpayment",
            "Update ETA": "Estimated arrival",
            "Stock adjustment": "Adjust stock",
            "Stock history": "Stock movement history",
            "Cancel order": "Cancel pre-order",
            Reconcile: "Reconcile cancellation",
        })[kind.value] || kind.value,
);
const modalIcon = computed(
    () =>
        ({
            Sale: Package,
            watch: Watch,
            Transaction: Images,
            Proof: Files,
            Warranty: ShieldCheck,
            expense: ChartColumn,
            "Update ETA": Package,
        })[kind.value] || Receipt,
);
const saveLabel = computed(
    () =>
        ({
            Sale: "Create pre-order",
            watch: form.value.id ? "Save changes" : "Add watch",
            expense: "Save expense",
            "Supplier sale": "Record sale",
            "Edit sale": "Save sale changes",
            Proof: "Upload proof",
            Warranty: "Update warranty",
            "Update ETA": "Save ETA",
            "Set required DP": "Save percentage",
            "Record payment": "Record payment",
            "Stock adjustment": "Save adjustment",
            "Cancel order": "Confirm cancellation",
            Reconcile: "Save settlement",
        })[kind.value] || "Save",
);
function closeAdmin() {
    if (busy.value) return;
    error.value = "";
    modal.value.close();
}
function go(t) {
    if (!visibleTabs.value.includes(t)) return;
    paymentFilter.value = "All";
    fulfillmentFilter.value = warrantyFilter.value = galleryFilter.value = "All";
    orderSort.value = "newest";
    salesView.value = "Sales";
    tab.value = t;
    available.value = "All";
    query.value = "";
    nav.value = false;
    orderDetails.value = new Set();
    error.value = "";
    window.scrollTo({ top: 0, behavior: "instant" });
}
const match = (row) =>
    Object.values(row)
        .join(" ")
        .toLowerCase()
        .includes(query.value.trim().toLowerCase());
const inventory = computed(() =>
    db.value.watches.filter(
        (w) =>
            match(w) &&
            (available.value === "All" ||
                (available.value === "In stock") === !!w.stock),
    ),
);
const totalReceived = o => (o.payments || []).reduce((n,p) => n + Number(p.amount),0);
const fulfillment = o => o.fulfillment_status || (o.status === "Ready" ? "Ready" : o.direct_sale ? "Handed over" : "Awaiting arrival");
function toggleDetails(id) {
    const next = new Set(orderDetails.value);
    next.has(id) ? next.delete(id) : next.add(id);
    orderDetails.value = next;
}
async function viewStockHistory(w) {
    stockHistory.value = [];
    historyLoading.value = true;
    edit("Stock history", w);
    try { stockHistory.value = (await axios.get("/stock-history/"+w.id)).data; }
    catch { error.value = "Unable to load stock history. Close and try again."; }
    finally { historyLoading.value = false; }
}
const pending = computed(() => db.value.orders.filter(activeOrder).length);
const months = computed(() =>
    Array.from({ length: 6 }, (_, i) => {
        const now = new Date(),
            date = new Date(now.getFullYear(), now.getMonth() - 5 + i, 1);
        const key =
            date.getFullYear() +
            "-" +
            String(date.getMonth() + 1).padStart(2, "0");
        return {
            name: date.toLocaleString("en", { month: "short" }),
            total: sum(
                sales.value.filter((o) => o.sold.startsWith(key)),
                "price",
            ),
            expenses: sum(db.value.expenses.filter(e => (e.date || "").startsWith(key)), "amount"),
        };
    }),
);
const peak = computed(() => Math.max(1, ...months.value.flatMap((m) => [m.total, m.expenses])));
const db = ref(),
    email = ref("admin@store.local"),
    password = ref(""),
    error = ref(""),
    tab = ref("Inventory"),
    busy = ref(false),
    form = ref({}),
    modal = ref(),
    kind = ref(""),
    receipt = ref();
const tabs = [
    "Dashboard",
    "Inventory",
    "Pre-order listings",
    "Pre-orders",
    "Sales & expenses",
    "Warranty",
    "Sold Gallery",
    "FAQs & social links",
];
const money = (n) => "₱" + n.toLocaleString("en-PH");
const canViewDashboard = computed(() => db.value?.permissions?.dashboard === true);
const visibleTabs = computed(() => tabs.filter(t => t !== "Dashboard" || canViewDashboard.value));
async function load() {
    const firstLoad = !db.value;
    const data = (await axios.get("/records", { headers: { Accept: "application/json" } })).data;
    db.value = data;
    if (firstLoad || !visibleTabs.value.includes(tab.value))
        tab.value = canViewDashboard.value ? "Dashboard" : "Inventory";
}
load()
    .catch((e) => {
        if (e.response?.status !== 401) error.value = "Unable to load records.";
    })
    .finally(() => (ready.value = true));
const invoiceReady = (o) => o.status === "Paid" && !!o.sold && o.balance === 0;
const saleSource = o => !o.direct_sale ? "Pre-order" : o.watch_id === null ? "Supplier-direct" : "Inventory sale";
const canCorrectPayment = o => !!o.direct_sale && o.payments?.length === 1 && o.payments[0].kind === "Full payment" && Number(o.payments[0].amount) === Number(o.price);
const sales = computed(() => db.value.orders.filter((o) => o.sold));
const periodSales = computed(() => sales.value.filter(o => !financePeriod.value || o.sold.startsWith(financePeriod.value)));
const periodExpenses = computed(() => db.value.expenses.filter(e => !financePeriod.value || e.date.startsWith(financePeriod.value)));
const financialPeriods = computed(() => [...new Set([...sales.value.map(o=>o.sold.slice(0,7)),...db.value.expenses.map(e=>e.date.slice(0,7))])].sort().reverse());
const galleryPosts = computed(() => db.value.posts.filter(p => match(p) && (galleryFilter.value==="All" || (galleryFilter.value==="Published")===!!p.published)));
const preorders = computed(() => db.value.orders.filter(o=>!o.direct_sale));
const awaitingBalance = computed(() => preorders.value.filter(activeOrder).reduce((n,o)=>n+Number(o.balance || 0),0));
const warrantyCounts = computed(()=>Object.fromEntries(["Active","Expiring soon","Expired","Unconfirmed"].map(s=>[s,sales.value.filter(o=>coverage(o)===s).length])));
async function viewInvoice(o) {
    if (!invoiceReady(o)) return;
    try {
        receipt.value = (await axios.get("/invoice/" + o.id)).data;
        edit("Invoice");
    } catch (e) {
        showError(e.response?.data?.message || "Unable to load this invoice.");
    }
}
const salesMonth = ref("");
const showAllModels = ref(false);
const salesMonths = computed(() =>
    [...new Set(sales.value.map((o) => o.sold.slice(0, 7)))].sort().reverse(),
);
const monthLabel = (key) =>
    key
        ? new Date(key + "-01T12:00:00").toLocaleDateString("en-PH", {
              month: "long",
              year: "numeric",
          })
        : "All time";
function rankModels(watches, completedSales, month) {
    const models = new Map();
    const inventory = new Map(watches.map((w) => [w.id, w]));
    for (const sale of completedSales) {
        if (!sale.sold.startsWith(month)) continue;
        // Use the invoice snapshot so edits to inventory don't change past sales.
        const key = sale.item.trim().replace(/\s+/g, " ").toLowerCase();
        if (!models.has(key))
            models.set(key, {
                name: sale.item,
                watch: inventory.get(sale.watch_id),
                units: 0,
                revenue: 0,
                profit: 0,
            });
        const row = models.get(key);
        row.units++;
        row.revenue += Number(sale.price);
        row.profit += sale.price - sale.cost;
    }
    return [...models.values()].sort(
        (a, b) =>
            b.units - a.units ||
            b.revenue - a.revenue ||
            a.name.localeCompare(b.name),
    );
}
const rankedModels = computed(() => rankModels(db.value.watches, sales.value, salesMonth.value));
const sum = (rows, key) => rows.reduce((s, r) => s + Number(r[key] ?? 0), 0);
const cancelled = computed(()=>db.value.orders.filter(o=>o.status==="Cancelled"));
const settlements = computed(()=>({refund:sum(cancelled.value,"refund_amount"), retained:sum(cancelled.value,"retained_amount"), unreconciled:cancelled.value.filter(o=>o.refund_amount==null && (o.deposit>0 || o.payments?.length)).length}));
const stats = computed(() => {
    let revenue = sum(periodSales.value, "price"),
        cost = sum(periodSales.value, "cost"),
        expenses = sum(periodExpenses.value, "amount");
    return {
        Sales: revenue,
        "Watch cost": cost,
        "Gross profit": revenue - cost,
        Expenses: expenses,
        "Net profit": revenue - cost - expenses,
    };
});
const paymentFilter = ref("All");
const groups = {
    All: () => true,
    Pending: (o) => o.status === "Pending",
    "DP received": (o) => ["Processing", "Ready"].includes(o.status),
    "Fully paid": (o) => o.status === "Paid",
    Cancelled: (o) => o.status === "Cancelled",
};
const searched = computed(() => orders.value.filter(match));
const matchingOrders = computed(() =>
    searched.value.filter(groups[paymentFilter.value])
    .filter(o => tab.value !== "Pre-orders" || fulfillmentFilter.value === "All" || (fulfillmentFilter.value === "Arrival due" ? isDue(o) : o.status !== "Cancelled" && fulfillment(o) === fulfillmentFilter.value))
    .filter(o => tab.value !== "Warranty" || warrantyFilter.value === "All" || coverage(o) === warrantyFilter.value)
    .sort((a,b)=>orderSort.value==="oldest"?a.id-b.id:orderSort.value==="balance"?Number(b.balance||0)-Number(a.balance||0):orderSort.value==="eta"?(a.eta||"9999").localeCompare(b.eta||"9999"):orderSort.value==="expiry"?(a.expires||"9999").localeCompare(b.expires||"9999"):tab.value==="Pre-orders"?Number(activeOrder(b))-Number(activeOrder(a))||b.id-a.id:b.id-a.id),
);
const orders = computed(() =>
    tab.value === "Pre-orders"
        ? db.value.orders
              .filter((o) => !o.direct_sale)
              .sort((a, b) => Number(activeOrder(b)) - Number(activeOrder(a)))
        : tab.value === "Sales & expenses"
            ? periodSales.value
            : tab.value === "Warranty" ? sales.value
            : db.value.orders,
);
const pictures = ref([]),
    revision = ref(0);
const photoError = ref("");
const fieldErrors = ref({});
function clearFieldError(name) { delete fieldErrors.value[name]; }
function removePhoto(i) {
    const [p] = pictures.value.splice(i, 1);
    if (p?.file) URL.revokeObjectURL(p.url);
    photoError.value = "";
}
function setCoverPhoto(i) {
    if (i > 0 && i < pictures.value.length) pictures.value.unshift(...pictures.value.splice(i, 1));
    photoError.value = "";
}
function movePhoto(i, offset) {
    const j = i + offset;
    if (i < 0 || j < 0 || i >= pictures.value.length || j >= pictures.value.length) return;
    [pictures.value[i], pictures.value[j]] = [pictures.value[j], pictures.value[i]];
}
function addPhotos(e) {
    const files = Array.from(e.target.files);
    e.target.value = "";
    addPhotoFiles(files);
}
function addPhotoFiles(files) {
    if (!files.length) return;
    const feedback = kind.value === "watch" ? photoError : error;
    if (files.length + pictures.value.length > 10 || files.some(f => f.size > 4194304)) {
        feedback.value = "Choose up to 10 photos, each 4 MB or smaller.";
        return;
    }
    if (files.some(f => !["image/jpeg","image/png","image/webp"].includes(f.type))) {
        feedback.value = "Choose JPG, PNG or WebP photos.";
        return;
    }
    feedback.value = "";
    for (const file of files) pictures.value.push({ file, url: URL.createObjectURL(file) });
}
const selectedWatch = computed(() =>
    db.value?.watches.find((w) => w.id === form.value.watch_id),
);
const dpTotal = computed(() =>
    kind.value === "Sale" ? selectedWatch.value?.price : form.value.price,
);
const requiredDP = computed(() => {
    const pct = Number(form.value.dp_percent);
    if (!(pct > 0 && pct <= 100)) return 0;
    return Math.round((dpTotal.value * Math.round(pct * 100)) / 10000);
});
const orderPreview = ref("");
function choosePhoto(file) {
    if (orderPreview.value) URL.revokeObjectURL(orderPreview.value);
    orderPreview.value = file ? URL.createObjectURL(file) : "";
    form.value.watch_image = file;
}
function edit(name, row = {}) {
    choosePhoto(null);
    revision.value++;
    while (pictures.value.length) removePhoto(0);
    if (row.photo)
        pictures.value = [row.photo, ...JSON.parse(row.gallery || "[]")].map(
            (path) => ({ path }),
        );
    kind.value = name;
    form.value = { ...row };
    if (name === "Sale") form.value = { watch_id: "", dp_percent: "" };
    if (name === "watch") {
        photoError.value = ""; fieldErrors.value = {};
        form.value.stock ??= 1;
        form.value.condition ??= null;
        form.value.collection ??= null;
        form.value.consigned = !!Number(row.consigned);
        form.value.limited_edition = !!Number(row.limited_edition);
        form.value.discontinued_model = !!Number(row.discontinued_model);
        form.value.original_price = row.id ? row.price : null;
        form.value.listing_type ??= tab.value === "Pre-order listings" ? "preorder" : "in_stock";
        if (row.id) form.value.expected_version = row.version;
        specifications.value = (row.specifications || "")
            .split("\n")
            .filter(Boolean)
            .map((line) => {
                const i = line.indexOf(":");
                return i < 1
                    ? ["Details", line]
                    : [line.slice(0, i), line.slice(i + 1).trim()];
            });
        if (!specifications.value.length)
            specifications.value = [
                ["Movement", ""],
                ["Case size", ""],
                ["Case material", ""],
                ["Water resistance", ""],
            ];
    }
    if (name === "Mark as sold")
        form.value = {
            watch_id: row.id,
            expected_stock: row.stock,
            expected_version: row.version,
            cost: row.cost,
            accept_loss: false,
            price: row.price,
            item: row.brand + " " + row.model,
            serial_number: "",
        };
    if (name === "Supplier sale")
        form.value = { item:"", sale_reference:"", customer:"", contact:"", serial_number:"", cost:"", price:"", sold:todayKey(), expires:"", accept_loss:false, request_key:requestKey(), editable_payment:true };
    if (name === "Edit sale")
        form.value = { ...row, sale_reference:row.sale_reference || "", serial_number:row.serial_number || "", expires:row.expires || "", reason:"", accept_loss:false, editable_payment:canCorrectPayment(row), expected_version:row.sale_version ?? 1 };
    if (name === "Warranty") { form.value.serial_number ??= ""; form.value.original_expiry = row.expires; }
    if (name === "Downpayment") form.value.deposit = row.dp_required ?? null;
    if (name === "Stock adjustment") { form.value.quantity = 1; form.value.reason = ""; }
    if (["Cancel order", "Reconcile"].includes(name)) { form.value.refund_amount = totalReceived(row); form.value.cancellation_reason = ""; }
    if (name === "Transaction") { form.value.published = !!row.published; form.value.facebook_url ??= ""; }
    if (name === "expense" || (name === "Transaction" && !row.id))
        form.value.date = new Date().toLocaleDateString("sv-SE", {
            timeZone: "Asia/Manila",
        });
    error.value = "";
    nextTick(() => {
        modal.value.showModal();
        modal.value.scrollTop = 0;
        if (!matchMedia("(pointer:coarse)").matches)
            modal.value
                .querySelector("input:not([type=file]),select,textarea")
                ?.focus({ preventScroll: true });
    });
}
async function save(path, fields) {
    if (busy.value) return;
    busy.value = true;
    fieldErrors.value = {};
    error.value = "";
    try {
        const response = await axios.postForm("/" + path, fields);
        if (response.data?.code) {
            latest.value = response.data.code;
            latestPreorder.value = path === "order";
        }
        if (path === "logout") {
            latest.value = "";
            location.href = "/";
            return;
        }
        modal.value.close();
        password.value = "";
        try { await load(); } catch { showError("Saved successfully, but records could not refresh. Reload before making another change."); return; }
        if (path === "watch" && ["Inventory","Pre-order listings"].includes(tab.value)) {
            go(fields.listing_type === "preorder" ? "Pre-order listings" : "Inventory");
        }
        query.value = "";
        available.value = "All";
        if (path !== "login") {
            notifySaved(
                {
                    order: "Pre-order created",
                    sell: "Sale recorded",
                    "sales/supplier": "Supplier-direct sale recorded",
                    expense: "Expense saved",
                    watch: "Watch saved",
                    "transaction-post": "Transaction saved",
                    ["stock/" + fields.id]: "Stock adjusted",
                }[path] ||
                    {
                        Cancelled: "Order cancelled",
                        Ready: "Order marked ready",
                        Paid: "Payment confirmed",
                        Payment: "Payment recorded",
                        Deposit: "Downpayment recorded",
                        ETA: "Arrival date updated",
                        Proof: "Proof uploaded",
                        HandedOver: "Handover recorded",
                        Reconcile: "Cancellation reconciled",
                    }[fields.action] ||
                    "Changes saved",
            );
        }
    } catch (e) {
        if (path === "watch") fieldErrors.value = e.response?.data?.errors || {};
        error.value =
            e.response?.data?.message ||
            "Unable to save. Refresh and try again.";
        if (!modal.value.open && db.value) {
            showError(error.value);
            error.value = "";
        } else if (modal.value.open)
            await nextTick(() =>
                modal.value
                    .querySelector("[role=alert]")
                    ?.scrollIntoView({ block: "nearest" }),
            );
    } finally {
        busy.value = false;
    }
}
async function manage(o, action) {
    if (busy.value) return;
    if (await confirmOrder(o, action, money(o.balance)))
        save("manage/" + o.id, { action, expected_balance: o.balance });
}
function submit() {
    let f = form.value;
    if (kind.value === "Update ETA")
        return save("manage/" + f.id, { action: "ETA", eta: f.eta || "" });
    if (kind.value === "Record payment")
        return save("manage/" + f.id, {
            action: "Payment",
            amount: f.amount,
            expected_balance: f.balance,
        });
    if (kind.value === "Mark as sold") return save("sell", {...f, accept_loss: Number(!!f.accept_loss)});
    if (["Supplier sale", "Edit sale"].includes(kind.value)) {
        const fields = Object.fromEntries(["item","sale_reference","customer","contact","serial_number","cost","price","sold","expires"].map(k => [k,f[k] ?? ""]));
        fields.accept_loss = Number(!!f.accept_loss);
        return kind.value === "Supplier sale"
            ? save("sales/supplier", {...fields, request_key:f.request_key})
            : save("sales/"+f.id+"/edit", {...fields, expected_version:f.expected_version, reason:f.reason});
    }
    if (kind.value === "Stock adjustment")
        return save("stock/"+f.id, {id:f.id, quantity:f.quantity, reason:f.reason, expected_version:f.version});
    if (["Cancel order","Reconcile"].includes(kind.value))
        return save("manage/"+f.id, {action:kind.value === "Reconcile" ? "Reconcile" : "Cancelled", refund_amount:f.refund_amount, cancellation_reason:f.cancellation_reason});
    if (kind.value === "Set required DP")
        return save("manage/" + f.id, {
            action: "SetDP",
            dp_percent: f.dp_percent,
        });
    if (kind.value === "Downpayment")
        return save("manage/" + f.id, {
            action: "Deposit",
            deposit: f.deposit,
        });
    if (kind.value === "watch")
        f.specifications = specifications.value
            .filter(([k, v]) => v.trim())
            .map(([k, v]) => (k.trim() || "Details") + ": " + v.trim())
            .join("\n");
    if (kind.value === "watch" && f.specifications.length > 2000) { error.value = "Shorten specifications to 2,000 characters or fewer."; return; }
    if (["watch", "Transaction"].includes(kind.value)) {
        if (!pictures.value.length) {
            if (kind.value === "watch") {
                photoError.value = "Add at least one photo.";
                nextTick(() => modal.value?.querySelector("#watch-photos")?.scrollIntoView({block:"center"}));
            } else error.value = "Add at least one photo.";
            return;
        }
        const images = [];
        const layout = JSON.stringify(
            pictures.value.map((p) => p.path ?? images.push(p.file) - 1),
        );
        const body = { ...f, images, layout };
        if (kind.value === "watch") { body.condition = f.condition ?? ""; body.collection = f.collection ?? ""; body.consigned = Number(f.consigned); body.limited_edition = Number(f.limited_edition); body.discontinued_model = Number(f.discontinued_model); if (f.id) delete body.stock; }
        if (kind.value === "Transaction") body.published = Number(f.published);
        return save(
            kind.value === "watch" ? "watch" : "transaction-post",
            body,
        );
    }
    if (kind.value === "Sale") {
        f.request_key ||= requestKey();
        save("order", {...f, expected_price:selectedWatch.value?.price});
    } else if (kind.value === "Warranty")
        save("manage/" + f.id, {action:"Warranty", ...(f.expires ? {expires:f.expires}:{}), serial_number:f.serial_number ?? ""});
    else if (kind.value === "Proof")
        save("manage/" + f.id, {
            action: kind.value,
            image: f.image,
            expires: f.expires,
        });
    else save(kind.value, f);
}
const print = () => window.print();
const exporting = ref(false);
async function download() {
    if (exporting.value || !canViewDashboard.value) return;
    exporting.value = true;
    try {
        // Capture filters before the authorized dashboard snapshot is requested.
        const period = financePeriod.value, rankingPeriod = salesMonth.value;
        const {data} = await axios.get("/dashboard/records");
        const completed = data.orders.filter(o => o.sold);
        const report = buildExcelReport({
            watches: data.watches,
            sales: completed.filter(o => !period || o.sold.startsWith(period)),
            expenses: data.expenses.filter(e => !period || e.date.startsWith(period)),
            rankedModels: rankModels(data.watches, completed, rankingPeriod),
            cancelled: data.orders.filter(o => o.status === "Cancelled"),
            period: monthLabel(period),
            rankingPeriod: monthLabel(rankingPeriod),
        });
        const write = (await import("write-excel-file/browser")).default;
        await write(report, { fontFamily: "Calibri", fontSize: 10 }).toFile("Brother-Deyb.xlsx");
    } catch (e) {
        showError("Unable to export the Excel report. Please try again.");
    } finally {
        exporting.value = false;
    }
}
</script>
<template>
    <main class="admin" :class="{ signed: db }">
        <div v-if="!ready">Loading…</div>
        <section v-else-if="!db" class="login">
            <a href="/" class="logo"><BrandIdentity/></a>
            <form @submit.prevent="save('login', { email, password })">
                <small>Store management</small>
                <h2>Sign in</h2>
                <label for="email">Email</label>
                <input required id="email" type="email" placeholder="Account email" autocomplete="username" v-model.trim="email"/>
                <label for="pass">Password</label>
                <div class="relative">
                    <input
                        required
                        id="pass"
                        :type="show ? 'text' : 'password'"
                        placeholder="Password"
                        autocomplete="current-password"
                        v-model="password"
                    /><button
                        class="eye"
                        type="button"
                        :aria-label="show ? 'Hide password' : 'Show password'"
                        @click="show = !show"
                    >
                        <EyeOff v-if="show" /><Eye v-else />
                    </button>
                </div>
                <button class="pill" :disabled="busy">
                    {{ busy ? "Signing in…" : "Sign in" }}
                </button>
                <a href="/" class="text-center">Back to storefront</a>
            </form>
        </section>
        <template v-else>
            <button class="mobileNav" @click="nav = !nav">
                <Menu /> Brother Deyb
            </button>
            <button
                v-if="nav"
                aria-label="Close sidebar"
                class="shade"
                @click="nav = false"
            ></button>
            <aside :class="{ expanded: nav }">
                <div class="row">
                    <a class="logo" href="/"><BrandIdentity/></a
                    ><button class="dismiss" @click="nav = false"><X /></button>
                </div>
                <small>Management</small>
                <button
                    v-for="t in visibleTabs" :key="t"
                    :aria-current="tab === t ? 'page' : null"
                    @click="go(t)"
                >
                    <component :is="icons[tabs.indexOf(t)]" /><span>{{ t }}</span><b v-if="t === 'Pre-orders' && pending">{{ pending }}</b>
                </button>
                <a class="storeLink" href="/"><Store />View store</a
                ><button @click="save('logout', {})">
                    <LogOut /> Sign out
                </button>
            </aside>
            <div v-if="demoMode" class="demoNotice"><strong>Presentation mode</strong><span>Sample inventory and transactions. Changes stay in the demo database.</span></div>
            <div class="row flex-wrap gap-4 mb-6 workspaceHead">
                <div><h2>{{ tab }}</h2><p>{{ ({
                    Dashboard:"Your store’s performance and priorities.",
                    Inventory:"Manage on-hand watches, pricing and stock movements.",
                    "Pre-order listings":"Manage watches available by reservation and their available slots.",
                    "Pre-orders":"Follow payments, arrivals and handover.",
                    "Sales & expenses":"Review completed sales and operating costs.",
                    Warranty:"Find coverage records and upcoming expiries.",
                    "Sold Gallery":"Manage the customer stories shown on your storefront.",
                    "FAQs & social links":"Manage customer questions and social profiles."
                })[tab] }}</p></div>
                <button
                    v-if="tab === 'Sold Gallery'"
                    class="pill"
                    @click="edit('Transaction')"
                >
                    <Plus />Add gallery post
                </button>
                <button
                    class="pill"
                    v-if="canViewDashboard && tab === 'Dashboard'"
                    :disabled="exporting"
                    @click="download"
                >
                    <Download />{{ exporting ? 'Exporting...' : 'Export to Excel' }}</button
                ><button
                    v-if="[ 'Inventory', 'Pre-order listings' ].includes(tab)"
                    class="pill"
                    @click="edit('watch')"
                >
                    <Plus />{{tab==="Pre-order listings"?"Add pre-order listing":"Add watch"}}</button
                ><button
                    class="pill"
                    v-if="tab === 'Pre-orders'"
                    @click="edit('Sale')"
                >
                    New order</button
                ><div v-if="tab === 'Sales & expenses'" class="salesHeadActions">
                    <button class="outlineBtn" @click="edit('expense')">Add expense</button>
                    <button class="pill" @click="salesView='Sales';edit('Supplier sale')"><Plus />Add sale</button>
                </div>
            </div>
            <div v-if="['Dashboard','Sales & expenses'].includes(tab)" class="financePeriod"><div><CalendarDays/><span>Reporting period</span></div><select v-model="financePeriod" aria-label="Financial reporting period"><option value="">All time</option><option v-for="m in financialPeriods" :key="m" :value="m">{{monthLabel(m)}}</option></select></div>
            <div
                v-if="['Dashboard', 'Sales & expenses'].includes(tab)"
                class="metrics"
            >
                <div v-for="(n, k) in stats" :class="{negativeMetric:n<0}">
                    <span>{{ k }}</span>
                    <h3>{{ money(n) }}</h3>
                </div>
            </div>
            <div v-if="['Dashboard','Sales & expenses'].includes(tab) && cancelled.length" class="settlementStrip"><div><strong>Cancellation settlements</strong><small>All time · excluded from sales and profit</small></div><div>Refunds recorded <b>{{money(settlements.refund)}}</b></div><div>Payments retained <b>{{money(settlements.retained)}}</b></div><button class="pill" @click="go('Pre-orders'); paymentFilter='Cancelled'">{{ settlements.unreconciled }} to reconcile <ArrowUpRight/></button></div>
            <div v-if="canViewDashboard && tab === 'Dashboard'" class="overview">
                <section>
                    <div class="row">
                        <div><h3>Monthly sales</h3><p class="chartScope">Last six months · all records</p></div>
                        <button @click="go('Sales & expenses')" aria-label="Open sales">
                            <ArrowUpRight />
                        </button>
                    </div>
                    <div class="chartLegend"><span><i class="salesKey"></i> Sales</span><span><i class="expenseKey"></i> Expenses</span></div>
                    <div class="bars colorBars" aria-label="Monthly sales and expenses over the last six months">
                        <div v-for="m in months" :key="m.name">
                            <div class="barPair">
                                <div><span>{{ money(m.total) }}</span><i class="salesBar" :style="{height: (2 + (110*m.total)/peak)+'px'}" :title="m.name+' sales '+money(m.total)"></i></div>
                                <div><span>{{ money(m.expenses) }}</span><i class="expenseBar" :style="{height: (2 + (110*m.expenses)/peak)+'px'}" :title="m.name+' expenses '+money(m.expenses)"></i></div>
                            </div>
                            {{ m.name }}
                        </div>
                    </div>
                </section>
                <section>
                    <h3>Store activity</h3>
                    <button
                        v-for="(n, k) in {
                            'Units in stock': sum(db.watches.filter(w=>w.listing_type!=='preorder'), 'stock'),
                            'Pending pre-orders': pending,
                            'Paid orders': sales.length,
                        }"
                        @click="
                            go({
                                'Units in stock': 'Inventory',
                                'Pending pre-orders': 'Pre-orders',
                                'Paid orders': 'Sales & expenses',
                            }[k])
                        "
                    >
                        {{ k }} <b>{{ n }}</b><ArrowUpRight />
                    </button>
                    <button @click="go('Inventory'); available='Low stock'"><span class="activityDot amber"></span>Low-stock models <b>{{ db.watches.filter(w=>w.stock===1 && w.listing_type!=='preorder').length }}</b><ArrowUpRight/></button>
                    <button @click="go('Pre-orders'); fulfillmentFilter='Arrival due'"><span class="activityDot blue"></span>Arrival dates due <b>{{ preorders.filter(isDue).length }}</b><ArrowUpRight/></button>
                    <button @click="go('Warranty'); warrantyFilter='Expiring soon'"><span class="activityDot amber"></span>Warranties expiring <b>{{warrantyCounts['Expiring soon']}}</b><ArrowUpRight/></button>
                </section>
            </div>
            <section v-if="canViewDashboard && tab === 'Dashboard'" class="bestsellers">
                <div class="row flex-wrap gap-3">
                    <div>
                        <h3>Best-selling watches</h3>
                        <p>
                            {{ sum(rankedModels, "units") }} {{ sum(rankedModels,"units")===1 ? "unit" : "units" }} sold · Fully
                            paid orders only
                        </p>
                    </div>
                    <select
                        v-model="salesMonth"
                        aria-label="Best sellers period"
                        @change="showAllModels = false"
                    >
                        <option value="">All time</option>
                        <option
                            v-for="month in salesMonths"
                            :key="month"
                            :value="month"
                        >
                            {{ monthLabel(month) }}
                        </option>
                    </select>
                </div>
                <p v-if="!rankedModels.length" class="py-5 text-center">
                    Your first fully paid sale will appear here.
                </p>
                <div
                    v-for="(model, i) in rankedModels.slice(
                        0,
                        showAllModels ? undefined : 5,
                    )"
                    :key="model.name"
                    class="modelRank"
                >
                    <div class="modelName">
                        <span>#{{ i + 1 }}</span>
                        <Photo v-if="model.watch" :w="model.watch" />
                        <div class="grow min-w-0">
                            <strong>{{ model.name }}</strong>
                            <div class="rankBar">
                                <div
                                    :style="{
                                        width:
                                            (model.units /
                                                rankedModels[0].units) *
                                                100 +
                                            '%',
                                    }"
                                ></div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <span>Units sold</span><b>{{ model.units }}</b>
                    </div>
                    <div>
                        <span>Sales</span><b>{{ money(model.revenue) }}</b>
                    </div>
                    <div>
                        <span>Gross profit</span
                        ><b>{{ money(model.profit) }}</b>
                    </div>
                </div>
                <button
                    v-if="rankedModels.length > 5"
                    class="underline mt-3"
                    @click="showAllModels = !showAllModels"
                >
                    {{
                        showAllModels
                            ? "Show top 5"
                            : "View all " + rankedModels.length + " models"
                    }}
                </button>
            </section>
            <div v-if="latest" class="record">
                <div>
                    <strong
                        >{{
                            latestPreorder ? "Order saved" : "Sale recorded"
                        }}
                        · {{ latest }}</strong
                    ><TrackingLink v-if="latestPreorder" :code="latest" />
                </div>
                <button @click="latest = ''">Dismiss</button>
            </div>
            <div v-if="tab==='Pre-orders'" class="workspaceStats">
                <button @click="paymentFilter='Pending';fulfillmentFilter='All'"><Clock3/><span>Awaiting downpayment<b>{{preorders.filter(o=>o.status==='Pending').length}}</b></span></button>
                <button @click="paymentFilter='All';fulfillmentFilter='Arrival due'"><CalendarDays/><span>Arrival due<b>{{preorders.filter(isDue).length}}</b></span></button>
                <button @click="paymentFilter='All';fulfillmentFilter='Ready'"><Package/><span>Ready for handover<b>{{preorders.filter(o=>o.status!=='Cancelled'&&fulfillment(o)==='Ready').length}}</b></span></button>
                <div><Wallet/><span>Outstanding balance<b>{{money(awaitingBalance)}}</b></span></div>
            </div>
            <div v-if="tab==='Warranty'" class="workspaceStats">
                <button v-for="(n,label) in warrantyCounts" :key="label" @click="warrantyFilter=label" :aria-pressed="warrantyFilter===label" :data-tone="label"><ShieldCheck/><span>{{label}}<b>{{n}}</b></span></button>
            </div>
            <div v-if="tab==='Sold Gallery'" class="workspaceStats galleryStats">
                <button v-for="label in ['All','Published','Draft']" :key="label" :aria-pressed="galleryFilter===label" @click="galleryFilter=label"><Images/><span>{{label==='All'?'All posts':label}}<b>{{db.posts.filter(p=>label==='All'||(label==='Published')===!!p.published).length}}</b></span></button>
            </div>
            <div v-if="tab==='Sales & expenses'" class="workspaceSwitch" role="group" aria-label="Financial records"><button v-for="label in ['Sales','Expenses']" :aria-pressed="salesView===label" @click="salesView=label;query=''">{{label}} <span>{{label==='Sales'?periodSales.length:periodExpenses.length}}</span></button></div>
            <div class="row tools" v-if="!['Inventory', 'Pre-order listings', 'FAQs & social links'].includes(tab)">
                <select
                    v-if="tab === 'Inventory'"
                    v-model="available"
                    aria-label="Stock filter"
                >
                    <option>All</option>
                    <option>In stock</option>
                    <option>Sold out</option>
                </select>
                <h3>
                    {{
                        tab === "Dashboard"
                            ? "Orders"
                            : tab === "Inventory" ? "Watches" : tab==="Sold Gallery"?"Gallery posts":tab==="Sales & expenses"?salesView:tab==="Warranty"?"Coverage records":"Pre-orders"
                    }}
                    ·
                    {{
                        tab === "Inventory"
                            ? inventory.length
                            : tab === "Sold Gallery"
                              ? galleryPosts.length
                              : tab==='Sales & expenses' && salesView==='Expenses' ? periodExpenses.filter(match).length : matchingOrders.length
                    }}
                </h3>
                <label
                    ><Search /><input
                        type="search"
                        v-model="query"
                        :placeholder="
                            tab === 'Inventory'
                                ? 'Search watches'
                                : 'Search records'
                        "
                        aria-label="Search records"
                /></label>
            </div>
            <template v-if="tab === 'Sold Gallery'">
                <p class="sectionHint">Published posts appear on the storefront. They do not affect sales or stock.</p>
                <div v-if="!galleryPosts.length" class="workspaceEmpty"><Images/><h3>No matching posts</h3><button class="outlineBtn" @click="galleryFilter='All';query=''">Show all posts</button></div>
                <div v-else class="galleryAdminGrid">
                    <article v-for="post in galleryPosts" :key="post.id" class="galleryAdminCard">
                        <div class="galleryAdminMedia"><Photo :w="post"/><span class="galleryStatus" :class="{published:post.published}">{{post.published?'Published':'Draft'}}</span></div>
                        <div class="galleryAdminContent"><time>{{post.date}}</time><h3>{{post.title}}</h3><p>{{post.caption}}</p><button class="outlineBtn" @click="edit('Transaction',post)">Edit post <ArrowRight/></button></div>
                    </article>
                </div>
            </template>
            <StorefrontContent v-else-if="tab === 'FAQs & social links'" />
            <InventoryPanel v-else-if="['Inventory','Pre-order listings'].includes(tab)" :key="tab" :watches="db.watches.filter(w=>tab==='Pre-order listings' ? w.listing_type==='preorder' : w.listing_type!=='preorder')" :preorder="tab==='Pre-order listings'" :initialFilter="available" @edit="edit('watch',$event)" @sale="edit('Mark as sold',$event)" @adjust="edit('Stock adjustment',$event)" @history="viewStockHistory"/>
            <template v-else>
                <template v-if="tab === 'Sales & expenses' && salesView==='Expenses'">
                    <div v-if="!periodExpenses.filter(match).length" class="workspaceEmpty"><Receipt/><h3>No expenses found</h3><button class="pill" @click="edit('expense')">Add expense</button></div>
                    <div v-else class="expenseTable"><div class="expenseHeader"><span>Expense</span><span>Date</span><span>Amount</span></div><div v-for="e in periodExpenses.filter(match)" :key="e.id" class="expenseLine"><strong>{{e.description}}</strong><time>{{e.date}}</time><b>{{money(e.amount)}}</b></div><div class="expenseLine total"><strong>Filtered total</strong><span></span><b>{{money(sum(periodExpenses.filter(match),'amount'))}}</b></div></div>
                </template>
                <template v-else>
                <div v-if="tab==='Pre-orders'||tab==='Warranty'" class="orderFilterBar">
                    <label v-if="tab==='Pre-orders'">Fulfillment<select v-model="fulfillmentFilter" aria-label="Fulfillment filter"><option v-for="s in ['All','Awaiting arrival','Arrival due','Ready','Handed over']">{{s}}</option></select></label>
                    <label v-if="tab==='Warranty'">Coverage<select v-model="warrantyFilter" aria-label="Warranty coverage filter"><option v-for="s in ['All','Active','Expiring soon','Expired','Unconfirmed']">{{s}}</option></select></label>
                    <label>Sort by<select v-model="orderSort" aria-label="Sort records"><option value="newest">Newest first</option><option value="oldest">Oldest first</option><template v-if="tab==='Pre-orders'"><option value="eta">Arrival date</option><option value="balance">Highest balance</option></template><option v-else value="expiry">Expiry date</option></select></label>
                </div>
                <button
                    class="outlineBtn my-4"
                    v-if="canViewDashboard && tab === 'Dashboard' && !db.orders.length"
                    @click="
                        go('Pre-orders');
                        edit('Sale');
                    "
                >
                    <Plus />New order
                </button>
                <div
                    class="paymentFilters"
                    v-if="
                        [
                            'Pre-orders',
                            'Dashboard',
                        ].includes(tab)
                    "
                    role="group"
                    aria-label="Payment status"
                >
                    <button
                        v-for="(test, label) in groups"
                        :key="label"
                        :aria-pressed="paymentFilter === label"
                        :data-status="
                            [
                                null,
                                'Pending',
                                'Processing',
                                'Paid',
                                'Cancelled',
                            ][Object.keys(groups).indexOf(label)]
                        "
                        @click="paymentFilter = label"
                    >
                        {{ label }}
                        <span>{{ searched.filter(test).length }}</span>
                    </button>
                </div>
                <div v-if="!matchingOrders.length" class="workspaceEmpty"><Package/><h3>No matching records</h3><button class="outlineBtn" @click="query='';paymentFilter=fulfillmentFilter=warrantyFilter='All'">Clear search and filters</button></div>
                <div
                    v-for="o in matchingOrders"
                    :key="o.id"
                    class="record orderRow compactOrder"
                    :data-status="o.status"
                    :data-coverage="tab==='Warranty'?coverage(o):null"
                >
                    <div class="orderIdentity">
                        <strong>{{ o.item }}</strong>
                        <p v-if="o.sale_reference">Ref. {{ o.sale_reference }}</p>
                        <span v-if="tab==='Sales & expenses'" class="saleSource" :data-supplier="saleSource(o)==='Supplier-direct'">{{saleSource(o)}}</span>
                        <p>{{ o.customer }} · {{ o.contact }}</p>
                        <span class="orderCode">{{ o.code }}</span><p v-if="o.serial_number || tab==='Warranty'" class="orderSerial">Serial: <b>{{o.serial_number || "Not recorded"}}</b></p>
                    </div>
                    <div class="orderAmounts">
                        <template v-if="tab!=='Warranty'">
                        <PaymentStatus :status="o.status" />
                        <time class="ml-2 text-xs text-neutral-500">{{
                            o.sold || o.ordered
                        }}</time>
                        <p>
                            {{ money(o.price)
                            }}<span
                                v-if="o.status === 'Pending' && o.dp_required"
                            >
                                · Required DP {{ Number(o.dp_percent) }}% ·
                                {{ money(o.dp_required) }}</span
                            ><span v-if="o.deposit">
                                · DP {{ money(o.deposit) }}
                                <span v-if="activeOrder(o)"
                                    >· Balance {{ money(o.balance) }}</span
                                ></span
                            >
                            <span v-if="o.sold"
                                >· Profit {{ money(o.price - o.cost) }}</span
                            >
                        </p>
                        <p v-if="!o.direct_sale && o.status !== 'Cancelled' && tab!=='Sales & expenses'" class="fulfillmentLine">Fulfillment: {{ fulfillment(o) }} <span v-if="o.eta">· ETA {{ o.eta }}</span></p>
                        <p v-if="o.status==='Cancelled' && o.refund_amount!=null">Refund {{money(o.refund_amount)}} · Retained {{money(o.retained_amount)}}</p>
                        </template>
                        <div v-else class="coverageSummary"><div class="coverageLine"><span :data-tone="coverage(o)">{{coverage(o)}}</span></div><div><span>Start date</span><time>{{o.sold || 'Not set'}}</time></div><div><span>Expiry date</span><time>{{o.expires || 'Not set'}}</time></div></div>
                    </div>
                    <div class="orderQuick">
                        <button v-if="tab==='Sales & expenses' && o.status==='Paid' && o.sold" class="pill" @click="edit('Edit sale',o)">Edit sale</button>
                        <button v-if="tab==='Pre-orders' && o.status==='Pending' && !o.dp_required" class="pill" @click="edit('Set required DP',o)">Set DP %</button>
                        <button v-else-if="tab==='Pre-orders' && o.status==='Pending' && o.dp_required && o.dp_required<o.price" class="pill" @click="edit('Downpayment',o)">Record downpayment</button>
                        <button v-else-if="tab==='Pre-orders' && o.status==='Pending'" class="pill" @click="manage(o,'Paid')">Mark fully paid</button>
                        <button v-else-if="tab==='Pre-orders' && activeOrder(o) && o.deposit" class="pill" @click="edit('Record payment',o)">Record payment</button>
                        <button v-else-if="tab==='Pre-orders' && o.status==='Paid' && fulfillment(o)==='Awaiting arrival'" class="pill" @click="manage(o,'Ready')">Mark ready</button>
                        <button v-else-if="tab==='Pre-orders' && o.status==='Paid' && fulfillment(o)==='Ready'" class="pill" @click="manage(o,'HandedOver')">Mark handed over</button>
                        <button v-else-if="tab==='Warranty'" class="pill" @click="edit('Warranty',o)">Edit warranty</button>
                        <button v-else-if="invoiceReady(o)" @click="viewInvoice(o)">Invoice ↗</button>
                        <button v-else-if="tab==='Pre-orders' && o.status==='Cancelled' && o.refund_amount==null" @click="edit('Reconcile',o)">Reconcile</button>
                        <button v-if="tab==='Warranty'" class="outlineBtn" @click="copyWarrantyCode(o.code)">Copy warranty code</button>
                        <button v-else class="outlineBtn" :aria-expanded="orderDetails.has(o.id)" @click="toggleDetails(o.id)"> {{orderDetails.has(o.id)?'Hide details':'Details & actions'}} </button>
                    </div>
                    <div v-if="orderDetails.has(o.id)" class="orderExpanded">
                        <div v-if="!o.direct_sale"><TrackingLink :code="o.code" /><ArrivalDate v-if="o.status!=='Cancelled'" :date="o.eta"><button @click="edit('Update ETA',o)">{{o.eta?'Edit ETA':'Set ETA'}}</button></ArrivalDate></div>
                        <div v-if="o.payments?.length" class="orderPaymentHistory"><strong>Payment history</strong><div v-for="(p,i) in o.payments" :key="i">{{p.paid_on}} · {{p.kind}} <b>{{money(p.amount)}}</b></div></div>
                        <div class="orderExtraActions">
                    <template v-if="tab === 'Pre-orders' && activeOrder(o)"
                        ><button
                            v-if="o.status === 'Pending' && o.dp_required"
                            @click="edit('Set required DP', o)"
                        >
                            {{ o.dp_required ? "Edit DP %" : "Set DP %" }}
                        </button>
                        <button
                            v-if="
                                o.status === 'Pending' && !o.dp_required &&
                                o.price > 1 &&
                                o.dp_required !== o.price
                            "
                            @click="edit('Downpayment', o)"
                        >
                            Record downpayment
                        </button>
                        <button
                            v-if="o.status === 'Processing'"
                            @click="manage(o, 'Ready')"
                        >
                            Mark ready
                        </button>
                        <button v-if="o.status!=='Pending' || !o.dp_required || o.dp_required<o.price" @click="manage(o, 'Paid')">
                            Mark fully paid</button
                        ><button class="cancelOrder" @click="totalReceived(o) || o.deposit ? edit('Cancel order',o) : manage(o, 'Cancelled')">
                            Cancel
                        </button></template
                    >
                    <template v-if="tab === 'Warranty'"
                        >Ends {{ o.expires }}
                        </template
                    >
                    <template v-if="['Pre-orders', 'Sales & expenses'].includes(tab)"
                        ><a
                            v-if="o.proof"
                            :href="'/proof/' + o.id"
                            target="_blank"
                            rel="noopener noreferrer"
                            >View proof ↗</a
                        ><button @click="edit('Proof', o)">
                            {{ o.proof ? 'Replace proof' : 'Upload proof' }}
                        </button></template
                    >
                    <button v-if="invoiceReady(o) && tab==='Pre-orders' && ['Awaiting arrival','Ready'].includes(fulfillment(o))" @click="viewInvoice(o)">
                        Invoice ↗
                    </button>
                    <p v-if="o.status==='Cancelled' && o.cancellation_reason">Reason: {{o.cancellation_reason}}</p>
                    </div></div>
                </div></template></template
            ></template
        >
        <p role="alert" class="adminError">{{ error }}</p>
    </main>
    <dialog
        ref="modal"
        class="sheetModal"
        :aria-label="modalTitle"
        :class="{
            wide: ['watch', 'Sale', 'Invoice', 'Transaction'].includes(kind),
            watchEditorModal: kind === 'watch',
        }"
        @cancel.prevent="closeAdmin"
        @click.self="closeAdmin"
    >
        <div class="panel">
            <div class="modalHead">
                <span class="modalIcon"><component :is="modalIcon" /></span>
                <div>
                    <small>{{kind==="watch"?"Product listing":"Brother Deyb Timepieces"}}</small>
                    <h2>{{ modalTitle }}</h2>
                </div>
                <button aria-label="Close" :disabled="busy" @click="closeAdmin">
                    <X />
                </button>
            </div>
            <div v-if="kind === 'Stock history'" class="stockHistory">
                <h3>{{form.brand}} {{form.model}}</h3><p>Current {{form.listing_type==="preorder"?"reservation slots":"stock"}}: {{form.stock}}</p>
                <p v-if="historyLoading">Loading stock movements…</p>
                <p v-else-if="!stockHistory.length">No recorded stock movements.</p>
                <div v-for="m in stockHistory" :key="m.id" class="stockHistoryRow"><div><strong>{{m.reason}}</strong><p>{{m.created_at}}</p></div><div><b :class="m.quantity>0?'positive':'negative'">{{m.quantity>0?'+':''}}{{m.quantity}}</b><p>Balance {{m.balance}}</p></div></div>
                <p role="alert">{{error}}</p><button class="outlineBtn" @click="closeAdmin">Close</button>
            </div>
            <div v-else-if="kind === 'Invoice' && receipt" class="invoiceBody">
                <div class="row">
                    <small>Payment record</small>
                    <PaymentStatus :status="receipt.status" />
                </div>
                <strong>{{ receipt.code }}</strong>
                <p>Issued {{ receipt.sold }} · Ordered {{ receipt.ordered }}</p>
                <small>Billed to</small>
                <h3>{{ receipt.customer }}</h3>
                <p>{{ receipt.contact }}</p>
                <div class="row gap-3 py-4 border-y border-neutral-200">
                    <strong>1 × {{ receipt.item }}</strong
                    ><b>{{ money(receipt.price) }}</b>
                </div>
                <h3>Payment history</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Payment</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(p, i) in receipt.payments" :key="i">
                            <td>{{ p.paid_on }}</td>
                            <td>{{ p.kind }}</td>
                            <td>{{ money(p.amount) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div class="row mt-5">
                    <strong>Total paid</strong
                    ><strong>{{
                        money(sum(receipt.payments, "amount"))
                    }}</strong>
                </div>
                <div class="row mt-2">Balance due <b>₱0</b></div>
                <p v-if="receipt.serial_number">Serial number: <strong>{{receipt.serial_number}}</strong></p><p>Warranty through {{ receipt.expires }}</p>
                <div class="modalActions">
                    <button class="outlineBtn" @click="closeAdmin">Close</button
                    ><button class="pill" @click="print">
                        Print / Save PDF
                    </button>
                </div>
            </div>
            <form v-else @submit.prevent="submit" :key="revision" :class="{watchEditorForm:kind === 'watch'}">
                <template v-if="kind==='Stock adjustment'">
                    <strong>{{form.brand}} {{form.model}}</strong>
                    <p>Current available {{form.listing_type==="preorder"?"reservation slots":"stock"}}: {{form.stock}}</p>
                    <label>Quantity change<input type="number" required :min="-form.stock" v-model.number="form.quantity" placeholder="Positive to add, negative to remove"/></label>
                    <p>New {{form.listing_type==="preorder"?"slot count":"stock"}}: <b>{{Number(form.stock)+Number(form.quantity||0)}}</b></p>
                    <label>Reason<input required maxlength="150" v-model.trim="form.reason" placeholder="e.g. New delivery, stock correction"/></label>
                    <p class="text-sm">Adjustments are recorded in the stock movement history.</p>
                </template>
                <template v-if="['Cancel order','Reconcile'].includes(kind)">
                    <strong>{{form.item}} · {{form.customer}}</strong>
                    <div class="row">Payments received <b>{{money(totalReceived(form))}}</b></div>
                    <label>Refund amount (₱)<input required type="number" min="0" :max="totalReceived(form)" v-model.number="form.refund_amount"/></label>
                    <p>Amount retained: <b>{{money(totalReceived(form) - Number(form.refund_amount||0))}}</b></p>
                    <label>Cancellation / settlement reason<textarea required maxlength="500" rows="3" v-model.trim="form.cancellation_reason"/></label>
                    <p>This records the settlement only. Send any agreed refund separately; confirm the amount before saving.</p>
                </template>
                <template v-if="kind === 'Mark as sold'">
                    <div class="saleWatch"><Photo v-if="selectedWatch" :w="selectedWatch"/><div><strong>{{form.item}}</strong><p v-if="selectedWatch?.reference">Ref. {{selectedWatch.reference}}</p><span>{{form.expected_stock}} available → {{form.expected_stock-1}} after sale</span></div></div>
                    <label>Final sale price (₱)<input type="number" min="1" max="999999999" step="1" required v-model.number="form.price"/></label>
                    <div class="saleProfit"><span>Unit cost <b>{{money(form.cost)}}</b></span><span>Profit <b :class="Number(form.price)<form.cost?'negative':'positive'">{{form.price!=='' && Number(form.price)>0?money(Number(form.price)-form.cost):'—'}}</b></span></div>
                    <label v-if="form.price!=='' && Number(form.price)<form.cost" class="lossWarning"><input type="checkbox" required v-model="form.accept_loss"/> I confirm this sale is below the unit cost (loss of {{money(form.cost-form.price)}}).</label>
                    <label>Serial number (optional)<input maxlength="100" placeholder="Serial on watch caseback or card" autocomplete="off" v-model.trim="form.serial_number"/></label>
                    <div class="saleOptionalFields"><label>Customer name (optional)<input maxlength="120" placeholder="Walk-in customer" v-model.trim="form.customer"/></label><label>Contact (optional)<input maxlength="150" placeholder="Email or phone number" v-model.trim="form.contact"/></label></div>
                    <p class="saleNotice"><CircleCheck/> Records one fully paid sale and creates a warranty code.</p>
                </template>
                <template v-if="['Supplier sale','Edit sale'].includes(kind)">
                    <div class="saleContext"><strong>{{kind==='Supplier sale'?'Supplier to client · No inventory':saleSource(form)}}</strong>
                        <p>{{kind==='Supplier sale'?'Record a fully paid watch sold directly from your supplier. No inventory listing or stock movement will be created.':'Correct the recorded transaction. Its original code, inventory link and stock movement stay unchanged.'}}</p>
                        <small v-if="kind==='Edit sale'">{{form.code}}</small>
                    </div>
                    <label>Watch brand and model<input required maxlength="255" placeholder="e.g. Seiko Prospex Speedtimer" v-model.trim="form.item"/></label>
                    <div class="saleOptionalFields">
                        <label>Reference (optional)<input maxlength="100" placeholder="Model reference" v-model.trim="form.sale_reference"/></label>
                        <label>Serial number (optional)<input maxlength="100" v-model.trim="form.serial_number"/></label>
                    </div>
                    <div class="saleOptionalFields">
                        <label>Unit cost (₱)<input required type="number" min="0" max="999999999" step="1" v-model.number="form.cost"/></label>
                        <label>Selling price (₱)<input required type="number" min="1" max="999999999" step="1" :readonly="!form.editable_payment" v-model.number="form.price"/></label>
                    </div>
                    <div class="saleProfit"><span>Gross profit <b :class="Number(form.price)<Number(form.cost)?'negative':'positive'">{{form.price!=='' && form.cost!==''?money(Number(form.price)-Number(form.cost)):'—'}}</b></span></div>
                    <label v-if="form.price!=='' && form.cost!=='' && Number(form.price)<Number(form.cost)" class="lossWarning"><input type="checkbox" required v-model="form.accept_loss"/> I confirm this sale is below cost.</label>
                    <div class="saleOptionalFields">
                        <label>Sale date<input required type="date" :max="todayKey()" :readonly="!form.editable_payment" v-model="form.sold"/></label>
                        <label>Warranty expiry (optional)<input type="date" :min="form.sold" v-model="form.expires"/></label>
                    </div>
                    <p v-if="kind==='Supplier sale'" class="saleNotice"><CircleCheck/> A warranty code will be generated. Leave expiry blank for one year of coverage from the sale date.</p>
                    <p v-else-if="!form.editable_payment" class="saleContextNote">Sale price and date are locked to preserve the original payment history.</p>
                    <div class="saleOptionalFields">
                        <label>Customer name (optional)<input maxlength="120" placeholder="Walk-in customer" v-model.trim="form.customer"/></label>
                        <label>Contact (optional)<input maxlength="150" placeholder="Email or phone number" v-model.trim="form.contact"/></label>
                    </div>
                    <label v-if="kind==='Edit sale'">Reason for correction (optional)<textarea maxlength="500" rows="2" v-model.trim="form.reason" placeholder="e.g. Corrected supplier cost"/></label>
                </template>
                <template v-if="kind === 'Record payment'">
                    <strong>{{ form.item }} · {{ form.customer }}</strong>
                    <div v-for="p in form.payments" class="row text-sm">
                        {{ p.kind }} · {{ p.paid_on
                        }}<b>{{ money(p.amount) }}</b>
                    </div>
                    <div class="row">
                        Balance due<strong>{{ money(form.balance) }}</strong>
                    </div>
                    <label
                        >Payment received (₱)<input
                            type="number"
                            min="1"
                            :max="form.balance"
                            required
                            v-model.number="form.amount"
                    /></label>
                    <p v-if="form.amount > 0 && form.amount <= form.balance">
                        {{
                            form.amount === form.balance
                                ? "Full payment · Invoice will be available"
                                : "New balance · " +
                                  money(form.balance - form.amount)
                        }}
                    </p>
                </template>
                <template v-if="kind === 'Downpayment'"
                    ><strong>{{ form.item }} · {{ money(form.price) }}</strong>
                    <label
                        >Amount received (₱)<input
                            type="number"
                            :min="form.dp_required || 1"
                            :max="form.price - 1"
                            required
                            v-model="form.deposit"
                    /></label>
                    <p>
                        Balance {{ money(form.price - (form.deposit || 0)) }}.
                        Confirming the non-refundable downpayment reserves one
                        unit and starts processing.
                    </p></template
                >
                <template v-if="kind === 'Sale'"
                    ><select
                        aria-label="Select watch"
                        required
                        v-model="form.watch_id"
                        @change="choosePhoto(null)"
                    >
                        <option disabled value="">Select watch</option>
                        <option
                            v-for="w in db.watches.filter((w) => w.stock > 0 && w.listing_type === 'preorder')"
                            :value="w.id"
                        >
                            {{ w.brand }} {{ w.model }}
                        </option>
                    </select>
                </template>
                <div
                    v-if="kind === 'Sale' && selectedWatch"
                    class="flex gap-4 items-center"
                >
                    <img
                        v-if="orderPreview"
                        :src="orderPreview"
                        alt="Selected watch"
                        class="w-20 h-24 object-contain"
                    />
                    <Photo
                        v-else
                        :w="selectedWatch"
                        style="width: 80px; height: 94px; flex: none; margin: 0"
                    />
                    <div class="min-w-0">
                        <label
                            >Watch photo (optional)
                            <input
                                :key="form.watch_id + orderPreview"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                @change="choosePhoto($event.target.files[0])"
                        /></label>
                        <button
                            type="button"
                            v-if="orderPreview"
                            class="underline"
                            @click="choosePhoto(null)"
                        >
                            Use inventory photo
                        </button>
                        <p class="text-xs" v-else>
                            Defaults to the inventory cover. Up to 4 MB.
                        </p>
                    </div>
                </div>
                <template
                    v-if="
                        (kind === 'Sale' && selectedWatch) ||
                        kind === 'Set required DP'
                    "
                >
                    <div class="row">
                        Order total<strong>{{ money(dpTotal) }}</strong>
                    </div>
                    <label
                        >Required downpayment (%)<input
                            type="number"
                            min="0.01"
                            max="100"
                            step="0.01"
                            required
                            placeholder="e.g. 10"
                            v-model.number="form.dp_percent"
                    /></label>
                    <div
                        class="bg-neutral-100 rounded-xl p-4"
                        aria-live="polite"
                    >
                        <div class="row">
                            Required DP<strong>{{
                                requiredDP ? money(requiredDP) : "—"
                            }}</strong>
                        </div>
                        <div class="row mt-2">
                            Balance after DP<strong>{{
                                requiredDP ? money(dpTotal - requiredDP) : "—"
                            }}</strong>
                        </div>
                        <p class="text-sm">
                            Shown on the tracking link. Record payment
                            separately once received.
                        </p>
                    </div>
                </template>
                <template v-if="kind === 'Sale' || kind === 'Update ETA'">
                    <strong v-if="kind === 'Update ETA'"
                        >{{ form.item }} · {{ form.customer }}</strong
                    >
                    <label
                        >Estimated arrival (ETA)
                        <input
                            type="date"
                            v-model="form.eta"
                            :min="
                                form.ordered ||
                                new Date().toLocaleDateString('sv-SE', {
                                    timeZone: 'Asia/Manila',
                                })
                            "
                        />
                    </label>
                    <button
                        type="button"
                        v-if="form.eta"
                        class="underline justify-self-start text-sm"
                        @click="form.eta = ''"
                    >
                        Clear date
                    </button>
                    <span class="text-xs text-neutral-600"
                        >Visible on the client's tracking link. Leave blank to
                        show “To be confirmed”.</span
                    >
                </template>
                <template v-if="kind === 'Sale'">
                    <input
                        required
                        placeholder="Customer"
                        v-model="form.customer"
                    /><input
                        maxlength="150"
                        placeholder="Contact (optional)"
                        v-model="form.contact"
                    />
                    <label class="flex gap-2 items-start"
                        ><input
                            required
                            type="checkbox"
                            style="width: auto"
                            v-model="form.terms"
                        />The customer agrees to the required, non-refundable
                        downpayment before processing.</label
                    ></template
                >
                <WatchEditor v-if="kind === 'watch'" :form="form" :pictures="pictures" :specifications="specifications"
                    :brands="db.watches.map(w => w.brand)" :busy="busy" :photo-error="photoError" :field-errors="fieldErrors"
                    @add-photos="addPhotoFiles" @remove-photo="removePhoto" @set-cover="setCoverPhoto"
                    @move-photo="movePhoto" @clear-error="clearFieldError" />
                <label
                    class="capitalize"
                    v-for="key in kind === 'expense'
                        ? ['description', 'amount', 'date']
                         : []"
                    >{{ key
                    }}<input
                        required
                        v-model="form[key]"
                        :type="
                            key === 'amount'
                                ? 'number'
                                : key === 'description'
                                  ? 'text'
                                  : 'date'
                        "
                        :min="key === 'amount' ? 1 : undefined"
                /></label>
                <template v-if="kind === 'Warranty'">
                    <strong>{{form.item}}</strong>
                    <label>Warranty expiry<input type="date" :required="!!form.original_expiry" :min="form.sold" v-model="form.expires"/></label>
                    <label>Serial number (optional)<input maxlength="100" placeholder="Serial on watch caseback or card" autocomplete="off" v-model.trim="form.serial_number"/></label>
                    <p>Updates appear when the customer checks their warranty code.</p>
                </template>
                <template v-if="kind === 'Transaction'">
                    <label
                        >Watch or transaction title<input
                            required
                            v-model="form.title"
                            maxlength="150"
                    /></label>
                    <label
                        >Transaction date<input
                            required
                            type="date"
                            v-model="form.date"
                    /></label>
                    <label
                        >Public details<textarea
                            required
                            maxlength="1500"
                            rows="3"
                            v-model="form.caption"
                        ></textarea>
                    </label>
                    <label>Facebook post link (optional)<input type="url" maxlength="2048" placeholder="https://www.facebook.com/..." v-model.trim="form.facebook_url"/></label>
                    <p>When a link is provided, customers can open the Facebook post from the storefront. Otherwise, the existing transaction story opens.</p>
                    <p>
                        Use photos approved for sharing. Leave out receipts,
                        payment references, contact details and tracking codes.
                    </p>
                </template>
                <template v-if="kind === 'Transaction'">
                    <label
                        >Photos · {{ pictures.length }} / 10<input
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/webp"
                            @change="addPhotos"
                    /></label>
                    <span class="text-xs"
                        >JPG, PNG or WebP · Up to 4 MB each</span
                    >
                    <div class="uploads">
                        <div v-for="(p, i) in pictures" :key="p.path || p.url">
                            <img
                                v-if="p.url"
                                :src="p.url"
                                alt="Upload preview"
                            /><Photo v-else :w="{ photo: p.path }" />
                            <button
                                type="button"
                                :disabled="!i"
                                @click="
                                    pictures.unshift(...pictures.splice(i, 1))
                                "
                            >
                                {{ i ? "Set cover" : "Cover" }}
                            </button>
                            <button
                                type="button"
                                aria-label="Remove photo"
                                @click="removePhoto(i)"
                            >
                                <X />
                            </button>
                        </div>
                    </div>
                    <label
                        v-if="kind === 'Transaction'"
                        class="flex gap-2 items-center"
                        ><input
                            style="width: auto"
                            type="checkbox"
                            v-model="form.published"
                        />Publish on storefront</label
                    >
                </template>
                <label v-if="kind === 'Proof'"
                    >Image (up to 4 MB)<input
                        type="file"
                        accept="image/jpeg,image/webp,image/png"
                        :required="kind === 'Proof' || !form.id"
                        @change="form.image = $event.target.files[0]"
                /></label>
                <div class="modalActions">
                    <p role="alert">{{ error }}</p>
                    <button
                        type="button"
                        class="outlineBtn"
                        :disabled="busy"
                        @click="closeAdmin"
                    >
                        Cancel</button
                    ><button class="pill" :disabled="busy">
                        {{
                            busy
                                ? "Saving…"
                                : kind === "Mark as sold"
                                  ? "Confirm sale"
                                  : kind === "Downpayment"
                                    ? "Confirm downpayment"
                                    : kind === "Transaction"
                                      ? form.published
                                          ? "Save and publish"
                                          : "Save draft"
                                      : saveLabel
                        }}
                    </button>
                </div>
            </form>
        </div>
    </dialog>
</template>
