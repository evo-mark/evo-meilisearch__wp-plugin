import { defineConfig } from "vite";
import { wordpress } from "wordpress-vite-plugin";
import vue from "@vitejs/plugin-vue";
import tailwindcss from "@tailwindcss/vite";
import vuetify from "vite-plugin-vuetify";
import { resolve } from "node:path";

export default defineConfig({
	plugins: [
		vue({
			template: {
				transformAssetUrls: {
					base: null,
					includeAbsolute: false,
				},
			},
		}),
		vuetify({ autoImport: true }),
		tailwindcss(),
		wordpress({
			namespace: "evo-meilisearch",
			input: "resources/js/main.js",
			// Build to ./dist and write the hot file to ./hot, matching SettingsPage.php
			publicDirectory: ".",
			buildDirectory: "dist",
		}),
	],
	build: {
		sourcemap: true,
	},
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
