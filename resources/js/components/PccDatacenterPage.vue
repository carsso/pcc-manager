<template>
    <div class="pcc-datacenter-page space-y-4 lg:space-y-6">
        <pcc-head :breadcrumb="breadcrumb" :pcc-name="pccName" :home-route="homeRoute" :pcc="pcc" :upgrades="upgrades" :vrack="vrack" :loading="loading" :errors="errors" :load-all="loadAll">
            <dt>Datacenter</dt>
            <dd v-if="datacenter"><datacenter-name :datacenter="datacenter"></datacenter-name></dd>
            <dd v-else>#{{ datacenterId }}</dd>
            <dt>Datacenter vRack</dt>
            <dd><vrack-link :vrack="datacenter && vrack.datacenters[datacenter.name]" :home-route="homeRoute" :loading="loading"></vrack-link></dd>
        </pcc-head>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-6">
            <data-card title="Veeam Backup Managed">
                <template v-slot:actions><status-label v-if="backup" :tone="optionTone(backup.state)">{{ backup.state }}</status-label></template>
                <p v-if="!backup" class="muted px-4 pb-4 text-sm">{{ loadingText }}</p>
                <dl v-else-if="backup.backupOffer" class="facts px-4 pb-4">
                    <dt>Offer</dt>
                    <dd>{{ backup.backupOffer }}</dd>
                    <dt>Backup hour</dt>
                    <dd>{{ backup.scheduleHour }}</dd>
                    <dt>Encryption</dt>
                    <dd><yes-no :value="backup.encryption"></yes-no></dd>
                    <dt>Replication</dt>
                    <dd v-if="!backupRepositories" class="muted">{{ loadingText }}</dd>
                    <dd v-else-if="!backupRepositories.length" class="muted">None</dd>
                    <dd v-else>
                        <div v-for="repository in backupRepositories" :key="repository.repositoryId" class="flex flex-wrap gap-x-2" :title="`Replication state: ${repository.replication} - Last successful replication: ${formatDate(repository.lastSuccessfulReplicationDate) || 'never'}`">
                            {{ repository.replicationZone }}
                            <span class="muted">{{ repository.repositoryName }}</span>
                            <status-label :tone="repository.syncStatus == 'ok' ? 'ok' : 'error'">{{ repository.syncStatus }}</status-label>
                        </div>
                    </dd>
                </dl>
            </data-card>

            <data-card title="Zerto Disaster Recovery Plan">
                <template v-slot:actions><status-label v-if="disasterRecovery" :tone="optionTone(disasterRecovery.state)">{{ disasterRecovery.state }}</status-label></template>
                <p v-if="!disasterRecovery" class="muted px-4 pb-4 text-sm">{{ loadingText }}</p>
                <dl v-else-if="disasterRecovery.drpType" class="facts px-4 pb-4">
                    <dt>Version</dt>
                    <dd>{{ disasterRecovery.systemVersion }} {{ disasterRecovery.localSiteInformation?.zertoVersion }}</dd>
                    <dt>Type</dt>
                    <dd>{{ disasterRecovery.drpType }}</dd>
                    <dt>Role</dt>
                    <dd>{{ disasterRecovery.localSiteInformation?.role || "unknown" }}</dd>
                    <template v-if="disasterRecovery.remoteSiteInformation">
                        <dt>Remote</dt>
                        <dd v-if="disasterRecovery.drpType == 'ovh'">
                            <a class="link" :href="`${pccRoute}/${disasterRecovery.remoteSiteInformation.serviceName}/datacenter/${disasterRecovery.remoteSiteInformation.datacenterId}`">{{ disasterRecovery.remoteSiteInformation.serviceName }} - {{ disasterRecovery.remoteSiteInformation.datacenterName }}</a>
                        </dd>
                        <dd v-else>{{ disasterRecovery.remoteSiteInformation.remoteEndpointPublicIp }}</dd>
                    </template>
                </dl>
            </data-card>
        </div>

        <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-2 xl:gap-6">
            <data-card title="Datastores" :count="filers && filers.length">
                <div v-if="filers && filers.length" class="grid grid-cols-2 gap-4 px-4 pb-4">
                    <arc-gauge label="Space usage" :value="usage.space"></arc-gauge>
                    <arc-gauge label="Space provisioned" :value="usage.provisioned"></arc-gauge>
                </div>
                <div class="relative overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Profile</th>
                                <th scope="col" class="num">VM</th>
                                <th scope="col">Space</th>
                            </tr>
                        </thead>
                        <tbody>
                            <table-message v-if="!filers || !filers.length" :items="filers" :loading="loading" :colspan="4" empty="No datastore found"></table-message>
                            <tr v-for="filer in filers" :key="filer.filerId">
                                <td class="whitespace-nowrap">
                                    <state-name :tone="deliveryTone(filer.state)" :state="filer.state">{{ filer.name || `pcc-00${filer.filerId}` }}</state-name>
                                    <div class="muted pl-3.5 text-xs">
                                        #{{ filer.filerId }} {{ getNodeName(filer) }}
                                        <status-label v-if="filer.activeNode != 'master'" tone="warn">{{ filer.activeNode }}</status-label>
                                    </div>
                                    <div v-if="filer.global" class="muted pl-3.5 text-xs" title="This datastore is available on all datacenters">Global</div>
                                </td>
                                <td>
                                    {{ filer.profile.replace("pcc-datastore-", "") }}
                                    <div class="muted text-xs">{{ filer.isManagedByOvh && filer.billingType == "freeSpare" ? "OVHcloud managed" : filer.billingType }}</div>
                                </td>
                                <td class="num">{{ filer.vmTotal }}</td>
                                <td class="min-w-48">
                                    <div v-if="filer.size.unit" class="space-y-1.5">
                                        <usage-bar label="Used" :name="`Space used on ${filer.name}`" :value="filer.spaceUsed" :max="filer.spaceUsed + filer.spaceFree">{{ round(filer.spaceUsed) }} of {{ round(filer.spaceUsed + filer.spaceFree) }} {{ filer.size.unit }}</usage-bar>
                                        <usage-bar label="Provisioned" :name="`Space provisioned on ${filer.name}`" :value="filer.spaceProvisionned" :max="filer.spaceUsed + filer.spaceFree">{{ round(filer.spaceProvisionned) }} {{ filer.size.unit }}</usage-bar>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </data-card>

            <data-card title="Hosts" :count="hosts && hosts.length">
                <div v-if="hosts && hosts.length" class="grid grid-cols-2 gap-4 px-4 pb-4">
                    <arc-gauge label="CPU usage" :value="usage.cpu"></arc-gauge>
                    <arc-gauge label="RAM usage" :value="usage.ram"></arc-gauge>
                </div>
                <div class="relative overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Name</th>
                                <th scope="col">Profile</th>
                                <th scope="col" class="num">Cores</th>
                                <th scope="col" class="num">VM</th>
                                <th scope="col">Usage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <table-message v-if="!hosts || !hosts.length" :items="hosts" :loading="loading" :colspan="5" empty="No host found"></table-message>
                            <tr v-for="host in hosts" :key="host.hostId">
                                <td class="whitespace-nowrap" :title="`State: ${host.state} - Connection state: ${host.connectionState}`">
                                    <state-name :tone="hostTone(host)" :state="host.connectionState || host.state">{{ host.name || `host${host.hostId}` }}</state-name>
                                    <div class="muted pl-3.5 text-xs">#{{ host.hostId }} Rack {{ host.rack }}</div>
                                    <div v-if="host.inMaintenance" class="pl-3.5 text-xs"><status-label tone="warn">In maintenance</status-label></div>
                                </td>
                                <td class="whitespace-nowrap">
                                    {{ host.profile }}
                                    <div class="muted text-xs">{{ host.billingType }}</div>
                                </td>
                                <td class="num whitespace-nowrap">
                                    {{ host.cpuNum }}
                                    <div class="muted text-xs">{{ host.vmVcpuTotal }} vCPU</div>
                                </td>
                                <td class="num">{{ host.vmTotal }}</td>
                                <td class="min-w-40">
                                    <div class="space-y-1.5">
                                        <usage-bar v-if="host.cpuMax" label="CPU" :name="`CPU usage of ${host.name}`" :value="host.cpuUsed" :max="host.cpuMax">{{ round(host.cpuUsed / 1000, 1) }} of {{ round(host.cpuMax / 1000) }} GHz</usage-bar>
                                        <usage-bar v-if="host.memoryUsed" label="RAM" :name="`RAM usage of ${host.name}`" :value="host.memoryUsed / 1024" :max="host.ram.value">{{ round(host.memoryUsed / 1024) }} of {{ round(host.ram.value) }} {{ host.ram.unit }}</usage-bar>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </data-card>
        </div>

        <data-card title="Virtual machines" :count="vms && vms.length">
            <template v-slot:actions v-if="vms && vms.length">
                <input type="search" v-model.trim="vmFilter" placeholder="Filter by name, host or datastore" aria-label="Filter virtual machines by name, host or datastore" class="w-72 max-w-full rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm placeholder:text-gray-500 dark:border-gray-600 dark:bg-gray-900 dark:placeholder:text-gray-400" />
            </template>
            <div class="relative overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Host and storage</th>
                            <th scope="col">Snapshots</th>
                            <th scope="col" title="VMware Tools">Tools</th>
                            <th scope="col" title="Veeam Backup restore points">Backup</th>
                            <th scope="col" title="Fault tolerance">FT</th>
                            <th scope="col">CPU and RAM</th>
                            <th scope="col" class="num">Network</th>
                            <th scope="col" class="num">Disk rate</th>
                            <th scope="col" class="num">Disk IO</th>
                            <th scope="col" class="num">Disk latency</th>
                        </tr>
                    </thead>
                    <tbody>
                        <table-message v-if="!filteredVms.length" :items="vms" :loading="loading" :colspan="11" :empty="vmFilter ? 'No virtual machine matches this filter' : 'No virtual machine found'"></table-message>
                        <tr v-for="vm in filteredVms" :key="vm.vmId">
                            <td :title="`State: ${vm.powerState} - MoRef: ${vm.moRef}`">
                                <state-name :tone="vmTone(vm.powerState)" :state="vm.powerState">{{ vm.name }}</state-name>
                                <div class="muted pl-3.5 text-xs">
                                    #{{ vm.vmId }}
                                    <template v-if="vm.isOvhVm">OVHcloud managed</template>
                                    <span v-if="vm.license && !(vm.isOvhVm && vm.license == 'OVHcloud managed')" title="This virtual machine has a paid license">{{ vm.license }}</span>
                                </div>
                            </td>
                            <td v-if="vm.powerState == 'deleted'" colspan="10" class="muted">Virtual machine removed</td>
                            <template v-else>
                                <td class="min-w-44">
                                    <span class="muted text-xs">{{ vm.hostName }}</span>
                                    <usage-bar v-for="filer in vm.storages" :key="filer.name" class="mt-1" :label="filer.isLocal ? 'local' : filer.name" :name="`${filer.name} usage of ${vm.name}`" :value="filer.committed" :max="filer.capacity">
                                        <i v-if="filer.isLocal && !vm.isOvhVm" class="fas fa-exclamation-triangle text-red-700 dark:text-red-400" title="This virtual machine is stored on its host, not on a datastore"></i>
                                        {{ round(filer.committed / 1024) }} of {{ round(filer.capacity / 1024) }} GB
                                    </usage-bar>
                                </td>
                                <td><tone-badge :tone="vm.isOvhVm ? 'muted' : vm.snapshotNum ? 'error' : 'ok'">{{ vm.snapshotNum }}</tone-badge></td>
                                <td :title="`VMware Tools: ${vm.vmwareTools} - ${vm.vmwareToolsVersion}`">
                                    <tone-badge v-bind="vmToolsBadge(vm)"><span class="sr-only">{{ vm.vmwareToolsVersion }}</span></tone-badge>
                                </td>
                                <td :title="`Backup: ${vm.backup?.state || 'removed'}`">
                                    <tone-badge v-bind="vmBackupBadge(vm)">
                                        <template v-if="vm.backup && vm.backup.state != 'removed'">{{ vm.backup.restorePoints ? Object.keys(vm.backup.restorePoints).length : "…" }}</template>
                                        <span v-else class="sr-only">none</span>
                                    </tone-badge>
                                </td>
                                <td class="text-xs" :title="`Fault tolerance: ${vm.stateFt}`">
                                    <span v-if="vm.stateFt == 'notConfigured'" class="muted">No</span>
                                    <status-label v-else :tone="faultToleranceTone(vm.stateFt)">{{ vm.stateFt }}</status-label>
                                </td>
                                <td class="min-w-48">
                                    <div class="space-y-1.5">
                                        <usage-bar :label="`${vm.cpuNum} vCPU`" :name="`CPU usage of ${vm.name}`" :value="vm.cpuUsed" :max="vm.cpuMax">{{ round(vm.cpuUsed / 1000, 1) }} of {{ round(vm.cpuMax / 1000, 1) }} GHz</usage-bar>
                                        <usage-bar label="RAM" :name="`RAM usage of ${vm.name}`" :value="vm.memoryUsed" :max="vm.memoryMax">{{ round(vm.memoryUsed / 1024, 1) }} of {{ round(vm.memoryMax / 1024) }} GB</usage-bar>
                                        <div class="flex justify-between text-xs" title="Time spent waiting for a physical CPU">
                                            <span class="muted">CPU ready</span>
                                            <status-label :tone="cpuReadyTone(vm)">{{ round(vm.cpuReady) }} ms ({{ round(vm.cpuReadyPercent, 1) }}%)</status-label>
                                        </div>
                                    </div>
                                </td>
                                <td class="num text-xs whitespace-nowrap">
                                    <div v-for="[label, value] in [['TX', vm.netTx], ['RX', vm.netRx]]" :key="label"><span class="muted">{{ label }}</span> {{ formatRate(value) }}</div>
                                </td>
                                <td class="num text-xs whitespace-nowrap">
                                    <div v-for="[label, value] in [['Read', vm.readRate], ['Write', vm.writeRate]]" :key="label"><span class="muted">{{ label }}</span> {{ formatRate(value) }}</div>
                                </td>
                                <td class="num text-xs whitespace-nowrap">
                                    <div v-for="[label, value] in [['Read', vm.readPerSecond], ['Write', vm.writePerSecond]]" :key="label"><span class="muted">{{ label }}</span> {{ round(value) }} IOPS</div>
                                </td>
                                <td class="num text-xs whitespace-nowrap">
                                    <div v-for="[label, value] in [['Read', vm.readLatency], ['Write', vm.writeLatency]]" :key="label"><span class="muted">{{ label }}</span> {{ round(value) }} ms</div>
                                </td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>
        </data-card>
    </div>
