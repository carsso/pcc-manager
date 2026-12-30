<template>
    <span class="inline-flex items-center gap-1.5 whitespace-nowrap" :class="textClass">
        <span class="size-2 shrink-0 rounded-full bg-current" aria-hidden="true"></span>
        <slot></slot>
    </span>
</template>

<script>
export const TEXT_CLASSES = {
    ok: "text-green-700 dark:text-green-400",
    warn: "text-yellow-700 dark:text-yellow-400",
    error: "text-red-700 dark:text-red-400",
    info: "text-cyan-700 dark:text-cyan-400",
    muted: "text-gray-500 dark:text-gray-400",
};

export default {
    name: "StatusLabel",

    props: {
        tone: {
            type: String,
            default: "muted",
        },
    },

    computed: {
        textClass() {
            return TEXT_CLASSES[this.tone];
        },
    },
};
</script>
