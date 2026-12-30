<template>
    <div class="fixed top-20 right-4 z-50 w-[min(28rem,calc(100vw-2rem))] space-y-3" role="alert">
        <transition-group name="errors-zone">
            <div v-for="[errorKey, error] in visibleErrors" :key="errorKey" class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-lg dark:border-red-700 dark:bg-red-900 dark:text-red-50">
                <i class="fas fa-circle-exclamation mt-0.5" aria-hidden="true"></i>
                <div class="min-w-0 grow break-words">
                    <p class="font-semibold">{{ error.message }}</p>
                    <p v-if="error.config?.url" class="text-xs">{{ error.config.method.toUpperCase() }} {{ error.config.url }}</p>
                    <ul v-if="error.errors">
                        <li v-for="(messages, field) in error.errors" :key="field">{{ messages[0] }}</li>
                    </ul>
                </div>
                <button type="button" @click="dismissed.push(error)" class="-m-1.5 rounded-md p-1.5 hover:bg-red-100 dark:hover:bg-red-800">
                    <span class="sr-only">Dismiss</span>
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
        </transition-group>
    </div>
</template>

<script>
const IGNORED_ERRORS = [
    "This service does not exist",
    "This service is expired",
    "Got an invalid (or empty) URL",
    "<Result::error exceptionType='ObjectNotFound' status='210'>",
];

export default {
    name: "ErrorsZone",

    props: {
        errors: {
            type: Object,
            default: null,
        },
    },

    data() {
        return {
            dismissed: [],
        };
    },

    computed: {
        visibleErrors() {
            return Object.entries(this.errors || {}).filter(([, error]) => {
                return !this.dismissed.includes(error) && !IGNORED_ERRORS.some((ignored) => error.message?.includes(ignored));
            });
        },
    },
};
</script>

<style scoped>
.errors-zone-enter-active,
.errors-zone-leave-active {
    transition: opacity 200ms ease-out;
}

.errors-zone-enter-from,
.errors-zone-leave-to {
    opacity: 0;
}
</style>
