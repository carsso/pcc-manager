<template>
    <tr>
        <td :colspan="colspan" class="muted">
            <div v-if="items || !loading" class="py-2">{{ items ? empty : "Could not be loaded from the OVHcloud API." }}</div>
            <div v-else class="space-y-3 py-1" role="status">
                <span class="sr-only">Loading from the OVHcloud API…</span>
                <div v-for="width in ['w-3/4', 'w-1/2', 'w-2/3']" :key="width" class="h-4 rounded bg-gray-200 motion-safe:animate-pulse dark:bg-gray-700" :class="width"></div>
            </div>
        </td>
    </tr>
</template>

<script>
/** Row displayed when a table has nothing to show: still loading, failed or empty */
export default {
    name: "TableMessage",

    props: {
        items: {
            type: Object,
            default: null,
        },
        loading: {
            type: Boolean,
            required: true,
        },
        colspan: {
            type: Number,
            required: true,
        },
        empty: {
            type: String,
            required: true,
        },
    },
};
</script>
