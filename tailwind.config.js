const theme = require("./theme.json");

/** @type {import('tailwindcss').Config} */
module.exports = {
	content: ["./resources/**/*.{vue,js}"],
	theme: {
		extend: {
			...theme,
			container: {
				center: true,
				padding: {
					DEFAULT: "2rem",
				},
			},
		},
	},
	plugins: [require("@tailwindcss/line-clamp")],
	corePlugins: {
		preflight: true,
	},
};
