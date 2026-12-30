<template>
    <div class="pcc-page space-y-4 lg:space-y-6">
        <pcc-head :breadcrumb="breadcrumb" :pcc-name="pccName" :home-route="homeRoute" :pcc="pcc" :upgrades="upgrades" :vrack="vrack" :loading="loading" :errors="errors" :load-all="loadAll">
            <template v-if="pcc.version">
                <dt>Bandwidth</dt>
                <dd>{{ pcc.bandwidth }}</dd>
                <dt>Concurrent sessions</dt>
                <dd>{{ pcc.userLimitConcurrentSession }}</dd>
                <dt>Session timeout</dt>
                <dd>{{ pcc.userSessionTimeout || "never" }}</dd>
            </template>
        </pcc-head>

        <data-card title="Datacenters" :count="datacenters && sortedDatacenters.length">
            <p v-if="!datacenters" class="muted px-4 pb-4 text-sm">{{ loading ? "Loading from the OVHcloud API…" : "Could not be loaded from the OVHcloud API." }}</p>
            <div v-for="datacenter in sortedDatacenters" :key="datacenter.datacenterId" class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 p-4 dark:border-gray-700">
                <datacenter-name :datacenter="datacenter"></datacenter-name>
                <div class="text-sm">
                    <span class="muted">vRack</span>
                    {{ " " }}
                    <vrack-link :vrack="vrack.datacenters[datacenter.name]" :home-route="homeRoute" :loading="loading"></vrack-link>
                </div>
                <a class="btn btn-primary" :href="`${pccRoute}/${pccName}/datacenter/${datacenter.datacenterId}`">
                    <i class="fas fa-building" aria-hidden="true"></i>
                    Datacenter
                </a>
            </div>
        </data-card>

        <data-card :title="recentTasks ? 'Active and recent tasks' : 'Active tasks'" :count="tasks && tasks.length">
            <template v-slot:actions>
                <button type="button" class="btn btn-soft" :aria-pressed="recentTasks" @click="toggleRecentTasks">
                    <i class="fas" :class="recentTasks ? 'fa-eye-slash' : 'fa-eye'" aria-hidden="true"></i>
                    {{ recentTasks ? "Hide" : "Display" }} recent
                </button>
                <button type="button" class="btn btn-soft" :aria-pressed="autoRefreshTasks" @click="toggleAutoRefreshTasks">
                    <i class="fas" :class="autoRefreshTasks ? 'fa-pause' : 'fa-play'" aria-hidden="true"></i>
                    {{ autoRefreshTasks ? "Stop" : "Start" }} auto refresh (30s)
                </button>
            </template>
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">State</th>
                            <th scope="col">Task</th>
                            <th scope="col">Created by</th>
                            <th scope="col">Date</th>
                            <th scope="col">Related to</th>
                        </tr>
                    </thead>
                    <tbody>
                        <table-message v-if="!tasks || !tasks.length" :items="tasks" :loading="loading" :colspan="5" empty="No active task"></table-message>
                        <tr v-for="task in sortBy(tasks, '-lastModificationDate')" :key="task.taskId">
                            <td class="whitespace-nowrap">
                                <status-label :tone="taskTone(task.state)">{{ task.state }}</status-label>
                                <div class="muted text-xs">#{{ task.taskId }}</div>
                            </td>
                            <td class="min-w-64">
                                {{ task.name }}
                                <div class="muted text-xs">{{ task.description || robots[task.name] || "No description" }}</div>
                                <usage-bar v-if="task.progress > 0 && task.state != 'done'" class="mt-1 max-w-48" :value="task.progress" :max="100" name="Progress" neutral>{{ round(task.progress) }}%</usage-bar>
                            </td>
                            <td>
                                {{ task.createdBy }}
                                <div v-if="task.createdFrom" class="muted text-xs">{{ task.createdFrom }}</div>
                            </td>
                            <td class="whitespace-nowrap">
                                <template v-if="task.endDate && task.state == 'done'">Finished {{ formatDate(task.endDate) }}</template>
                                <template v-else>
                                    <div v-if="task.state == 'todo'">Planned {{ formatDate(task.executionDate) }}</div>
                                    <div class="muted text-xs">Last change {{ formatDate(task.lastModificationDate) }}</div>
                                </template>
                            </td>
                            <td class="muted text-xs whitespace-nowrap">
                                <div v-for="[label, id] in getTaskRelations(task)" :key="label">{{ label }} #{{ id }}</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </data-card>

        <data-card title="Users" :count="users && Object.keys(users).length">
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">State</th>
                            <th scope="col">Name</th>
                            <th scope="col">Contact</th>
                            <th scope="col">Global accesses</th>
                            <th scope="col" v-for="datacenter in sortedDatacenters" :key="datacenter.datacenterId">{{ datacenter.description || datacenter.name }} accesses</th>
                        </tr>
                    </thead>
                    <tbody>
                        <table-message v-if="!users || !Object.keys(users).length" :items="users" :loading="loading" :colspan="4 + sortedDatacenters.length" empty="No user found"></table-message>
                        <tr v-for="user in sortBy(users, 'name')" :key="user.userId">
                            <td class="whitespace-nowrap">
                                <status-label :tone="userTone(user.state)">{{ user.state }}</status-label>
                                <div class="muted text-xs">#{{ user.userId }}</div>
                            </td>
                            <td>
                                <template v-if="user.identityProviderType == 'federation'">
                                    {{ user.name }}<span class="muted">@{{ user.login.split("@")[1] }}</span>
                                    <div class="muted text-xs">Active Directory #{{ user.identityProviderId }} {{ user.type == "group" ? "group" : "user" }}</div>
                                </template>
                                <template v-else-if="user.identityProviderType == 'iam'">
                                    {{ user.name }}
                                    <div class="muted text-xs">OVHcloud IAM {{ user.type == "group" ? "role" : "user" }}</div>
                                </template>
                                <template v-else>{{ user.login }}</template>
                                <div class="muted text-xs">{{ user.firstName }} {{ user.lastName }}</div>
                            </td>
                            <td class="text-xs">
                                <div v-if="user.email">
                                    {{ user.email }}
                                    <span class="muted whitespace-nowrap" title="Technical email alerts">Alerts <yes-no :value="user.receiveAlerts"></yes-no></span>
                                </div>
                                <div v-if="user.phoneNumber">
                                    {{ user.phoneNumber }}
                                    <span class="muted whitespace-nowrap" title="Security token validation">Token <yes-no :value="user.isTokenValidator"></yes-no></span>
                                </div>
                            </td>
                            <td class="text-xs">
                                <div class="flex max-w-56 flex-wrap gap-x-3 gap-y-1">
                                    <span title="NSX access">NSX <yes-no :value="user.nsxRight"></yes-no></span>
                                    <span title="Manage encryption">Encryption <yes-no :value="user.encryptionRight"></yes-no></span>
                                    <span title="Manage IPs (OVHcloud plugin)">IPs <yes-no :value="user.canManageNetwork"></yes-no></span>
                                    <span title="Manage IP failovers (OVHcloud plugin)">IP failovers <yes-no :value="user.canManageIpFailOvers"></yes-no></span>
                                    <span>Object rights {{ user.objectRights ? user.objectRights.length : "…" }}</span>
                                </div>
                            </td>
                            <td v-for="datacenter in sortedDatacenters" :key="datacenter.datacenterId" class="text-xs">
                                <dl v-if="user.rights && user.rights[datacenter.datacenterId]" class="grid grid-cols-[auto_1fr] gap-x-3">
                                    <template v-for="[label, access] in getUserAccesses(user.rights[datacenter.datacenterId])" :key="label">
                                        <dt class="muted">{{ label }}</dt>
                                        <dd><status-label :tone="accessTone(access)">{{ access }}</status-label></dd>
                                    </template>
                                    <dt class="muted" title="Add resources (OVHcloud plugin)">Add resources</dt>
                                    <dd><yes-no :value="user.rights[datacenter.datacenterId].canAddRessource"></yes-no></dd>
                                </dl>
                                <span v-else class="muted">{{ loading ? "Loading…" : "None" }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </data-card>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <div class="space-y-4 lg:space-y-6">
                <pcc-options-card title="Product options" :loading="loading" :options="options.option"></pcc-options-card>
                <pcc-options-card title="Sector-specific compliance options" :loading="loading" :options="options.compliance"></pcc-options-card>
                <data-card title="IP blocks" :count="ips && ips.length">
                    <div class="relative overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">IP block</th>
                                    <th scope="col">Netmask</th>
                                    <th scope="col">Gateway</th>
                                </tr>
                            </thead>
                            <tbody>
                                <table-message v-if="!ips || !ips.length" :items="ips" :loading="loading" :colspan="3" empty="No IP block found"></table-message>
                                <tr v-for="ip in sortBy(ips, 'network')" :key="ip.network">
                                    <td><span class="fi mr-1" :class="`fi-${getFlag(ip.country)}`" :title="ip.country"></span> {{ ip.network }}</td>
                                    <td class="muted">{{ ip.netmask }}</td>
                                    <td class="muted">{{ ip.gateway }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </data-card>
                <data-card v-for="list in networkLists" :key="list.title" :title="list.title" :count="list.items && list.items.length">
                    <div class="relative overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th scope="col">IP block</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">State</th>
                                </tr>
                            </thead>
                            <tbody>
                                <table-message v-if="!list.items || !list.items.length" :items="list.items" :loading="loading" :colspan="3" :empty="list.empty"></table-message>
                                <tr v-for="item in sortBy(list.items, list.network)" :key="item[list.id]" :title="`#${item[list.id]}`">
                                    <td>{{ item[list.network] }}</td>
                                    <td class="muted">{{ item.description }}</td>
                                    <td><status-label :tone="item.state == list.okState ? 'ok' : 'warn'">{{ item.state }}</status-label></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </data-card>
            </div>
            <pcc-options-card title="Security options" :loading="loading" :options="options.security"></pcc-options-card>
        </div>
    </div>
</template>

<script>
import { httpRequester } from "./compositions/axios/httpRequester.js";
import { loadPccUpgrades, loadPccVracks } from "./compositions/pcc.js";
import { accessTone, taskTone, userTone } from "../lib/states.js";
import { formatDate, keyBy, round, sortBy } from "../lib/utils.js";

const ACTIVE_TASK_STATES = ["doing", "error", "fixing", "toCancel", "toCreate", "todo", "unknown", "waitingForChilds", "waitingTodo"];
const RECENT_TASKS_COUNT = 10;

const TASK_RELATIONS = {
    parentTaskId: "Parent",
    datacenterId: "Datacenter",
    hostId: "Host",
    userId: "User",
    orderId: "Order",
    vlanId: "vLan",
    filerId: "Datastore",
    networkAccessId: "Allowed network",
};

// Options not listed here are security options, displayed as described by the API
const OPTIONS = {
    federation: { type: "option", name: "Federation", description: "Active Directory user federation" },
    iam: { type: "option", name: "IAM", description: "OVHcloud Identity and Access Management" },
    hcx: { type: "option", name: "HCX", description: "VMware Hybrid Cloud Extension" },
    nsx: { type: "option", name: "NSX-V", description: "NSX-V VMware Network Virtualization" },
    nsxt: { type: "option", name: "NSX-T", description: "NSX-T Data Center for vSphere" },
    spla: { type: "option", name: "SPLA", description: "Windows licensing management" },
    vmEncryption: { type: "option", name: "VM encryption", description: "Virtual machine encryption" },
    vrops: { type: "option", name: "vROps", description: "VMware vRealize Operations" },
    hds: { type: "compliance", name: "HDS", description: "French Healthcare Data Hosting" },
    hipaa: { type: "compliance", name: "HIPAA", description: "American Health Insurance Portability and Accountability Act" },
    pcidss: { type: "compliance", name: "PCI DSS", description: "Payment Card Industry Data Security Standard" },
    snc: { type: "compliance", name: "SecNumCloud", description: "French SecNumCloud ANSSI Security Visa" },
};

export default {
    name: "PccPage",

    props: {
        pccName: {
            type: String,
            required: true,
        },
        homeRoute: {
            type: String,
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
            pcc: {},
            upgrades: [],
            vrack: { pcc: null, datacenters: {} },
            options: { option: null, compliance: null, security: null },
            datacenters: null,
            users: null,
            ips: null,
            allowedNetworks: null,
            twoFAWhitelists: null,
            tasks: null,
            robots: {},
            autoRefreshTasks: false,
            recentTasks: false,
            breadcrumb: [
                { name: "PCCs", href: this.pccRoute },
                { name: this.pccName, href: `${this.pccRoute}/${this.pccName}`, current: true },
            ],
        };
    },

    computed: {
        apiRoute() {
            return `${this.ovhapiRoute}/v1/dedicatedCloud/${this.pccName}`;
        },

        sortedDatacenters() {
            return sortBy(this.datacenters, "datacenterId");
        },

        networkLists() {
            return [
                { title: "Allowed networks", items: this.allowedNetworks, id: "networkAccessId", network: "network", okState: "allowed", empty: "No allowed network found" },
                { title: "Two factor authentication trusted IPs", items: this.twoFAWhitelists, id: "id", network: "cidrNetmask", okState: "enabled", empty: "No two factor authentication trusted IP found" },
            ];
        },
    },

    mounted() {
        this.loadAll();
        this.timer = setInterval(() => this.autoRefreshTasks && !document.hidden && this.loadTasks(), 30 * 1000);
    },

    beforeUnmount() {
        clearInterval(this.timer);
    },

    methods: {
        accessTone,
        formatDate,
        round,
        sortBy,
        taskTone,
        userTone,

        getFlag(country) {
            return country == "UK" ? "gb" : country.toLowerCase();
        },

        getTaskRelations(task) {
            return Object.entries(TASK_RELATIONS)
                .filter(([key]) => task[key])
                .map(([key, label]) => [label, task[key]]);
        },

        getUserAccesses(right) {
            return [
                ["Datacenter", right.right],
                ["VM Network", right.vmNetworkRole],
                ["v(x)Lans", right.networkRole],
            ];
        },

        toggleAutoRefreshTasks() {
            this.autoRefreshTasks = !this.autoRefreshTasks;
            this.loadTasks();
        },

        toggleRecentTasks() {
            this.recentTasks = !this.recentTasks;
            this.loadTasks();
        },

        async loadAll() {
            this.loadInto("pcc", this.get(this.apiRoute));
            this.loadInto("datacenters", this.getList(`${this.apiRoute}/datacenter`));
            this.loadInto("upgrades", loadPccUpgrades(this.pccName, this.ovhapiRoute, this));
            this.loadInto("vrack", loadPccVracks(this.pccName, this.ovhapiRoute, this));
            this.loadTasks();
            this.loadUsers();
            this.loadInto("ips", this.getList(`${this.apiRoute}/ip`));
            this.loadInto("allowedNetworks", this.getList(`${this.apiRoute}/allowedNetwork`));
            this.loadInto("twoFAWhitelists", this.getList(`${this.apiRoute}/twoFAWhitelist`));
            this.loadSecurityOptions();
            this.loadOption("federation", "activeDirectory");
            this.loadOption("vmEncryption", "kms");
            ["iam", "nsx", "nsxt", "vrops", "hcx", "pcidss", "hds", "hipaa"].forEach((name) => this.loadOption(name));
        },

        /** Keeps the previous value when the request fails */
        async loadInto(property, request) {
            this[property] = (await request) || this[property];
        },

        async loadSecurityOptions() {
            const matrix = await this.get(`${this.apiRoute}/securityOptions/compatibilityMatrix`);
            for (const option of matrix || []) {
                this.fillOption(option.name, option);
            }
        },

        async loadOption(optionName, suboptionName) {
            const [option, suboptions] = await Promise.all([
                this.get(`${this.apiRoute}/${optionName}`),
                suboptionName ? this.getList(`${this.apiRoute}/${optionName}/${suboptionName}`) : null,
            ]);
            if (!option) return;
            if (suboptionName) {
                option.suboptions = (suboptions || []).map((suboption) => {
                    const valueOf = (part) => suboption[Object.keys(suboption).findLast((key) => key.includes(part))];
                    return { ...suboption, id: suboption[`${suboptionName}Id`], port: valueOf("Port"), hostname: valueOf("Hostname") ?? suboption.hostname };
                });
            }
            this.fillOption(optionName, option);
        },

        /** An option can come from both its own route and the security options one, in any order */
        fillOption(optionName, optionFromApi) {
            const { type = "security", ...info } = OPTIONS[optionName] || {};
            const option = { compatible: true, ...this.options[type]?.[optionName], ...optionFromApi, name: optionName, ...info };
            option.description ||= optionName;
            if (option.state === "delivered") {
                option.state = "enabled";
            }
            if (optionName === "nsxt") {
                option.version = option.version?.split("-")[0];
            }
            this.options[type] = { ...this.options[type], [optionName]: option };
        },

        async loadUsers() {
            const users = await this.getList(`${this.apiRoute}/user`);
            if (!users) return;
            // Rights are loaded separately, keep the ones we already have while they refresh
            this.users = keyBy(
                users.map((user) => ({ ...user, rights: this.users?.[user.userId]?.rights, objectRights: this.users?.[user.userId]?.objectRights })),
                "userId"
            );
            Object.keys(this.users).forEach(this.loadUserRights);
        },

        async loadUserRights(userId) {
            const [rights, objectRights] = await Promise.all([this.getList(`${this.apiRoute}/user/${userId}/right`), this.getList(`${this.apiRoute}/user/${userId}/objectRight`)]);
            const user = this.users[userId];
            if (!user) return;
            user.rights = rights ? keyBy(rights, "datacenterId") : user.rights;
            user.objectRights = objectRights || user.objectRights;
        },

        async loadTasks() {
            const base = `${this.apiRoute}/task`;
            const withRecent = this.recentTasks;
            // The whole tasks history weighs several MB, only ask for what is displayed
            const [taskIds, ...activeTasks] = await Promise.all([withRecent ? this.get(base) : null, ...ACTIVE_TASK_STATES.map((state) => this.getList(`${base}?state=${state}`))]);
            if (withRecent != this.recentTasks || activeTasks.every((tasks) => !tasks)) return;

            const tasks = keyBy(activeTasks.flatMap((tasks) => tasks || []), "taskId");
            const recentTaskIds = (taskIds || []).sort((a, b) => b - a).slice(0, RECENT_TASKS_COUNT);
            const recentTasks = await Promise.all(recentTaskIds.filter((taskId) => !tasks[taskId]).map((taskId) => this.get(`${base}/${taskId}`)));
            if (withRecent != this.recentTasks) return;

            this.tasks = [...Object.values(tasks), ...recentTasks.filter(Boolean)];
            this.loadRobots();
        },

        /** Robots describe what the tasks are doing */
        loadRobots() {
            const names = new Set(this.tasks.filter((task) => !task.description).map((task) => task.name));
            names.forEach(async (name) => {
                if (name in this.robots) return;
                this.robots[name] = null;
                const robot = await this.get(`${this.apiRoute}/robot/${name}`, { silent: true });
                this.robots[name] = robot?.description || null;
            });
        },
    },
};
</script>
