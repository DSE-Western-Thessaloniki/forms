<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/form/edit.blade.php (διαγράφηκε).
 * Τα σφάλματα έρχονται από τα shared props (το Blade διάβαζε τα session errors).
 */
type Option = { id: number; name: string; active?: boolean };

const props = defineProps<{
    form: {
        id: string;
        title: string;
        notes: string;
        multiple: boolean;
        active: boolean;
        /** Ίδιο με το `$form->for_teachers ? 1 : 0` του Blade */
        for_teachers: boolean;
        for_all_teachers: boolean;
        form_fields: App.Models.FormField[];
    };
    schools: Option[];
    categories: Option[];
    /** Ίδιο με το implode(',', ...) του Blade: "1,3,4" */
    school_selected_values: string;
    /** Ίδιο με το implode(',', ...) του Blade: "1,3,4" */
    category_selected_values: string;
    selection_lists: Option[];
    accepted_filetypes: App.Models.AcceptedFiletype[];
}>();

const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <h1 class="text-center">Επεξεργασία φόρμας</h1>
        <div class="container">
            <validation-errors />

            <form
                :action="route('admin.form.update', { form: props.form.id })"
                method="post"
            >
                <input type="hidden" name="_method" value="PUT" />

                <vform-component
                    :parse="true"
                    :parseobj="props.form.form_fields"
                    :parsetitle="props.form.title"
                    :parsenotes="props.form.notes"
                    :schools="props.schools"
                    :categories="props.categories"
                    :school_selected_values="props.school_selected_values"
                    :category_selected_values="props.category_selected_values"
                    :multiple="props.form.multiple"
                    :restricted="props.form.active"
                    :for_teachers="props.form.for_teachers ? 1 : 0"
                    :for_all_teachers="props.form.for_all_teachers"
                    :selection_lists="props.selection_lists"
                    :accepted_filetypes="props.accepted_filetypes"
                >
                </vform-component>

                <div class="form-group row mt-5">
                    <div class="col-2">
                        <a
                            type="button"
                            class="btn btn-danger"
                            :href="
                                route('admin.form.index', { back: true }) +
                                '#form-' +
                                props.form.id
                            "
                        >
                            <i
                                class="fas fa-fw fa-fas fa-long-arrow-alt-left"
                            ></i>
                            Πίσω
                        </a>
                    </div>
                    <div class="col d-flex justify-content-end">
                        <input type="hidden" name="_token" :value="token" />
                        <button class="btn btn-primary" type="submit">
                            Αποθήκευση
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AdminLayout>
</template>
