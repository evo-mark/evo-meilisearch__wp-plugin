import { createVuetify } from "vuetify";
import { aliases, mdi } from "vuetify/iconsets/mdi-svg";
import theme from "../../../theme.json";
import "vuetify/styles";

export default createVuetify({
	theme: {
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
