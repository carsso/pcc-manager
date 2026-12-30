<template>
    <span class="inline-flex min-w-8 items-center justify-center gap-1 rounded-full px-2 py-0.5 text-xs font-semibold" :class="badgeClass">
        <i v-if="icon" class="fas" :class="icon" aria-hidden="true"></i>
        <slot></slot>
    </span>
</template>

<script>
const BADGE_CLASSES = {
    ok: "bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200",
    warn: "bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200",
    error: "bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200",
    info: "bg-cyan-100 text-cyan-800 dark:bg-cyan-900 dark:text-cyan-200",
    muted: "bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300",
};

export default {
    name: "ToneBadge",

    props: {
        tone: {
            type: String,
            default: "muted",
        },
        icon: {
            type: String,
            default: null,
        },
    },

    computed: {
        badgeClass() {
            return BADGE_CLASSES[this.tone];
        },
    },
};
</script>
