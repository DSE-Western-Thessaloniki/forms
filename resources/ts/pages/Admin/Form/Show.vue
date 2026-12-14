<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken } from "@/shared";
import { route } from "ziggy-js";

const token = csrfToken();

/**
 * Ίδιο markup με το resources/views/admin/form/show.blade.php (διαγράφηκε).
 * Το περιεχόμενο των σημειώσεων έρχεται ήδη ως HTML από τον ελεγχτή
 * (ίδιο markdown με το Blade) και εμφανίζεται με v-html.
 */
const props = defineProps<{
    form: {
        id: string;
        title: string;
        notes: string;
        /** Ίδιο με το {!! $notes_html !!} του Blade */
        notes_html: string;
        created_at: string;
        form_fields: App.Models.FormField[];
    };
}>();
</script>

<template>
    <AdminLayout>
        <div class="btn-group">
            <a
                type="button"
                class="btn btn-secondary"
                :href="
                    route('admin.form.index', { back: true }) +
                    '#form-' +
                    props.form.id
                "
            >
                <i class="fas fa-fw fa-fas fa-long-arrow-alt-left"></i>
                Πίσω
            </a>
            <a
                :href="route('admin.form.edit', { form: props.form.id })"
                class="btn btn-primary"
                ><i class="fas fa-fw fa-fas fa-edit"></i> Επεξεργασία</a
            >
            <button class="btn btn-danger" type="submit" form="delete">
                <i class="fas fa-fw fa-fas fa-trash-alt"></i> Διαγραφή
            </button>
            <a
                :href="route('admin.form.data', { form: props.form.id })"
                class="btn btn-success"
                ><i class="fas fa-fw fa-fas fa-table"></i> Δεδομένα</a
            >
        </div>
        <h1>{{ props.form.title }}</h1>
        <h3 v-html="props.form.notes_html"></h3>
        <hr />
        <div class="card">
            <div class="card-header">Προεπισκόπιση</div>
            <div class="card-body">
                <field-group
                    v-for="field in props.form.form_fields"
                    :key="field.id"
                    :field="field"
                    data=""
                    :disabled="false"
                    :errors="[]"
                    route=""
                    accept=""
                    old=""
                    :old_valid="false"
                ></field-group>
            </div>
        </div>
        <small>Δημιουργήθηκε στις {{ props.form.created_at }}</small>
        <hr />

        <!-- The following lines are needed to be able to delete a form -->
        <form
            :action="route('admin.form.destroy', { form: props.form.id })"
            id="delete"
            method="post"
            class="float-right"
        >
            <input type="hidden" name="_method" value="DELETE" />
            <input type="hidden" name="_token" :value="token" />
        </form>
    </AdminLayout>
</template>
