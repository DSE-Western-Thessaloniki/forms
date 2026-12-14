<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/form/create.blade.php (διαγράφηκε).
 */
type Option = { id: number; name: string };

const props = defineProps<{
    schools: Option[];
    categories: Option[];
    selection_lists: Option[];
    accepted_filetypes: App.Models.AcceptedFiletype[];
}>();

const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <h1 class="text-center">Δημιουργίας φόρμας</h1>
        <form :action="route('admin.form.store')" method="post">
            <vform-component
                :schools="props.schools"
                :categories="props.categories"
                :selection_lists="props.selection_lists"
                :accepted_filetypes="props.accepted_filetypes"
            >
            </vform-component>

            <div class="form-group row mt-5">
                <div class="col-2">
                    <a
                        class="btn btn-danger"
                        :href="route('admin.form.index')"
                        test-data-id="btn-cancel"
                        >Ακύρωση</a
                    >
                </div>
                <div class="col-md-10 d-flex justify-content-end">
                    <button
                        class="btn btn-primary"
                        type="submit"
                        test-data-id="btn-save"
                    >
                        Αποθήκευση
                    </button>
                </div>
            </div>
            <input type="hidden" name="_token" :value="token" />
        </form>
    </AdminLayout>
</template>
