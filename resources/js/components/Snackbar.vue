<template>
	<v-snackbar
		v-model="app.snackbar.show"
		:color="app.snackbar.type"
		location="bottom"
		position="fixed"
		variant="elevated"
	>
		{{ app.snackbar.message }}
	</v-snackbar>
</template>

<script setup>
import { useAppStore } from "stores";

const app = useAppStore();
</script>
