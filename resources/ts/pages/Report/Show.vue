<script setup lang="ts">
import { computed } from "vue";
import PublicLayout from "@/components/PublicLayout.vue";
import ValidationErrors from "@/components/ValidationErrors.vue";
import FieldGroup from "@/components/frontend/form/FieldGroup.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/report/show.blade.php (διαγράφηκε).
 *
 * Η σελίδα είναι μόνο για προβολή: τα πεδία απενεργοποιούνται και η
 * μετάβαση ανάμεσα στις εγγραφές γίνεται με φυσικά GET forms (formaction),
 * όπως πριν.
 */
const props = defineProps<{
    form: {
        id: string;
        title: string;
        notes_html: string;
        multiple: boolean;
        form_fields: App.Models.FormField[];
    };
    /** Ίδιο με τη σειρά του Blade: σχολείο, εκπαιδευτικός, εκτός διεύθυνσης */
    acting_as: string;
    /** Αριθμός εγγραφής (απουσιάζει στη σελίδα της πρώτης εγγραφής) */
    record?: number;
    /** Μεγαλύτερος αριθμός εγγραφής για τον συνδεδεμένο */
    total_records: number;
}>();

const shared = useSharedProps();

// Ίδιο με το @php block του Blade: μόνο οι πολλαπλές φόρμες έχουν αρίθμηση
const record = computed(() => (props.form.multiple ? (props.record ?? 0) : 0));

// Ίδιο με το @if ($record > $total_records) του Blade
const hasRecord = computed(() => record.value <= props.total_records);

// Όλα τα διαθέσιμα νούμερα εγγραφών (0..total_records)
const recordNumbers = computed(() =>
    Array.from({ length: props.total_records + 1 }, (_, index) => index),
);

const errors = computed(() => shared.value.errors);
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
        <validation-errors />
        <br />
        <a :href="route('report.index')" class="btn btn-secondary" role="button"
            >Πίσω</a
        >
        <form action="javascript:void(0);">
            <h1>{{ props.form.title }}</h1>
            <h3 v-html="props.form.notes_html"></h3>
            <hr />
            <div class="card">
                <div class="card-header">
                    Συμπληρωμένη φόρμα -
                    <span class="h5 fw-bold">{{ props.acting_as }}</span>
                </div>
                <div class="card-body">
                    <template v-if="!hasRecord">
                        Δεν υπάρχει η εγγραφή
                    </template>

                    <template v-else>
                        <FieldGroup
                            v-for="field in props.form.form_fields"
                            :key="field.id"
                            :field="field"
                            :disabled="false"
                            :errors="errors['f' + field.id] ?? []"
                        ></FieldGroup>

                        <!-- Αν επιτρέπονται πολλαπλές εγγραφές -->
                        <nav v-if="props.form.multiple">
                            <ul class="pagination justify-content-center">
                                <li
                                    class="page-item"
                                    :class="record > 0 ? '' : 'disabled'"
                                >
                                    <button
                                        class="page-link"
                                        type="submit"
                                        :formaction="
                                            route('report.show.record', [
                                                props.form.id,
                                                record > 0 ? record - 1 : 0,
                                            ])
                                        "
                                        formmethod="get"
                                        :tabindex="record > 0 ? -1 : undefined"
                                        :aria-disabled="
                                            record > 0 ? true : undefined
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-chevron-left"
                                        ></i>
                                    </button>
                                </li>
                                <li
                                    v-for="number in recordNumbers"
                                    :key="number"
                                    class="page-item"
                                    :class="number == record ? 'active' : ''"
                                >
                                    <button
                                        v-if="number == record"
                                        type="button"
                                        class="page-link"
                                    >
                                        {{ number + 1 }}
                                    </button>
                                    <button
                                        v-else
                                        class="page-link"
                                        type="submit"
                                        :formaction="
                                            route('report.show.record', [
                                                props.form.id,
                                                number,
                                            ])
                                        "
                                        formmethod="get"
                                    >
                                        {{ number + 1 }}
                                    </button>
                                </li>
                                <li
                                    class="page-item"
                                    :class="
                                        record < props.total_records
                                            ? ''
                                            : 'disabled'
                                    "
                                >
                                    <button
                                        class="page-link"
                                        type="submit"
                                        :formaction="
                                            route('report.show.record', [
                                                props.form.id,
                                                record < props.total_records
                                                    ? record + 1
                                                    : props.total_records,
                                            ])
                                        "
                                        formmethod="get"
                                        :tabindex="
                                            record >= props.total_records
                                                ? -1
                                                : undefined
                                        "
                                        :aria-disabled="
                                            record >= props.total_records
                                                ? true
                                                : undefined
                                        "
                                    >
                                        <i
                                            class="fas fa-fw fa-fas fa-chevron-right"
                                        ></i>
                                    </button>
                                </li>
                            </ul>
                        </nav>
                        <hr />
                    </template>
                </div>
            </div>
            <hr />
            <a
                :href="route('report.edit', props.form.id)"
                class="btn btn-primary"
                >Επεξεργασία</a
            >
        </form>
    </PublicLayout>
</template>
