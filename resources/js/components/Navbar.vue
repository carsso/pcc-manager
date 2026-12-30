<template>
    <Disclosure as="nav" class="bg-white shadow dark:bg-gray-800" v-slot="{ open }">
        <div class="page flex h-14 justify-between">
            <div class="flex gap-6 sm:gap-8">
                <a :href="homeRoute" class="flex items-center gap-2 text-lg font-bold text-gray-900 dark:text-white">
                    <span v-if="isDev" class="rounded bg-red-600 px-1.5 text-sm text-white">DEV</span>
                    {{ appName }}
                </a>
                <div class="hidden gap-6 sm:flex">
                    <a v-for="route in routes" :key="route.route" :href="route.route" class="inline-flex items-center border-y-2 border-t-transparent text-sm font-semibold" :class="route.active ? 'border-b-indigo-500 text-gray-900 dark:text-white' : 'muted border-b-transparent hover:border-b-gray-300 hover:text-gray-900 dark:hover:text-white'" :aria-current="route.active ? 'page' : undefined">{{ route.name }}</a>
                </div>
            </div>
            <div class="hidden items-center gap-6 sm:flex">
                <NavbarDarkmodeToggler :route="homeRoute"></NavbarDarkmodeToggler>
                <a :href="logoutRoute" v-if="isAuthenticated" class="muted text-sm font-semibold hover:text-gray-900 dark:hover:text-white">Sign out</a>
            </div>
            <div class="-mr-2 flex items-center sm:hidden">
                <DisclosureButton class="muted rounded-md p-2 hover:bg-gray-100 dark:hover:bg-gray-700">
                    <span class="sr-only">{{ open ? "Close" : "Open" }} main menu</span>
                    <Bars3Icon v-if="!open" class="size-6" aria-hidden="true" />
                    <XMarkIcon v-else class="size-6" aria-hidden="true" />
                </DisclosureButton>
            </div>
        </div>

        <DisclosurePanel class="border-t border-gray-200 px-2 py-2 text-base font-semibold sm:hidden dark:border-gray-700">
            <a v-for="route in routes" :key="route.route" :href="route.route" class="block rounded-md px-3 py-2.5" :class="route.active ? 'bg-indigo-50 text-indigo-700 dark:bg-gray-700 dark:text-white' : ''" :aria-current="route.active ? 'page' : undefined">{{ route.name }}</a>
            <div class="mt-2 flex items-center justify-between border-t border-gray-200 pt-2 dark:border-gray-700">
                <a :href="logoutRoute" v-if="isAuthenticated" class="px-3 py-2.5">Sign out</a>
                <span class="ml-auto p-2"><NavbarDarkmodeToggler :route="homeRoute"></NavbarDarkmodeToggler></span>
            </div>
        </DisclosurePanel>
    </Disclosure>
</template>

<script>
import { Disclosure, DisclosureButton, DisclosurePanel } from "@headlessui/vue";
import { Bars3Icon, XMarkIcon } from "@heroicons/vue/24/outline";

export default {
    name: "Navbar",

    components: {
        Disclosure,
        DisclosureButton,
        DisclosurePanel,
        Bars3Icon,
        XMarkIcon,
    },

    props: {
        appName: {
            type: String,
            default: "",
        },
        isDev: {
            type: Boolean,
            default: false,
        },
        isAuthenticated: {
            type: Boolean,
            default: false,
        },
        routes: {
            type: Array,
            required: true,
        },
        homeRoute: {
            type: String,
            required: true,
        },
        logoutRoute: {
            type: String,
            required: true,
        },
    },
};
</script>
