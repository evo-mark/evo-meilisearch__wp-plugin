<template>
	<v-card title="Content" class="bg-slate-800">
		<template #text>
			<div class="grid gap-8">
				<Setting title="Custom Fields">
					<template #help>
						<p class="max-w-prose">
							Extra fields to include when indexing. Choose from the list, or type a field's key, such as
							<code>_price</code>. Your visitors may be able to see these values, so don't add anything private.
						</p>
					</template>
					<v-combobox
						v-model="options.custom_fields"
						:items="fields.custom_fields"
						label="Custom Fields"
						density="comfortable"
						variant="solo"
						multiple
						chips
						closable-chips
						:error-messages="options.errors.custom_fields"
					/>
				</Setting>
				<Setting
					title="Taxonomies"
					help="Extra taxonomies to include when indexing. Categories and tags are always included."
				>
					<v-select
						v-model="options.taxonomies"
						:items="taxonomyItems"
						label="Taxonomies"
						density="comfortable"
						variant="solo"
						multiple
						chips
						closable-chips
						:error-messages="options.errors.taxonomies"
					/>
				</Setting>
				<Setting
					title="Hide “noindex” Posts"
					help="Leave out posts that are individually set to be hidden from search engines in Yoast SEO, Rank Math, SEOPress or The SEO Framework. You can also exclude any post from its edit screen."
				>
					<v-switch v-model="options.respect_noindex" label="Hide noindex posts" color="primary" hide-details />
				</Setting>
				<p class="opacity-70">Existing documents are only updated by a sync, so sync your indexes after changing these.</p>
			</div>
		</template>
	</v-card>
</template>

<script setup>
import { computed, ref } from "vue";
import { useApi } from "composables";
import { useAppStore } from "stores";
import Setting from "components/Setting.vue";

defineProps({
	options: {
		type: Object,
		required: true,
	},
});

const app = useAppStore();
let fields = ref({ custom_fields: [], taxonomies: {} });

const taxonomyItems = computed(() =>
	Object.entries(fields.value.taxonomies).map(([value, title]) => ({ value, title: `${title} (${value})` }))
);

useApi()
	.get("fields", { timeout: 0 })
	.then((res) => {
		fields.value = res.data.data;
	})
	.catch(() => app.addMessage("error", "Unable to get your site's custom fields"));
</script>
