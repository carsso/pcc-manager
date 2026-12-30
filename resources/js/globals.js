import { defineAsyncComponent } from "vue";

const nameFromPath = (path) => path.split("/").pop().replace(/\.vue$/, "");

export default {
    install(app) {
        const components = import.meta.glob(["./components/*.vue", "!./components/*Page.vue"], { eager: true });
        for (const [path, module] of Object.entries(components)) {
            app.component(nameFromPath(path), module.default);
        }

        // Pages are only downloaded when they are displayed
        const pages = import.meta.glob("./components/*Page.vue");
        for (const [path, load] of Object.entries(pages)) {
            app.component(nameFromPath(path), defineAsyncComponent(load));
        }
    },
};
