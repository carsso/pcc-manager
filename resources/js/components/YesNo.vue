<template>
    <span class="whitespace-nowrap">
        <i class="fas w-4 text-center" :class="value ? 'fa-check text-green-700 dark:text-green-400' : 'fa-times text-gray-400 dark:text-gray-500'" aria-hidden="true"></i>
        <span class="sr-only">{{ value ? "yes" : "no" }}</span>
    </span>
</template>

<script>
export default {
    name: "YesNo",

    props: {
        value: {
            required: true,
        },
    },
};
</script>
