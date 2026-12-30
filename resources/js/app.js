import { createApp } from "vue";
import "@fontsource-variable/nunito";
import GlobalComponents from "./globals";

const app = createApp({
    data() {
        return {
            currentDarkmode: document.documentElement.classList.contains("dark"),
        };
    },

    watch: {
        currentDarkmode(newValue) {
            document.documentElement.className = newValue ? "dark" : "light";
        },
    },
});

app.use(GlobalComponents);
app.mount("#app");
