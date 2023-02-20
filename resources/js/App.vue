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
				<SectionApiKeys :options="options" />
				<SectionIndexes
					:options="options"
					:initial-options="optionsDefaults"
					class="my-8"
					@clean-props="onCleanProps"
				/>
			</div>
			<Snackbar />
		</v-main>
	</v-app>
</template>

<script setup>
import Meilisearch from "./logos/Meilisearch.vue";
import { reactive, watch, ref } from "vue";
import { isEqual, debounce, cloneDeep, reduce, isPlainObject } from "lodash-es";
import { useApi } from "composables";
import Snackbar from "components/Snackbar.vue";
import { SectionApiKeys, SectionIndexes } from "sections";

const options = reactive({
	errors: {},
});
let optionsDefaults = reactive({});
let optionsLoading = ref(true);
const api = useApi();

api.get("options", {
	params: {
		fields: ["host", "admin_key", "site_key", "indexable_types", "index_prefix"],
	},
})
	.then((res) => {
		Object.entries(res.data.data.options).forEach(([key, value]) => {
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

const updateOptions = debounce((difference) => {
	api.patch("options", difference).catch((err) => {
		const errors = err.response?.data?.data?.params;
		if (Object.keys(errors)) {
			Object.keys(options).forEach((key) => {
				if (key === "errors") return;
				options.errors[key] = errors[key] ? errors[key] : null;
			});
		}
	});
}, 500);

watch(
	() => cloneDeep(options),
	(newValue, oldValue) => {
		if (optionsLoading.value === true) return;

		const difference = getDifferences(newValue, oldValue);
		updateOptions(difference);
	}
);

const onCleanProps = () => {
	Object.entries(options).forEach(([key, value]) => {
		optionsDefaults[key] = value;
	});
};
</script>
