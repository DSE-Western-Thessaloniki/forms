<script setup lang="ts">
import PublicLayout from "@/components/PublicLayout.vue";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/pages/deny_access.blade.php (διαγράφηκε).
 */
</script>

<template>
    <PublicLayout>
        <div class="jumbotron text-center bg-warning">
            <h1>Σφάλμα</h1>
            <p>
                Δεν έχετε πρόσβαση στο σύστημα με αυτόν τον λογαριασμό.
                Παρακαλούμε πατήστε παρακάτω για αποσύνδεση.
            </p>
            <a :href="route('logout')" class="btn btn-primary">Αποσύνδεση</a>
        </div>
    </PublicLayout>
</template>
