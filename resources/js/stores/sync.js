import { defineStore } from "pinia";
import { useApi } from "composables";
import { useAppStore } from "./app";

const POLL_DELAY = 2000;

export const useSyncStore = defineStore("sync", {
	state: () => ({
		syncs: [],
		// Goes up whenever a sync finishes, so that other sections know to refresh
		finished: 0,
		isPolling: false,
	}),
	getters: {
		isRunning: (state) => state.syncs.some((sync) => sync.status === "running"),
		byType: (state) => (type) => state.syncs.find((sync) => sync.type === type),
		byIndex: (state) => (index) => state.syncs.find((sync) => sync.index === index),
	},
	actions: {
		/** Start syncing one index, or all of them if none is given */
		start(index) {
			const url = index ? `indexes/${index}/documents` : "sync";
			return useApi()
				.post(url, null, { timeout: 0 })
				.then((res) => {
					this.update(res.data.data.syncs);
					this.poll();
				})
				.catch((err) => {
					useAppStore().addMessage("error", err.response?.data?.data?.message || "Unable to start syncing");
				});
		},
		update(changed) {
			const app = useAppStore();
			changed.forEach((sync) => {
				const previous = this.byIndex(sync.index);
				this.syncs = [...this.syncs.filter((s) => s.index !== sync.index), sync];
				if (previous?.status !== "running" || sync.status === "running") return;

				this.finished++;
				if (sync.status === "failed") app.addMessage("error", `Unable to sync ${sync.index}: ${sync.error}`);
				else if (!sync.confirmed) {
					app.addMessage("info", `${sync.index} was sent, but your API key can't check that it worked`);
				} else app.addMessage("success", `${sync.index} was successfully synced`);
			});
		},
		poll() {
			if (this.isPolling) return;
			this.isPolling = true;

			const check = () => {
				useApi()
					.get("sync", { timeout: 0 })
					.then((res) => this.update(res.data.data.syncs))
					// Syncing continues on the server, so a failed check doesn't matter
					.catch(() => {})
					.finally(() => {
						if (this.isRunning) setTimeout(check, POLL_DELAY);
						else this.isPolling = false;
					});
			};
			check();
		},
	},
});
