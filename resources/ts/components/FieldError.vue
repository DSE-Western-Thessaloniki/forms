<script setup lang="ts">
import { computed } from "vue";
import { useSharedProps } from "@/shared";

/**
 * Ίδιο με το @error('...') του Blade: εμφανίζει το πρώτο μήνυμα σφάλματος
 * του συγκεκριμένου πεδίου ως invalid-feedback.
 */
const props = defineProps<{
    field: string;
}>();

const shared = useSharedProps();

const message = computed(() => shared.value.errors[props.field]?.[0]);
</script>

<template>
    <span v-if="message" class="invalid-feedback" role="alert">
        <strong>{{ message }}</strong>
    </span>
</template>
