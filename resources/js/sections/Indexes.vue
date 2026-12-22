<template>
	<v-card title="Indexes" class="bg-slate-800 key-list">
		<template #text>
			<div class="grid grid-cols-2">
				<div>
					<h4 class="text-lg font-bold">Post Types to Index</h4>
					<p class="max-w-prose">
						To be searchable on your Meilisearch server, posts and pages must be indexed in advance. Select
						which ones you would like to have indexed here.
					</p>
				</div>
				<div class="grid grid-cols-3">
					<div v-for="postType in formattedTypes" :key="postType.value">
						<v-tooltip :disabled="postType.value !== 'all'" content-class="bg-primary">
							<template #activator="{ props }">
								<v-checkbox
									v-model="options.indexable_types"
									v-bind="props"
									:label="postType.label"
									:value="postType.value"
									hide-details
								/>
							</template>
							<span
								>An 'All' index will create a combined index of all of your other selected post
								types</span
							>
						</v-tooltip>
					</div>
				</div>
				<div>
					<h4 class="text-lg font-bold">Index Prefix</h4>
					<p class="max-w-prose">
						All indexes will be prefixed with this string and only indexes with this prefix will be
						available via Wordpress. Use this when your Meilisearch server hosts indexes for multiple
						websites
					</p>
				</div>
				<div class="pt-6">
					<v-text-field
						v-model="options.index_prefix"
						class="w-full"
						label="Index Prefix"
						density="comfortable"
						variant="solo"
						:error-messages="options.errors.index_prefix"
					/>
				</div>
				<div class="col-span-2 flex justify-end">
					<v-btn
						class="mr-8"
						color="secondary"
						variant="outlined"
						:disabled="!typesAreDirty"
						@click="resetIndexOptions"
						>Reset Index Options</v-btn
					>
					<v-dialog v-model="showConfirmRebuild" width="500px">
						<template #activator="{ props }">
							<v-btn v-bind="props" color="primary">Rebuild Indexes</v-btn>
						</template>

						<v-card title="Confirm Rebuilding of Indexes">
							<template #text>
								<p>
									Indexes that don't exist will be created. If you have set an index prefix, this
									site's indexes for unselected post types will be deleted, including any documents in
									them.
								</p>
							</template>
							<template #actions>
								<div class="flex w-full justify-between">
									<v-btn @click="showConfirmRebuild = false">Cancel</v-btn>
									<v-btn color="primary" @click="rebuildIndexes">Confirm</v-btn>
								</div>
							</template>
						</v-card>
					</v-dialog>
				</div>
				<div class="col-span-2">
					<h4 class="text-lg font-bold mb-4 my-2">Current Indexes on Server</h4>
					<VDataTable :headers="indexHeaders" :items="indexes.results" item-value="uid">
						<template #item.createdAt="{ item }">
							{{ mediumDateTime(item.createdAt) }}
						</template>
						<template #item.updatedAt="{ item }">
							{{ mediumDateTime(item.updatedAt) }}
						</template>
						<template #item.actions="{ item }">
							<v-btn size="x-small" class="mr-4" :icon="mdiCog" @click="showIndexSettings(item)" />
							<v-btn
								size="x-small"
								class="mr-4"
								:icon="mdiFileDocument"
								@click="showIndexDocuments(item)"
							/>
							<v-btn
								class="mr-4"
								:icon="mdiRefresh"
								size="x-small"
								:disabled="isWordpressIndex(item.uid) === false"
							:loading="sync.byIndex(item.uid)?.status === 'running'"
								@click="confirmSyncIndex(item)"
							/>
							<v-btn :icon="mdiDelete" size="x-small" color="error" @click="confirmDeleteIndex(item)" />
						</template>
						<template #no-data>
							<td :colspan="indexHeaders.length" class="text-center py-8 opacity-60">
								<span v-if="indexes.total_available && indexes.total_available > indexes.total">
									No indexes found matching prefix "{{ options.index_prefix }}"<br />
									{{ indexes.total_available }} others available on server
								</span>
								<span v-else> No Indexes Available</span>
							</td>
						</template>
					</VDataTable>
				</div>
			</div>
		</template>
		<IndexDocuments v-model="indexDocumentsModal" :current-index="selectedIndex" />
		<v-dialog v-model="showConfirmSync" width="500px">
			<v-card :title="`Confirm Sync of ${syncingItem.uid}`">
				<template #text>
					<p>
						This index will be updated to match your current posts/pages, and any other documents in it will
						be removed. It will continue in the background if you leave this page.
					</p>
				</template>
				<template #actions>
					<div class="flex w-full justify-between">
						<v-btn @click="showConfirmSync = false">Cancel</v-btn>
						<v-btn color="primary" @click="syncIndex">Confirm</v-btn>
					</div>
				</template>
			</v-card>
		</v-dialog>
		<v-dialog v-model="showConfirmDelete" width="500px">
			<v-card :title="`Delete ${deletingItem.uid}?`">
				<template #text>
					<p>
						This index, its settings and all of its documents will be permanently deleted from your
						Meilisearch server. Your posts/pages will not be affected.
					</p>
				</template>
				<template #actions>
					<div class="flex w-full justify-between">
						<v-btn @click="showConfirmDelete = false">Cancel</v-btn>
						<v-btn color="error" :loading="isDeleting" @click="deleteIndex">Delete Index</v-btn>
					</div>
				</template>
			</v-card>
		</v-dialog>
		<IndexSettings v-model="indexSettingsModal" :index="selectedIndex" :options="options" />
	</v-card>
