<script setup>
import {
    Clock,
    CircleCheck,
    CircleX,
    CircleDollarSign,
    PackageCheck,
} from "lucide-vue-next";
defineProps({ status: String });
const states = {
    Pending: [Clock, "Pending"],
    Processing: [CircleDollarSign, "DP received"],
    Ready: [PackageCheck, "Ready · Balance due"],
    Paid: [CircleCheck, "Fully paid"],
    Cancelled: [CircleX, "Cancelled"],
};
</script>
<template>
    <span class="paymentStatus" :data-status="status" :class="status">
        <component :is="states[status]?.[0] || Clock" />{{
            states[status]?.[1] || status
        }}
    </span>
</template>
<style scoped>
.paymentStatus {
    display: inline-flex;
    align-items: center;
    vertical-align: middle;
    gap: 7px;
    border: 1px solid #ccc;
    border-radius: 30px;
    padding: 6px 11px;
    font-size: 12px;
    line-height: 1.3;
    font-weight: 600;
    white-space: nowrap;
    color: #171717;
    print-color-adjust: exact;
}
.paymentStatus svg.lucide {
    height: 16px;
    width: 16px;
    stroke-width: 2;
}
.paymentStatus {
    background: var(--chip);
    color: var(--ink);
    border-color: var(--edge);
}
</style>
