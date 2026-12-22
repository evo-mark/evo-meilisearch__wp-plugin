<template>
	<v-dialog v-model="isOpen" width="1000px" scrollable>
		<v-card :title="`Index settings for ${index.uid}`">
			<template #text>
				<div v-if="!settings" class="flex justify-center py-8"><v-progress-circular indeterminate /></div>
				<div v-else class="grid gap-8">
					<Setting title="Searchable Fields">
						<template #help>
							<p class="max-w-prose">
								The fields that are searched, most important first. Matches in fields nearer the top are ranked
								higher.
							</p>
						</template>
						<v-switch
							:model-value="searchesAll"
							label="Search every field"
							color="primary"
							hide-details
							@update:model-value="setSearchesAll"
						/>
						<template v-if="!searchesAll">
							<v-list density="compact" class="bg-transparent">
								<v-list-item v-for="(attribute, i) in settings.searchableAttributes" :key="attribute">
									{{ i + 1 }}. {{ attribute }}
									<template #append>
										<v-btn
											:icon="mdiArrowUp"
											:aria-label="`Move ${attribute} up`"
											size="x-small"
											variant="text"
											:disabled="i === 0"
											@click="move(i, -1)"
										/>
										<v-btn
											:icon="mdiArrowDown"
											:aria-label="`Move ${attribute} down`"
											size="x-small"
											variant="text"
											:disabled="i === settings.searchableAttributes.length - 1"
											@click="move(i, 1)"
										/>
										<v-btn
											:icon="mdiClose"
											:aria-label="`Remove ${attribute}`"
											size="x-small"
											variant="text"
											@click="settings.searchableAttributes.splice(i, 1)"
										/>
									</template>
								</v-list-item>
							</v-list>
							<v-select
								:model-value="null"
								:items="unusedSearchable"
								label="Add a field"
								density="compact"
								:error-messages="settings.searchableAttributes.length ? [] : ['Choose at least one field']"
								@update:model-value="(v) => v && settings.searchableAttributes.push(v)"
							/>
						</template>
					</Setting>

					<Setting
						title="Filterable Fields"
						help="Fields that can be used to narrow down results and create faceted search interfaces."
					>
						<v-select
							v-model="settings.filterableAttributes"
							:items="attributes"
							label="Filterable Fields"
							density="compact"
							multiple
							chips
							closable-chips
						/>
					</Setting>

					<Setting title="Sortable Fields" help="Fields that results can be sorted by, such as a date or price.">
						<v-select
							v-model="settings.sortableAttributes"
							:items="attributes"
							label="Sortable Fields"
							density="compact"
							multiple
							chips
							closable-chips
						/>
					</Setting>

					<Setting title="Synonyms">
						<template #help>
							<p class="max-w-prose">
								Words that should find each other. Without “Both ways”, searching for the first word also finds the
								others, but not the other way around.
							</p>
						</template>
						<div v-for="(row, i) in synonymRows" :key="i" class="flex items-start gap-2 mb-2">
							<v-text-field v-model="row.word" label="Word" density="compact" hide-details />
							<v-combobox
								v-model="row.synonyms"
								label="Synonyms"
								density="compact"
								multiple
								chips
								closable-chips
								hide-details
							/>
							<v-checkbox v-model="row.mutual" label="Both ways" density="compact" hide-details />
							<v-btn
								:icon="mdiClose"
								aria-label="Remove synonyms"
								size="x-small"
								variant="text"
								@click="synonymRows.splice(i, 1)"
							/>
						</div>
						<v-btn variant="text" @click="synonymRows.push({ word: '', synonyms: [], mutual: true })">
							Add Synonyms
						</v-btn>
					</Setting>

					<Setting title="Typo Tolerance" help="Find results even when words are misspelled.">
						<v-switch v-model="typos.enabled" label="Allow typos" color="primary" hide-details />
						<template v-if="typos.enabled">
							<div class="flex gap-4 my-2">
								<v-text-field
									v-model.number="typos.minWordSizeForTypos.oneTypo"
									type="number"
									min="1"
									max="255"
									label="Letters needed for one typo"
									density="compact"
									hide-details
								/>
								<v-text-field
									v-model.number="typos.minWordSizeForTypos.twoTypos"
									type="number"
									min="1"
									max="255"
									label="Letters needed for two typos"
									density="compact"
									hide-details
								/>
							</div>
							<v-combobox
								v-model="typos.disableOnWords"
								label="Words that must be spelled exactly"
								density="compact"
								multiple
								chips
								closable-chips
							/>
							<v-select
								v-model="typos.disableOnAttributes"
								:items="attributes"
								label="Fields that must match exactly"
								density="compact"
								multiple
								chips
								closable-chips
							/>
						</template>
					</Setting>
				</div>
			</template>
			<template #actions>
				<div class="flex w-full justify-between">
					<v-btn @click="isOpen = false">Cancel</v-btn>
					<v-btn color="primary" :disabled="!isValid" :loading="isSaving" @click="save">Save Changes</v-btn>
				</div>
			</template>
		</v-card>
	</v-dialog>
