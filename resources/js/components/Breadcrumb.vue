<template>
    <nav aria-label="Breadcrumb">
        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold">
            <li>
                <a :href="homeRoute" class="muted hover:text-gray-900 dark:hover:text-white">
                    <i class="fas fa-home" aria-hidden="true"></i>
                    <span class="sr-only">Home</span>
                </a>
            </li>
            <li v-for="page in pages" :key="page.name" class="flex items-center gap-2">
                <i class="fas fa-chevron-right text-xs text-gray-400" aria-hidden="true"></i>
                <a :href="page.href" class="hover:text-gray-900 dark:hover:text-white" :class="page.current ? '' : 'muted'" :aria-current="page.current ? 'page' : undefined">{{ page.name }}</a>
            </li>
        </ol>
    </nav>
</template>

<script>
export default {
    name: "Breadcrumb",

    props: {
        homeRoute: {
            type: String,
            required: true,
        },
        pages: {
            type: Array,
            required: true,
        },
    },
};
</script>
