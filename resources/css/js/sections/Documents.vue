<template>
	<v-dialog v-model="proxyModel" width="90%" scrollable z-index="9999">
		<v-card :title="indexTitle">
			<template #text>
				<VDataTableServer
					:headers="headers"
					:items="documents.results"
					item-value="id"
					:items-length="documents.total"
					:items-per-page="limit"
					:loading="isLoading"
					density="compact"
					@update:options="updateTable"
				>
					<template #item.tags="{ item, value }">
						<div v-if="Array.isArray(item.raw.tags) && item.raw.tags.length" class="text-center">
							<v-chip
								v-for="tag in item.raw.tags"
								size="x-small"
								label
								variant="outlined"
								color="primary"
								>{{ tag }}</v-chip
							>
						</div>
					</template>
					<template #item.thumbnail="{ item }">
						<v-img :src="item.raw.thumbnail" />
					</template>
					<template #item.content="{ item }">
						<p class="line-clamp-2" v-text="item.raw.content" />
					</template>
					<template #item.pl="{ item }">
						<a :href="item.raw.pl" taget="_blank">Link</a>
					</template>
					<template #no-data>
						<td :colspan="headers.length" class="text-center py-8 opacity-60">
							<span> No Documents Available</span>
						</td>
					</template>
				</VDataTableServer>
			</template>
			<template #actions>
				<div class="flex w-full justify-between">
					<v-btn color="info" @click="fetchUpdatedTable(props.currentIndex.uid)">Refresh Documents</v-btn>
					<v-spacer />
					<v-btn color="primary" @click="proxyModel = false">Done</v-btn>
				</div>
			</template>
		</v-card>
	</v-dialog>
</template>

<script setup>
import { computed, watch, ref } from "vue";
import { useApi } from "composables";
import { VDataTableServer } from "vuetify/labs/VDataTable";
import { startCase } from "lodash-es";

const api = useApi();
const emit = defineEmits(["update:modelValue"]);
const props = defineProps({
	modelValue: {
		type: Boolean,
		default: false,
	},
	currentIndex: {
		type: Object,
		default: () => ({}),
	},
});

const proxyModel = computed({
	get: () => props.modelValue,
	set: (v) => emit("update:modelValue", v),
});

let isLoading = ref(false);
let limit = ref(10);
let offset = ref(0);
let documents = ref({});
const indexTitle = computed(() => `Showing documents from ${props.currentIndex.uid}`);

const headers = computed(() =>
	Object.keys(documents.value.results?.[0] || { id: "test", content: "", categories: "" }).map((key) => ({
		key,
		title: startCase(key),
	}))
);

const fetchUpdatedTable = (v) => {
	isLoading.value = true;
	api.get("indexes/" + v + "/documents", {
		params: {
			limit: limit.value,
			offset: offset.value,
		},
	})
		.then((res) => {
			documents.value = res.data.data.documents;
		})
		.finally(() => {
			isLoading.value = false;
		});
};

watch(() => props.currentIndex.uid, fetchUpdatedTable);

const updateTable = ($event) => {
	limit.value = $event.itemsPerPage;
	offset.value = ($event.page - 1) * $event.itemsPerPage;
	fetchUpdatedTable(props.currentIndex.uid);
};
</script>