</template>

<script setup>
import { useApi } from "composables";
import { ref, computed, watch } from "vue";
import { isEqual } from "lodash-es";
import { mediumDateTime } from "helpers";
import { mdiFileDocument, mdiRefresh, mdiDelete, mdiCog } from "@mdi/js";
import IndexDocuments from "./Documents.vue";
import { useAppStore, useSyncStore } from "stores";
import IndexSettings from "./IndexSettings.vue";

const app = useAppStore();
const sync = useSyncStore();
const api = useApi();
const emit = defineEmits(["cleanProps"]);
const props = defineProps({
	options: {
		type: Object,
		required: true,
	},
	initialOptions: {
		type: Object,
		required: true,
	},
});

let postTypes = ref({});
let indexes = ref({});
let categories = ref(window.$meilisearch.categories);

const showError = (err, fallback) => {
	app.addMessage("error", err.response?.data?.data?.message || fallback);
};

// Meilisearch may still be working on a change when the server stops waiting for it
const showResult = (res, message) => {
	if (res.data.data.completed) app.addMessage("success", message);
	else app.addMessage("info", "Your changes were sent, but Meilisearch hasn't confirmed that they're finished yet");
};

const formattedTypes = computed(() => {
	return Object.entries(postTypes.value).map(([key, label]) => ({
		label,
		value: key,
	}));
});
api.get("post-types")
	.then((res) => {
		postTypes.value = res.data.data;
		postTypes.value["all"] = "All";
	})
	.catch((err) => showError(err, "Unable to get post types"));

const fetchIndexes = () => {
	return api
		.get("indexes")
		.then((res) => {
			indexes.value = res.data.data?.indexes || [];
		})
		.catch((err) => showError(err, "Unable to get indexes"));
};
fetchIndexes();

/* *********************************************
 * Table
 * ******************************************* */
const indexHeaders = [
	{
		title: "UID",
		align: "start",
		sortable: false,
		key: "uid",
	},
	{
		title: "Primary Key",
		align: "start",
		sortable: false,
		key: "primaryKey",
	},
	{
		title: "Created",
		align: "start",
		sortable: false,
		key: "createdAt",
	},
	{
		title: "Updated",
		align: "start",
		sortable: false,
		key: "updatedAt",
	},
	{
		key: "actions",
		sortable: false,
	},
];

/* *********************************************
 * Sync
 * ******************************************* */
let typesAreDirty = ref(false);
let showConfirmRebuild = ref(false);
watch([() => props.options.indexable_types, () => props.options.index_prefix], (newValues, oldValues) => {
	if (!oldValues[0] && !oldValues[1]) return;

	const typesChanged = isEqual(props.initialOptions.indexable_types, newValues[0]) === false;
	const prefixChanged = isEqual(props.initialOptions.index_prefix, newValues[1]) === false;
	typesAreDirty.value = typesChanged === true || prefixChanged === true;
});

const resetIndexOptions = () => {
	props.options.indexable_types = props.initialOptions.indexable_types;
	props.options.index_prefix = props.initialOptions.index_prefix;
	typesAreDirty.value = false;
};

const rebuildIndexes = () => {
	api.put("indexes", null, { timeout: 0 })
		.then((res) => {
			showResult(res, "Indexes were successfully rebuilt");
			emit("cleanProps");
			return fetchIndexes();
		})
		.catch((err) => showError(err, "Unable to rebuild indexes"))
		.finally(() => {
			showConfirmRebuild.value = false;
		});
};

const isWordpressIndex = (uid) => {
	return (props.options.indexable_types || []).some((t) => {
		return uid === `${props.options.index_prefix || ""}${t}`;
	});
};

let syncingItem = ref({});
let showConfirmSync = ref(false);
const confirmSyncIndex = (item) => {
	syncingItem.value = item;
	showConfirmSync.value = true;
};

const syncIndex = () => {
	sync.start(syncingItem.value.uid);
	showConfirmSync.value = false;
};
watch(
	() => sync.finished,
	() => fetchIndexes()
);

/* *********************************************
 * Documents
 * ******************************************* */
let selectedIndex = ref();
let indexDocumentsModal = ref(false);
const showIndexDocuments = (item) => {
	selectedIndex.value = item;
	indexDocumentsModal.value = true;
};

/* *********************************************
 * Settings
 * ******************************************* */
let indexSettingsModal = ref(false);
const showIndexSettings = (item) => {
	selectedIndex.value = item;
	indexSettingsModal.value = true;
};

/* *********************************************
 * Delete Index
 * ******************************************* */
let deletingItem = ref({});
let showConfirmDelete = ref(false);
let isDeleting = ref(false);
const confirmDeleteIndex = (item) => {
	deletingItem.value = item;
	showConfirmDelete.value = true;
};

const deleteIndex = () => {
	const uid = deletingItem.value.uid;
	isDeleting.value = true;
	api.delete("indexes/" + uid, { timeout: 0 })
		.then((res) => {
			showResult(res, `${uid} was successfully deleted`);
			return fetchIndexes();
		})
		.catch((err) => showError(err, "Unable to delete index"))
		.finally(() => {
			isDeleting.value = false;
			showConfirmDelete.value = false;
		});
};
</script>
