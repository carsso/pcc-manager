<template>
    <figure class="relative mx-auto w-full max-w-44 text-center">
        <svg viewBox="0 0 200 142" role="meter" :aria-label="label" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="percent">
            <defs>
                <linearGradient :id="gradientId">
                    <stop offset="0" stop-color="#0b8c5a" />
                    <stop offset="0.5" stop-color="#f4c009" />
                    <stop offset="1" stop-color="#de3a21" />
                </linearGradient>
            </defs>
            <path :d="arc" pathLength="100" fill="none" stroke-width="28" class="stroke-gray-200 dark:stroke-gray-700" />
            <path v-if="percent" :d="arc" pathLength="100" fill="none" stroke-width="28" :stroke="`url(#${gradientId})`" class="gauge-value" :stroke-dasharray="`${percent} 200`" />
        </svg>
        <figcaption class="absolute inset-x-0 bottom-1">
            <span class="block text-2xl font-bold tabular-nums">{{ round(value) }}%</span>
            <span class="muted block text-xs">{{ label }}</span>
        </figcaption>
    </figure>
</template>

<script>
import { useId } from "vue";
import { round } from "../lib/utils.js";

export default {
    name: "ArcGauge",

    props: {
        value: {
            type: Number,
            default: 0,
        },
        label: {
            type: String,
            required: true,
        },
    },

    setup() {
        // 220 degrees arc, centered on 100,100 with a radius of 84
        return { gradientId: `gauge-${useId()}`, arc: "M21.1 128.7 A84 84 0 1 1 178.9 128.7", round };
    },

    computed: {
        percent() {
            return Math.min(100, Math.max(0, round(this.value)));
        },
    },
};
</script>

<style scoped>
.gauge-value {
    transition: stroke-dasharray 250ms ease-out;
}

@media (prefers-reduced-motion: reduce) {
    .gauge-value {
        transition: none;
    }
}
</style>
