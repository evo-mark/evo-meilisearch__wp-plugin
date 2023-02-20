import { defineStore } from "pinia";

export const useAppStore = defineStore("app", {
	state: () => ({
		snackbar: {
			message: "",
			type: "",
			show: false,
		},
	}),
	actions: {
		addMessage(type, message) {
			this.snackbar.type = type;
			this.snackbar.message = message;
			this.snackbar.show = true;
		},
	},
});
