<script setup>
import { CalendarDays } from "lucide-vue-next";
defineProps({ date: String });
const format = new Intl.DateTimeFormat("en-PH", {
    day: "numeric",
    month: "short",
    year: "numeric",
});
</script>
<template>
    <div class="arrival">
        <CalendarDays aria-hidden="true" />
        <div>
            Estimated arrival
            <strong
                ><time v-if="date" :datetime="date">{{
                    format.format(new Date(date + "T12:00:00"))
                }}</time
                ><template v-else>To be confirmed</template></strong
            >
        </div>
        <slot />
    </div>
</template>
<style scoped>
.arrival {
    display: flex;
    gap: 10px;
    align-items: center;
    font-size: 13px;
    margin: 12px 0;
}
strong {
    display: block;
    font-size: 15px;
}
.arrival svg {
    flex: none;
}
.payment .arrival {
    border: 1px solid #ddd;
    padding: 14px 18px;
    border-radius: 14px;
    margin-bottom: 16px;
}
</style>
