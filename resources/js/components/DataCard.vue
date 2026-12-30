<template>
    <section class="card overflow-hidden">
        <header class="flex flex-wrap items-center gap-x-2 gap-y-2 px-4 py-3">
            <h2 class="font-bold">{{ title }}</h2>
            <tone-badge v-if="count !== null">{{ count }}</tone-badge>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <slot name="actions"></slot>
            </div>
        </header>
        <slot></slot>
    </section>
</template>

<script>
export default {
    name: "DataCard",

    props: {
        title: {
            type: String,
            required: true,
        },
        count: {
            type: Number,
            default: null,
        },
    },
};
</script>
