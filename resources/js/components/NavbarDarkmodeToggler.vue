<template>
    <button type="button" @click="switchMode" class="muted rounded-full p-1 hover:text-gray-900 dark:hover:text-white">
        <errors-zone :errors="errors" v-if="errors" />
        <span class="sr-only">Toggle dark mode</span>
        <i class="fas w-6" :class="$root.currentDarkmode ? 'fa-sun' : 'fa-moon'" aria-hidden="true"></i>
    </button>
</template>

<script>
import { httpRequester } from "./compositions/axios/httpRequester.js";

export default {
    name: "NavbarDarkmodeToggler",

    props: {
        route: {
            type: String,
            required: true,
        },
    },

    setup() {
        const { errors, get } = httpRequester();
        return { errors, get };
    },

    methods: {
        switchMode() {
            // Applied right away, the request only stores the preference
            this.$root.currentDarkmode = !this.$root.currentDarkmode;
            this.get(`${this.route}/darkmode/${this.$root.currentDarkmode ? 1 : 0}`);
        },
    },
};
</script>
