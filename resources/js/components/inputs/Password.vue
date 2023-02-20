<template>
	<v-text-field :append-inner-icon="icon"></v-text-field>
</template>

<script setup>
import { mdiEye, mdiEyeOff } from "@mdi/js";
import { computed, ref } from "vue";

let show = ref(false);
const icon = computed(() => (show.value ? mdiEyeOff : mdiEye));
</script>
