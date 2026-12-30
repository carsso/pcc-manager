<template>
    <div class="min-w-24">
        <div class="flex items-baseline justify-between gap-2 text-xs whitespace-nowrap">
            <span v-if="label" class="muted">{{ label }}</span>
            <span><slot></slot></span>
        </div>
        <div class="mt-0.5 h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-600" role="meter" :aria-label="name || label" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
            <div class="h-full rounded-full" :class="barClass" :style="{ width: `${percent}%` }"></div>
        </div>
    </div>
</template>

<script>
import { round } from "../lib/utils.js";

export default {
    name: "UsageBar",

    props: {
        value: {
            type: Number,
            default: 0,
        },
        max: {
            type: Number,
            default: 0,
        },
        label: {
            type: String,
            default: null,
        },
        name: {
            type: String,
            default: null,
        },
        neutral: {
            type: Boolean,
            default: false,
        },
    },

    computed: {
        percent() {
            return this.max ? Math.min(100, round((this.value * 100) / this.max)) : 0;
        },

        barClass() {
            if (this.neutral) return "bg-indigo-500";
            if (this.percent >= 90) return "bg-red-600 dark:bg-red-500";
            if (this.percent >= 70) return "bg-yellow-500";
            return "bg-green-600 dark:bg-green-500";
        },
    },
};
</script>
