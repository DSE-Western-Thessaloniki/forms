<script setup lang="ts">
import { computed } from "vue";
import PublicLayout from "@/components/PublicLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/pages/index.blade.php (διαγράφηκε).
 */
const props = defineProps<{
    service_name: string;
}>();

const shared = useSharedProps();
const isAuthenticated = computed(
    () => shared.value.cas?.authenticated ?? false,
);
</script>

<template>
    <PublicLayout>
        <div class="jumbotron text-center">
            <h1>Φόρμες {{ props.service_name }}</h1>
            <p>
                Καλωσορίσατε στην εφαρμογή καταχώρησης στοιχείων της
                {{ props.service_name }}.
            </p>
            <p v-if="isAuthenticated">
                <a
                    class="btn btn-primary btn-lg"
                    :href="route('report.index')"
                    role="Button"
                    >Εμφάνιση διαθέσιμων φορμών για συμπλήρωση</a
                >
            </p>
            <p v-else>
                <a
                    class="btn btn-primary btn-lg"
                    :href="route('login')"
                    role="Button"
                    >Σύνδεση</a
                >
            </p>
        </div>
    </PublicLayout>
</template>