</template>

<script setup>
import { computed, ref, watch } from "vue";
import { cloneDeep, isEqual } from "lodash-es";
import { mdiArrowDown, mdiArrowUp, mdiClose } from "@mdi/js";
import { useApi } from "composables";
import { useAppStore } from "stores";
import { availableAttributes, recommendedSearchable, rowsToSynonyms, synonymsToRows } from "helpers";
import Setting from "components/Setting.vue";

const isOpen = defineModel({ type: Boolean, default: false });
const props = defineProps({
	index: {
		type: Object,
		default: () => ({}),
	},
	options: {
		type: Object,
		required: true,
	},
});

const api = useApi();
const app = useAppStore();

let settings = ref(null);
let original = {};
let synonymRows = ref([]);
let documents = ref([]);
let isSaving = ref(false);

const typos = computed(() => settings.value.typoTolerance);
const searchesAll = computed(() => settings.value.searchableAttributes.includes("*"));
const attributes = computed(() =>
	availableAttributes(props.options, documents.value, [
		...original.searchableAttributes,
		...original.filterableAttributes,
		...original.sortableAttributes,
	])
);
const unusedSearchable = computed(() =>
	attributes.value.filter((attribute) => !settings.value.searchableAttributes.includes(attribute))
);
const isValid = computed(() => settings.value !== null && settings.value.searchableAttributes.length > 0);

const EDITABLE = ["searchableAttributes", "filterableAttributes", "sortableAttributes", "typoTolerance"];

const load = () => {
	const uid = props.index.uid;
	settings.value = null;
	documents.value = [];

	api.get("index/settings/" + uid, { timeout: 0 })
		.then((res) => {
			if (uid !== props.index.uid) return;
			original = res.data.data.settings;
			synonymRows.value = synonymsToRows(original.synonyms);
			settings.value = cloneDeep(Object.fromEntries(EDITABLE.map((key) => [key, original[key]])));
		})
		.catch((err) => {
			isOpen.value = false;
			app.addMessage("error", err.response?.data?.data?.message || "Unable to get index settings");
		});

	// Only used to suggest fields that were added by code
	api.get("indexes/" + uid + "/documents", { params: { limit: 20 } })
		.then((res) => {
			if (uid === props.index.uid) documents.value = res.data.data.documents.results;
		})
		.catch(() => {});
};
watch(isOpen, (value) => value && load());

const setSearchesAll = (value) => {
	settings.value.searchableAttributes = value ? ["*"] : recommendedSearchable(props.options);
};

const move = (i, by) => {
	const list = settings.value.searchableAttributes;
	list.splice(i + by, 0, list.splice(i, 1)[0]);
};

const save = () => {
	const uid = props.index.uid;

	// Only send what changed, because Meilisearch may have to rebuild the whole index
	const changes = {};
	EDITABLE.forEach((key) => {
		if (!isEqual(settings.value[key], original[key])) changes[key] = settings.value[key];
	});

	const synonyms = rowsToSynonyms(synonymRows.value);
	const before = rowsToSynonyms(synonymsToRows(original.synonyms));
	if (!isEqual(synonyms, before)) changes.synonyms = synonyms;

	if (!Object.keys(changes).length) {
		isOpen.value = false;
		return;
	}

	isSaving.value = true;
	api.patch("index/settings", { index: uid, settings: changes }, { timeout: 0 })
		.then((res) => {
			if (res.data.data.completed) app.addMessage("success", `Settings for ${uid} were successfully updated`);
			else app.addMessage("info", "Your changes were sent, but Meilisearch hasn't finished applying them yet");
			isOpen.value = false;
		})
		.catch((err) => app.addMessage("error", err.response?.data?.data?.message || "Unable to update index settings"))
		.finally(() => {
			isSaving.value = false;
		});
};
</script>
