import { createApp } from "vue";
import { createPinia } from "pinia";
import App from "./App.vue";
import { vuetify } from "./plugins";
import "../css/style.css";

const pinia = createPinia();

const app = createApp(App).use(vuetify).use(pinia).mount("#scw-meilisearch-settings-page");
