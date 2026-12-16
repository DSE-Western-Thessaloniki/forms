<script setup lang="ts">
import { computed } from "vue";
import PublicLayout from "@/components/PublicLayout.vue";
import VForm from "@/components/frontend/form/VForm.vue";
import { csrfToken, useSharedProps } from "@/shared";

/**
 * Ίδιο με το resources/views/report/edit.blade.php (διαγράφηκε).
 *
 * Η φόρμα υποβάλλεται ως φυσική αίτηση (όπως πριν) και τα σφάλματα/τιμές
 * επιστρέφουν στην ίδια σελίδα από τα shared props ($errors / old του Blade).
 * Τα σφάλματα περνούν στο VForm ως JSON string, όπως τα περνούσε το Blade.
 */
const props = defineProps<{
    form: {
        id: string;
        title: string;
        notes: string;
        /** Ίδιο με το {!! $notes_html !!} του Blade */
        notes_html: string;
        multiple: boolean;
        form_fields: Array<App.Models.FormField & { accepted?: string }>;
    };
    /** Αριθμός εγγραφής (0 για μονές φόρμες και για την πρώτη εγγραφή) */
    record: number;
    /** Σύνολο εγγραφών (ίδιο με το $total_records του Blade) */
    total_records: number;
    /** Ίδιο με το $action του Blade: αποθήκευση ή αποθήκευση+εξοδος */
    action: string;
    /** Τα αποθηκευμένα δεδομένα ανά πεδίο (ίδιο με το $data_dict) */
    form_data: Record<string, string | null>;
    /** Ίδιο με το acting_as του Blade */
    acting_as: string;
}>();

const shared = useSharedProps();
const token = csrfToken();

// Ίδιο με το json_encode($errors->getBag('default')) του Blade
const errors = computed(() => JSON.stringify(shared.value.errors));

// Ίδιο με το json_encode(old()) του Blade
const old = computed(
    () => shared.value.old as Record<string, string | undefined>,
);
</script>

<template>
    <PublicLayout>
        <div
            v-if="shared.flash.status"
            class="alert alert-success"
            role="alert"
        >
            {{ shared.flash.status }}
        </div>

        <v-form
            :action="props.action"
            :form="props.form"
            :record="props.record"
            :total_records="props.total_records"
            :form_data="props.form_data"
            :acting_as="props.acting_as"
            :save="true"
            method="put"
            :old="old"
            :errors="errors"
        >
            <template #description>
                <span v-html="props.form.notes_html"></span>
            </template>
            <template #csrf_token>
                <input type="hidden" name="_token" :value="token" />
            </template>
        </v-form>
    </PublicLayout>
</template>
