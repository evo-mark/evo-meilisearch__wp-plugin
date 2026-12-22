// Must be first, because it sets the order of the CSS layers
import "../css/style.css";
import { createApp } from "vue";
import { createPinia } from "pinia";
import App from "./App.vue";
import { vuetify } from "./plugins";

const pinia = createPinia();

const app = createApp(App).use(vuetify).use(pinia).mount("#evo-meilisearch-settings-page");
