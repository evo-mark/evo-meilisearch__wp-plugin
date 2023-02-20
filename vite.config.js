import create_config from "@kucrut/vite-for-wp";
import vue from "@vitejs/plugin-vue";
import vuetify from "vite-plugin-vuetify";
import { resolve } from "node:path";

export default create_config("resources/js/main.js", "dist", {
	plugins: [
		vue({
			template: {
				transformAssetUrls: {
					base: null,
					includeAbsolute: false,
				},
			},
		}),
		vuetify({
			autoImport: true,
			styles: { configFile: "resources/js/plugins/vuetify-settings.scss" },
		}),
	],
	resolve: {
		alias: {
			components: resolve("./resources/js/components"),
			composables: resolve("./resources/js/composables"),
			helpers: resolve("./resources/js/helpers"),
			sections: resolve("./resources/js/sections"),
			stores: resolve("./resources/js/stores"),
		},
	},
});
