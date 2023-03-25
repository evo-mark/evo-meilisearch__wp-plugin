<template>
	<div class="grid grid-cols-2 gap-4">
		<div>
			<h4 class="text-lg font-bold">
				<slot name="title">{{ props.title }}</slot>
			</h4>
			<p class="max-w-prose">
				<slot name="help">{{ props.help }}</slot>
			</p>
		</div>
		<div class="pt-6">
			<slot></slot>
		</div>
	</div>
</template>

<script setup>
const props = defineProps({
	help: {
		type: String,
		default: "",
	},
	title: {
		type: String,
		default: "",
	},
});
</script>
