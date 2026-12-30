<template>
    <div class="pcc-head">
        <errors-zone :errors="errors" v-if="errors" />
        <Breadcrumb :pages="breadcrumb" :home-route="homeRoute"></Breadcrumb>
        <section class="card mt-4">
            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-3 p-4">
                <div class="min-w-0">
                    <h1 class="text-2xl font-bold break-words">{{ pccName }}</h1>
                    <p>{{ pcc.description }}</p>
                    <a v-if="pcc.webInterfaceUrl" target="_blank" rel="noopener" :href="pcc.webInterfaceUrl" class="link text-sm break-all">{{ pcc.webInterfaceUrl }}</a>
                </div>
                <LoadingBtn @click="loadAll()" :loading="loading"></LoadingBtn>
            </div>
            <div class="grid gap-x-8 gap-y-1 border-t border-gray-100 p-4 md:grid-cols-2 dark:border-gray-700">
                <dl class="facts content-start">
                    <template v-if="pcc.version">
                        <dt>Location</dt>
                        <dd>{{ pcc.location }}</dd>
                        <dt>Commercial range</dt>
                        <dd>{{ pcc.commercialRange }}</dd>
                        <dt>{{ pcc.managementInterface.toUpperCase() }}</dt>
                        <dd>
                            {{ pcc.version.major + pcc.version.minor }}
                            <tone-badge v-if="upgrades.length" tone="warn" class="ml-1">Upgrade available: {{ upgrades.join(", ") }}</tone-badge>
                        </dd>
                        <dt>VMNetwork vRack</dt>
                        <dd><vrack-link :vrack="vrack.pcc" :home-route="homeRoute" :loading="loading"></vrack-link></dd>
                    </template>
                    <dd v-else class="muted col-span-2">{{ loading ? "Loading from the OVHcloud API…" : "Could not be loaded from the OVHcloud API." }}</dd>
                </dl>
                <dl class="facts content-start">
                    <slot></slot>
                </dl>
            </div>
        </section>
    </div>
</template>

<script>
export default {
    name: "PccHead",

    props: {
        loading: {
            type: Boolean,
            required: true,
        },
        loadAll: {
            type: Function,
            required: true,
        },
        errors: {
            type: Object,
            default: null,
        },
        breadcrumb: {
            type: Array,
            required: true,
        },
        pccName: {
            type: String,
            required: true,
        },
        homeRoute: {
            type: String,
            required: true,
        },
        pcc: {
            type: Object,
            required: true,
        },
        upgrades: {
            type: Array,
            required: true,
        },
        vrack: {
            type: Object,
            required: true,
        },
    },
};
</script>
