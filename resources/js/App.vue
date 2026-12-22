<template>
	<v-app class="bg-slate-900 text-white" theme="dark">
		<v-toolbar class="bg-slate-900 px-4">
			<Meilisearch />
			<template #append>
				<div class="w-96">
					<v-text-field
						v-model="options.host"
						label="Meilisearch URL"
						prefix="https://"
						density="compact"
						variant="solo"
						hide-details
					/>
				</div>
			</template>
		</v-toolbar>
		<v-main>
			<div class="container mx-auto">
				<SectionStatus ref="status" class="my-8" />
				<SectionApiKeys :options="options" />
				<SectionIndexes
					:options="options"
					:initial-options="optionsDefaults"
					class="my-8"
					@clean-props="onCleanProps"
				/>
				<SectionFields :options="options" class="my-8" />
			</div>
			<Snackbar />
		</v-main>
	</v-app>
</template>

<script setup>
import Meilisearch from "./logos/Meilisearch.vue";
import { reactive, watch, ref } from "vue";
import { isEqual, debounce, cloneDeep, reduce, isPlainObject, isEmpty, omit } from "lodash-es";
import { useApi } from "composables";
import { useAppStore } from "stores";
import Snackbar from "components/Snackbar.vue";
import { SectionApiKeys, SectionFields, SectionIndexes, SectionStatus } from "sections";

const options = reactive({
	errors: {},
});
let optionsDefaults = reactive({});
let optionsLoading = ref(true);
const status = ref(null);
const api = useApi();
const app = useAppStore();

api.get("options", {
	params: {
		fields: ["host", "admin_key", "site_key", "indexable_types", "index_prefix", "custom_fields", "taxonomies", "respect_noindex"],
	},
})
	.then((res) => {
		Object.entries(res.data.data.options).forEach(([key, value]) => {
			// WordPress stores booleans as text
			if (key === "respect_noindex") value = Boolean(Number(value));
			options[key] = optionsDefaults[key] = value;
		});
	})
	.finally(() => {
		optionsLoading.value = false;
	});

const getDifferences = function (obj1, obj2) {
	return reduce(
		obj1,
		function (result, value, key) {
			if (isPlainObject(value)) {
				result[key] = getDifferences(value, obj2[key]);
			} else if (!isEqual(value, obj2[key])) {
				result[key] = value;
			}
			return result;
		},
		{}
	);
};

// Collects every change made since the last save, so none are lost when the save is debounced
let pendingChanges = {};

const updateOptions = debounce(() => {
	const changes = pendingChanges;
	pendingChanges = {};

	api.patch("options", changes)
		.then(() => {
			options.errors = {};
			// The connection and the selected indexes may have changed
			status.value?.fetchStatus();
		})
		.catch((err) => {
			const errors = err.response?.data?.data?.params;
			options.errors = errors || {};
			if (!errors) app.addMessage("error", "Unable to save your changes");
		});
}, 500);

watch(
	() => cloneDeep(omit(options, "errors")),
	(newValue, oldValue) => {
		if (optionsLoading.value === true) return;

		const difference = getDifferences(newValue, oldValue);
		if (isEmpty(difference)) return;

		Object.assign(pendingChanges, difference);
		updateOptions();
	}
);

const onCleanProps = () => {
	Object.entries(options).forEach(([key, value]) => {
		optionsDefaults[key] = value;
	});
};
</script>
