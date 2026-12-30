<template>
    <div class="vracks-page">
        <errors-zone :errors="errors" v-if="errors" />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-bold">vRacks</h1>
            <LoadingBtn v-if="vrackNames.length" @click="loadAll()" :loading="loading"></LoadingBtn>
        </div>
        <ul role="list" class="mt-4 grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <li v-for="vrack in sortedVracks" :key="vrack.serviceName" class="card">
                <div class="p-4">
                    <h2 class="text-lg font-bold break-words">{{ vrack.name || vrack.serviceName }}</h2>
                    <p v-if="vrack.name" class="muted text-sm">{{ vrack.serviceName }}</p>
                    <p v-if="vrack.description" class="muted text-sm">{{ vrack.description }}</p>
                </div>
                <p v-if="!vrack.services" class="muted border-t border-gray-100 p-4 text-sm dark:border-gray-700">
                    {{ loading ? "Loading from the OVHcloud API…" : "Could not be loaded from the OVHcloud API." }}
                </p>
                <p v-else-if="!vrack.services.length" class="muted border-t border-gray-100 p-4 text-sm dark:border-gray-700">This vRack is empty</p>
                <div v-else class="relative overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Connected to</th>
                                <th scope="col">Type</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="service in vrack.services" :key="service.type + service.name">
                                <td class="break-all">
                                    <a v-if="service.pccName" class="link" :href="`${pccRoute}/${service.pccName}`">{{ service.name }}</a>
                                    <template v-else>{{ service.name }}</template>
                                </td>
                                <td class="muted">{{ service.type }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </li>
        </ul>
    </div>
</template>

<script>
import { httpRequester } from "./compositions/axios/httpRequester.js";
import { sortBy } from "../lib/utils.js";

export default {
    name: "VracksPage",

    props: {
        vrackNames: {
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
            vracks: Object.fromEntries(this.vrackNames.map((serviceName) => [serviceName, { serviceName, services: null }])),
        };
    },

    computed: {
        sortedVracks() {
            return sortBy(this.vracks, (vrack) => -(vrack.services?.length || 0), "serviceName");
        },
    },

    mounted() {
        this.loadAll();
    },

    methods: {
        async loadAll() {
            const [schema, vracks] = await Promise.all([this.get(`${this.ovhapiRoute}/v1/vrack.json`), this.getList(`${this.ovhapiRoute}/v1/vrack`)]);
            for (const vrack of vracks || []) {
                this.vracks[vrack.serviceName] = { ...vrack, services: this.vracks[vrack.serviceName]?.services || null };
            }
            if (!schema) return;
            // Removing vrackServices from the list because API is not available yet
            const serviceTypes = schema.models["vrack.AllowedServiceEnum"].enum.filter((type) => type !== "vrackServices");
            for (const vrackName in this.vracks) {
                this.loadServices(vrackName, serviceTypes);
            }
        },

        async loadServices(vrackName, serviceTypes) {
            const base = `${this.ovhapiRoute}/v1/vrack/${vrackName}`;
            const services = await Promise.all(
                serviceTypes.map(async (type) => {
                    const names = (await this.get(`${base}/${type}`)) || [];
                    return Promise.all(names.map(async (name) => ({ type, name, pccName: await this.loadPccName(base, type, name) })));
                })
            );
            this.vracks[vrackName].services = sortBy(services.flat(), "name");
        },

        async loadPccName(base, type, name) {
            if (type !== "dedicatedCloud" && type !== "dedicatedCloudDatacenter") return null;
            // Need to double encode slashes because of laravel routing bug with %2F
            const connection = await this.get(`${base}/${type}/${encodeURIComponent(encodeURIComponent(name))}`);
            return connection?.dedicatedCloud || null;
        },
    },
};
</script>
