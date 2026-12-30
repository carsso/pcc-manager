<template>
    <div class="min-w-0">
        <div>
            {{ datacenter.description || datacenter.name }}
            <span class="muted">{{ datacenter.description ? datacenter.name : `#${datacenter.datacenterId}` }}</span>
        </div>
        <div class="text-sm">
            {{ datacenter.commercialName }}
            <span class="muted">({{ datacenter.commercialRangeName }})</span>
        </div>
    </div>
</template>

<script>
export default {
    name: "DatacenterName",

    props: {
        datacenter: {
            type: Object,
            required: true,
        },
    },
};
</script>