</template>

<script>
import { httpRequester } from "./compositions/axios/httpRequester.js";
import { loadPccUpgrades, loadPccVracks } from "./compositions/pcc.js";
import { cpuReadyTone, deliveryTone, faultToleranceTone, hostTone, optionTone, vmBackupBadge, vmTone, vmToolsBadge } from "../lib/states.js";
import { formatDate, keyBy, round, sortBy } from "../lib/utils.js";

export default {
    name: "PccDatacenterPage",

    props: {
        pccName: {
            type: String,
            required: true,
        },
        datacenterId: {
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
            datacenter: null,
            backup: null,
            backupRepositories: null,
            disasterRecovery: null,
            hosts: null,
            filers: null,
            vms: null,
            vmFilter: "",
            breadcrumb: [
                { name: "PCCs", href: this.pccRoute },
                { name: this.pccName, href: `${this.pccRoute}/${this.pccName}` },
                { name: `Datacenter #${this.datacenterId}`, href: `${this.pccRoute}/${this.pccName}/datacenter/${this.datacenterId}`, current: true },
            ],
        };
    },

    computed: {
        loadingText() {
            return this.loading ? "Loading from the OVHcloud API…" : "Could not be loaded from the OVHcloud API.";
        },

        filteredVms() {
            const search = this.vmFilter.toLowerCase();
            const matches = (vm) => [vm.name, vm.hostName, ...vm.storages.map((filer) => filer.name)].some((text) => text?.toLowerCase().includes(search));
            return sortBy((this.vms || []).filter(matches), "isOvhVm", "name");
        },

        /** Overall usage in percents, free spares being ignored */
        usage() {
            const billed = (items) => (items || []).filter((item) => item.billingType != "freeSpare");
            const percent = (items, used, max) => {
                const sum = (getValue) => items.reduce((total, item) => total + (getValue(item) || 0), 0);
                return (sum(used) * 100) / (sum(max) || 1);
            };
            const hosts = billed(this.hosts);
            const filers = billed(this.filers);
            const space = (filer) => filer.spaceUsed + filer.spaceFree;
            return {
                cpu: percent(hosts, (host) => host.cpuUsed, (host) => host.cpuMax),
                ram: percent(hosts, (host) => host.memoryUsed / 1024, (host) => host.ram.value),
                space: percent(filers, (filer) => filer.spaceUsed, space),
                provisioned: percent(filers, (filer) => filer.spaceProvisionned, space),
            };
        },
    },

    mounted() {
        this.loadAll();
    },

    methods: {
        cpuReadyTone,
        deliveryTone,
        faultToleranceTone,
        formatDate,
        hostTone,
        optionTone,
        round,
        vmBackupBadge,
        vmTone,
        vmToolsBadge,

        /** The API gives rates in KB/s */
        formatRate(rate) {
            return rate >= 1000 ? `${round(rate / 1000, 1)} MB/s` : `${round(rate)} KB/s`;
        },

        getNodeName(filer) {
            return filer.master?.split(".")[0];
        },

        async loadAll() {
            const pccRoute = `${this.ovhapiRoute}/v1/dedicatedCloud/${this.pccName}`;
            const route = `${pccRoute}/datacenter/${this.datacenterId}`;
            this.loadInto("pcc", this.get(pccRoute));
            this.loadInto("datacenter", this.get(route));
            this.loadInto("hosts", this.getList(`${route}/host`));
            this.loadInto("vms", this.loadVms(route));
            this.loadInto("filers", this.loadFilers(pccRoute, route));
            this.loadInto("backup", this.get(`${route}/backup`));
            this.loadInto("backupRepositories", this.getList(`${route}/backupRepository`));
            this.loadInto("disasterRecovery", this.get(`${route}/disasterRecovery/zerto/status`));
            this.loadInto("upgrades", loadPccUpgrades(this.pccName, this.ovhapiRoute, this));
            this.loadInto("vrack", loadPccVracks(this.pccName, this.ovhapiRoute, this));
        },

        /** Keeps the previous value when the request fails */
        async loadInto(property, request) {
            this[property] = (await request) || this[property];
        },

        async loadFilers(pccRoute, route) {
            const [globalFilers, datacenterFilers] = await Promise.all([this.getList(`${pccRoute}/filer`), this.getList(`${route}/filer`)]);
            if (!globalFilers && !datacenterFilers) return;
            const filers = [...(globalFilers || []).map((filer) => ({ ...filer, global: true })), ...(datacenterFilers || []).map((filer) => ({ ...filer, global: false }))];
            return Object.values(keyBy(filers, "filerId"));
        },

        async loadVms(route) {
            const vms = await this.getList(`${route}/vm`);
            return vms?.map((vm) => ({
                ...vm,
                isOvhVm: this.isOvhVm(vm),
                storages: Object.values(vm.filers || {})
                    .map((filer) => ({
                        name: filer.name,
                        committed: filer.committed,
                        capacity: Object.values(filer.disks || {}).reduce((total, disk) => total + (disk.capacity || 0), 0),
                        isLocal: filer.name.startsWith("storageLocal_"),
                    }))
                    .filter((filer) => filer.capacity),
            }));
        },

        isOvhVm(virtualmachine) {
            // Private gateway : private-gateway-1234.rbx2b.pcc.ovh.net
            if (virtualmachine.name.match(/^private-gateway-[0-9]+\.[a-z]{3}[0-9][a-z]\.pcc\.ovh\.[a-z]+$/)) {
                return true;
            }
            // Veeam backup server : backupServer1234
            if (virtualmachine.name.match(/^backupServer[0-9]+$/)) {
                return true;
            }
            // Veeam backup proxy : backupProxy1234
            if (virtualmachine.name.match(/^backupProxy[0-9]+$/)) {
                return true;
            }
            // Veeam backup proxy (new) : veeamproxy-1234-1.rbx2b.pcc.ovh.net
            if (virtualmachine.name.match(/^veeamproxy-[0-9]+-[0-9]+\.[a-z]{3}[0-9][a-z]\.pcc\.ovh\.[a-z]+$/)) {
                return true;
            }
            // Zerto l2L : l2lendpoint1234.rbx2b.pcc.ovh.net
            if (virtualmachine.name.match(/^l2lendpoint[0-9]+\.[a-z]{3}[0-9][a-z]\.pcc\.ovh\.[a-z]+$/)) {
                return true;
            }
            // Zerto VRA : Z-VRA-172.19.62.1
            if (virtualmachine.name.match(/^Z-VRA-172\.[0-9]+\.[0-9]+\.[0-9]+$/)) {
                return true;
            }
            // Zerto vRouter : rbx2b-1234-vr
            if (virtualmachine.name.match(/^[0-9]+\.[a-z]{3}[0-9][a-z]-[0-9]+-vr$/)) {
                return true;
            }
            // NSX-T edge : edge110-992b.eri1c.pcc.ovh.net
            if (virtualmachine.name.match(/^edge[0-9]+-[0-9]+[a-z]\.[a-z]{3}[0-9][a-z]\.pcc\.ovh\.[a-z]+$/)) {
                return true;
            }
            return false;
        },
    },
};
</script>
