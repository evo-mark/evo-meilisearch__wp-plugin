<template>
	<v-card title="API Keys" class="bg-slate-800 key-list">
		<template #text>
			<div class="grid grid-cols-2">
				<div>
					<p class="max-w-prose">
						To see the available API keys for your Meilisearch server, enter your master key in the text box
						opposite and click "View API keys". Your master key will not be saved.
					</p>
				</div>
				<div class="flex flex-col items-end">
					<v-text-field
						v-model="masterKey"
						class="w-full"
						label="Master Key"
						density="comfortable"
						variant="solo"
						:error="masterKeyError"
					/>
					<v-btn color="primary" @click="fetchApiKeys">View API Keys</v-btn>
					<v-expand-transition>
						<div v-if="keyResults.length" class="w-full">
							<v-list lines="two" class="my-4">
								<v-list-subheader>API Keys</v-list-subheader>
								<v-list-item v-for="key in keyResults" :title="key.name" :subtitle="key.description">
									<template #append>
										<v-dialog width="500px" height="500px" :scrim="false">
											<template v-slot:activator="{ props }">
												<v-btn v-bind="props" :icon="mdiInformation" variant="text"></v-btn>
											</template>
											<v-card class="bg-zinc-700" :title="key.name">
												<template #text>
													<v-divider />
													<v-table class="bg-transparent text-xs" density="comfortable">
														<tbody>
															<tr>
																<td class="font-bold" width="auto">Description:</td>
																<td class="">
																	{{ key.description }}
																</td>
															</tr>
															<tr>
																<td class="font-bold">UID:</td>
																<td class="">{{ key.uid }}</td>
															</tr>
															<tr>
																<td class="font-bold">Expires:</td>
																<td class="">
																	{{ key.expiresAt || "N/A" }}
																</td>
															</tr>
															<tr>
																<td class="font-bold">Created:</td>
																<td class="">
																	{{ mediumDateTime(key.createdAt) }}
																</td>
															</tr>
															<tr>
																<td class="font-bold">Indexes:</td>
																<td class="">
																	{{ key.indexes }}
																</td>
															</tr>
															<tr>
																<td class="font-bold">Actions:</td>
																<td class="">
																	{{ key.actions }}
																</td>
															</tr>
														</tbody>
													</v-table>
												</template>
											</v-card>
										</v-dialog>
										<v-btn
											color="secondary"
											:icon="mdiContentCopy"
											variant="text"
											@click="copyKey(key)"
										></v-btn>
									</template>
								</v-list-item>
							</v-list>
							<div class="flex justify-end">
								<v-btn color="primary" variant="text" @click="hideKeyResults">Done</v-btn>
							</div>
						</div>
					</v-expand-transition>
				</div>
				<div>
					<h4 class="text-lg font-bold">Admin API Key</h4>
					<p class="max-w-prose">
						This is the API key that will be used for updating and deleting indexes and documents from your
						Meilisearch server. It will not be sent to the frontend.
					</p>
				</div>
				<div class="pt-6">
					<v-text-field
						v-model="options.admin_key"
						class="w-full"
						label="Admin API Key"
						density="comfortable"
						variant="solo"
						:error-messages="options.errors.admin_key"
					/>
				</div>
				<div>
					<h4 class="text-lg font-bold">Site API Key</h4>
					<p class="max-w-prose">
						API key used by your site's frontend. This <span class="font-bold">WILL</span> be exposed to the
						public, so make sure it doesn't have any access besides searching.
					</p>
				</div>
				<div class="pt-6">
					<v-text-field
						v-model="options.site_key"
						class="w-full"
						label="Site API Key"
						density="comfortable"
						variant="solo"
						:error="options.errors.site_key"
					/>
				</div>
			</div>
		</template>
	</v-card>
</template>

<script setup>
import { ref } from "vue";
import { useMeilisearch } from "composables";
import { useClipboard } from "@vueuse/core";
import { useAppStore } from "stores";
import { mediumDateTime } from "helpers";
import { mdiContentCopy, mdiInformation } from "@mdi/js";

const props = defineProps({
	options: {
		type: Object,
		required: true,
	},
});

const app = useAppStore();
const mei = useMeilisearch();

const { copy } = useClipboard({ legacy: true });

/* *********************************************
 * Keys Table
 * ******************************************* */
let masterKey = ref("");
let masterKeyError = ref(null);
let keyResults = ref([]);

const fetchApiKeys = () => {
	mei.get(`https://${props.options.host}/keys`, {
		headers: {
			Authorization: "Bearer " + masterKey.value,
		},
	})
		.then((res) => {
			keyResults.value = res.data.results;
		})
		.catch(() => {
			keyResults.value = [];
			app.addMessage("error", `Unable to get keys from your Meilisearch server`);
		});
};

const copyKey = (key) => {
	copy(key.key);
	app.addMessage("success", `API key for ${key.name} was copied to your clipboard`);
};

const hideKeyResults = () => {
	keyResults.value = [];
	masterKey.value = "";
};
</script>
