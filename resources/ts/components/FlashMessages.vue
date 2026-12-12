<script setup lang="ts">
import { computed } from "vue";
import { useSharedProps } from "@/shared";

// Ίδιο περιεχόμενο με το inc/messages.blade.php
const shared = useSharedProps();
const flash = computed(() => shared.value.flash);
</script>

<template>
    <div v-if="flash.success" class="alert alert-success h4">
        <i class="fas fa-fw fa-fas fa-check"></i> {{ flash.success }}
    </div>

    <div v-if="flash.error" class="alert alert-danger">
        <i class="fas fa-fw fa-fas fa-xmark"></i> {{ flash.error }}
    </div>
</template>
