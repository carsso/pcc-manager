<template>
    <span class="flex items-baseline gap-1.5">
        <span class="size-2 shrink-0 rounded-full bg-current" :class="dotClass" aria-hidden="true"></span>
        <span class="font-semibold"><slot></slot></span>
        <span class="sr-only">{{ state }}</span>
        <status-label v-if="tone == 'error'" tone="error" class="text-xs" aria-hidden="true">{{ state }}</status-label>
    </span>
</template>

<script>
import { TEXT_CLASSES } from "./StatusLabel.vue";

/** Name of a machine preceded by a dot giving its state, spelled out when something is wrong */
export default {
    name: "StateName",

    props: {
        tone: {
            type: String,
            required: true,
        },
        state: {
            type: String,
            default: null,
        },
    },

    computed: {
        dotClass() {
            return TEXT_CLASSES[this.tone];
        },
    },
};
</script>
