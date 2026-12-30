<template>
    <template v-if="vrack">
        <template v-if="vrack.name">{{ vrack.name }}&nbsp;</template>
        <a class="link" :href="`${homeRoute}/vrack`">{{ vrack.serviceName }}</a>
    </template>
    <span v-else class="muted">{{ loading ? "Loading…" : "None" }}</span>
</template>

<script>
export default {
    name: "VrackLink",

    props: {
        vrack: {
            type: Object,
            default: null,
        },
        homeRoute: {
            type: String,
            required: true,
        },
        loading: {
            type: Boolean,
            required: true,
        },
    },
};
</script>
