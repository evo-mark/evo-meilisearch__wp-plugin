import { createVuetify } from "vuetify";
import { aliases, mdi } from "vuetify/iconsets/mdi-svg";
import theme from "../../../theme.json";
import "vuetify/styles/core";

export default createVuetify({
	defaults: {
		VBtn: { class: "uppercase" },
	},
	theme: {
		defaultTheme: "dark",
		themes: {
			dark: {
				colors: {
					...theme,
				},
			},
		},
	},
	icons: {
		defaultSet: "mdi",
		aliases,
		sets: {
			mdi,
		},
	},
});
