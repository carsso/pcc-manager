<template>
    <div class="pccs-page">
        <errors-zone :errors="errors" v-if="errors" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">PCCs</h1>
            <LoadingBtn v-if="pccNames.length" @click="loadAll()" :loading="loading"></LoadingBtn>
        </div>
        <ul role="list" class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <li v-for="{ name, pcc, expired, datacenters } in sortedPccs" :key="name" class="card">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3 p-4">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold break-words"><a :href="`${pccRoute}/${name}`" class="hover:underline">{{ name }}</a></h2>
                        <p v-if="pcc">{{ pcc.description }}</p>
                        <a v-if="pcc" target="_blank" rel="noopener" :href="pcc.webInterfaceUrl" class="link text-sm break-all">{{ pcc.webInterfaceUrl }}</a>
                    </div>
                    <a class="btn btn-soft" :href="`${pccRoute}/${name}`">
                        <i class="fas fa-tasks" aria-hidden="true"></i>
                        PCC / Tasks
                    </a>
                </div>
                <dl v-if="pcc" class="facts px-4 pb-4">
                    <dt>Location</dt>
                    <dd>{{ pcc.location }}</dd>
                    <dt>Commercial range</dt>
                    <dd>{{ pcc.commercialRange }}</dd>
                    <dt>{{ pcc.managementInterface.toUpperCase() }}</dt>
                    <dd>{{ pcc.version.major + pcc.version.minor }}</dd>
                </dl>
                <p v-if="expired" class="px-4 pb-4 text-sm"><status-label tone="error">This service is expired</status-label></p>
                <div v-if="!datacenters" class="muted border-t border-gray-100 p-4 text-sm dark:border-gray-700">
                    {{ loading ? "Loading from the OVHcloud API…" : "Could not be loaded from the OVHcloud API." }}
                </div>
                <div v-else v-for="datacenter in sortBy(datacenters, 'datacenterId')" :key="datacenter.datacenterId" class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 p-4 dark:border-gray-700">
                    <datacenter-name :datacenter="datacenter"></datacenter-name>
                    <a class="btn btn-primary" :href="`${pccRoute}/${name}/datacenter/${datacenter.datacenterId}`">
                        <i class="fas fa-building" aria-hidden="true"></i>
                        Datacenter
                    </a>
                </div>
            </li>
        </ul>
    </div>
</template>

<script>
import { httpRequester } from "./compositions/axios/httpRequester.js";
import { sortBy } from "../lib/utils.js";

export default {
    name: "PccsPage",

    props: {
        pccNames: {
            type: Array,
            required: true,
        },
        pccRoute: {
            type: String,
            required: true,
        },
        ovhapiRoute: {
            type: String,
            required: true,
        },
    },

    setup() {
        const { loading, errors, get, getList } = httpRequester();
        return { loading, errors, get, getList };
    },

    data() {
        return {
            pccs: Object.fromEntries(this.pccNames.map((name) => [name, { name, pcc: null, expired: false, datacenters: null }])),
        };
    },

    computed: {
        sortedPccs() {
            return sortBy(this.pccs, "name");
        },
    },

    mounted() {
        this.loadAll();
    },

    methods: {
        sortBy,

        loadAll() {
            this.pccNames.forEach(this.loadPcc);
        },

        async loadPcc(pccName) {
            const entry = this.pccs[pccName];
            const base = `${this.ovhapiRoute}/v1/dedicatedCloud/${pccName}`;
            await Promise.all([
                this.get(base).then((pcc) => (entry.pcc = pcc || entry.pcc)),
                this.get(`${base}/serviceInfos`).then((service) => (entry.expired = service?.status == "expired")),
                this.getList(`${base}/datacenter`).then((datacenters) => (entry.datacenters = datacenters || entry.datacenters)),
            ]);
            if (entry.expired && !entry.datacenters) {
                entry.datacenters = [];
            }
        },
    },
};
</script>
