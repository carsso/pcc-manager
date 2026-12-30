<template>
    <data-card :title="title" :count="options && sortedOptions.length">
        <div class="relative overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">State</th>
                        <th scope="col">Name</th>
                    </tr>
                </thead>
                <tbody>
                    <table-message v-if="!sortedOptions.length" :items="options" :loading="loading" :colspan="2" empty="No option available"></table-message>
                    <tr v-for="option in sortedOptions" :key="option.name">
                        <td class="w-32">
                            <span v-if="option.state == 'disabled' && option.compatible === false" :title="`Incompatibility reason: ${option.reason?.message || 'unknown'}`">
                                <status-label>incompatible</status-label>
                            </span>
                            <status-label v-else :tone="optionTone(option.state)">{{ option.state }}</status-label>
                        </td>
                        <td>
                            {{ option.description }}
                            <span class="muted text-xs">{{ [option.name, option.version].filter(Boolean).join(" ") }}</span>
                            <tone-badge v-if="option.upgrades?.length" tone="warn" class="ml-1">Upgrade available: {{ option.upgrades.join(", ") }}</tone-badge>
                            <ul v-if="Object.keys(option.suboptions || {}).length" class="mt-1 space-y-1 text-xs">
                                <li v-for="suboption in sortBy(option.suboptions, 'state', 'id')" :key="suboption.id" :title="getSuboptionTitle(suboption)" class="flex flex-wrap gap-x-2">
                                    <status-label :tone="optionTone(suboption.state)">{{ suboption.state }}</status-label>
                                    <span class="muted">#{{ suboption.id }}</span>
                                    <span v-if="suboption.domainName">{{ suboption.domainName }}</span>
                                    <span :class="{ muted: suboption.domainName }">{{ getSuboptionAddress(suboption) }}</span>
                                </li>
                            </ul>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </data-card>
</template>

<script>
import { optionTone } from "../lib/states.js";
import { sortBy } from "../lib/utils.js";

const SUBOPTION_FIELDS = {
    description: "Description",
    domainName: "Domain name",
    domainAlias: "Domain alias",
    username: "Username",
    ip: "IP",
    kmsTcpPort: "KMS TCP port",
    ldapTcpPort: "LDAP TCP port",
    baseDnForUsers: "Base DN for users",
    baseDnForGroups: "Base DN for groups",
    sslThumbprint: "SSL thumbprint",
};

export default {
    name: "PccOptionsCard",

    props: {
        options: {
            type: Object,
            default: null,
        },
        loading: {
            type: Boolean,
            required: true,
        },
        title: {
            type: String,
            required: true,
        },
    },

    computed: {
        sortedOptions() {
            return sortBy(this.options, "-compatible", "-state", "name");
        },
    },

    methods: {
        optionTone,
        sortBy,

        getSuboptionAddress({ hostname, ip, port, noSsl }) {
            const address = (hostname || ip || "") + (port ? `:${port}` : "");
            return [address, hostname && ip ? `(${ip})` : "", noSsl ? "(no SSL/TLS)" : ""].filter(Boolean).join(" ");
        },

        getSuboptionTitle(suboption) {
            return Object.entries(SUBOPTION_FIELDS)
                .filter(([key]) => suboption[key])
                .map(([key, label]) => `${label}: ${suboption[key]}`)
                .join("\n");
        },
    },
};
</script>
