<template>
	<v-card title="Status" class="bg-slate-800">
		<template #append>
			<v-btn variant="text" :loading="isLoading" @click="fetchStatus(true)">Test Connection</v-btn>
			<v-btn color="primary" class="ml-4" :disabled="!canSync" :loading="sync.isRunning" @click="sync.start()">
				Sync All
			</v-btn>
		</template>
		<template #text>
			<v-alert v-if="status && !status.connection.ok" type="error" variant="tonal" class="mb-4">
				{{ status.connection.message }}
			</v-alert>
			<v-alert v-else-if="status" type="success" variant="tonal" class="mb-4">
				Connected to Meilisearch {{ status.connection.version }}
			</v-alert>

			<v-alert v-if="status?.pending" type="warning" variant="tonal" class="mb-4">
				<div class="flex items-center justify-between">
					<div>
						{{ status.pending }} {{ status.pending === 1 ? "post has" : "posts have" }} changes that couldn't be
						sent. Last error: {{ status.last_error }}
					</div>
					<v-btn variant="outlined" :loading="isRetrying" @click="retry">Retry Now</v-btn>
				</div>
			</v-alert>

			<v-table v-if="status?.indexes.length" class="bg-transparent">
				<thead>
					<tr>
						<th>Index</th>
						<th>Documents</th>
						<th>{{ status.is_estimate ? "Searchable posts (up to)" : "Searchable posts" }}</th>
						<th class="w-1/3">Last Sync</th>
					</tr>
				</thead>
				<tbody>
					<tr v-for="index in status.indexes" :key="index.index">
						<td>{{ index.index }}</td>
						<td :class="{ 'text-warning': isMismatched(index) }">{{ index.documents ?? "—" }}</td>
						<td>{{ index.posts }}</td>
						<td>
							<template v-if="getSync(index)?.status === 'running'">
								<v-progress-linear
									:model-value="getProgress(getSync(index))"
									:indeterminate="getSync(index).phase !== 'upload'"
									color="primary"
								/>
								<span class="text-xs">{{ describeRunning(getSync(index)) }}</span>
							</template>
							<span v-else-if="getSync(index)?.status === 'failed'" class="text-error">
								Failed: {{ getSync(index).error }}
							</span>
							<template v-else-if="getSync(index)">
								{{ mediumDateTime(getSync(index).finished_at * 1000) }}
								<span v-if="getSync(index).skipped" class="text-warning">
									({{ getSync(index).skipped }} skipped because of errors, see your error log)
								</span>
							</template>
							<template v-else>Never</template>
						</td>
					</tr>
				</tbody>
			</v-table>
		</template>
	</v-card>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { useApi } from "composables";
import { useAppStore, useSyncStore } from "stores";
import { mediumDateTime } from "helpers";

const api = useApi();
const app = useAppStore();
const sync = useSyncStore();

let status = ref(null);
let isLoading = ref(false);
let isRetrying = ref(false);

const canSync = computed(() => status.value?.connection.ok && status.value.indexes.length > 0);

const fetchStatus = (showMessage = false) => {
	isLoading.value = true;
	return api
		.get("status", { timeout: 0 })
		.then((res) => {
			status.value = res.data.data;
			sync.update(status.value.indexes.map((index) => index.sync).filter(Boolean));
			if (sync.isRunning) sync.poll();
			if (!showMessage) return;
			if (status.value.connection.ok) app.addMessage("success", "Connected to your Meilisearch server");
			else app.addMessage("error", status.value.connection.message);
		})
		.catch(() => app.addMessage("error", "Unable to get the status of your indexes"))
		.finally(() => {
			isLoading.value = false;
		});
};
fetchStatus();
watch(
	() => sync.finished,
	() => fetchStatus()
);

const retry = () => {
	isRetrying.value = true;
	api.post("retry", null, { timeout: 0 })
		.then((res) => {
			const { remaining, error } = res.data.data;
			if (remaining) app.addMessage("error", `${remaining} still couldn't be sent: ${error}`);
			else app.addMessage("success", "All of the changes were sent");
			return fetchStatus();
		})
		.catch(() => app.addMessage("error", "Unable to send the changes"))
		.finally(() => {
			isRetrying.value = false;
		});
};

const getSync = (index) => sync.byIndex(index.index);
const getProgress = (state) => (state.total ? (state.processed / state.total) * 100 : 0);
const isMismatched = (index) => !status.value.is_estimate && index.documents !== index.posts;
const describeRunning = (state) => {
	if (state.error) return `Trying again shortly: ${state.error}`;
	if (state.phase === "upload") return `${state.processed} of ${state.total} posts`;
	if (state.phase === "clean") return "Checking for old documents";
	return "Waiting for Meilisearch to finish";
};

defineExpose({ fetchStatus });
</script>
