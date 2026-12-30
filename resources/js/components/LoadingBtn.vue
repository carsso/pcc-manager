<template>
    <button type="button" class="btn btn-soft" :disabled="loading">
        <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }" aria-hidden="true"></i>
        {{ loading ? "Loading…" : "Refresh" }}
    </button>
</template>

<script>
export default {
    name: "LoadingBtn",

    props: {
        loading: {
            type: Boolean,
            required: true,
        },
    },
};
</script>
