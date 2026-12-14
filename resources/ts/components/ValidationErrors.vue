<script setup lang="ts">
import { computed } from "vue";
import { useSharedProps } from "@/shared";

/**
 * Ίδιο markup με το block σφαλμάτων των Blade forms:
 *
 *     @if ($errors->any())
 *         <div class="alert alert-danger">
 *             <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
 *         </div><br />
 *     @endif
 *
 * Τα σφάλματα έρχονται από το HandleInertiaRequests middleware (όπως το
 * $errors του Blade) και είναι πάντα παρόντα, άδεια όταν δεν υπάρχουν.
 */
const shared = useSharedProps();

const messages = computed(() => Object.values(shared.value.errors).flat());
</script>

<template>
    <div v-if="messages.length > 0" class="alert alert-danger">
        <ul>
            <li v-for="(error, index) in messages" :key="index">
                {{ error }}
            </li>
        </ul>
    </div>
    <br v-if="messages.length > 0" />
</template>
