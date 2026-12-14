<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/accepted_filetype/edit.blade.php
 * (διαγράφηκε). Οι τιμές προέρχονται από το μοντέλο (όπως το Blade — το
 * παλιό template δεν χρησιμοποιούσε old() εδώ) και όχι από το old().
 */
const props = defineProps<{
    accepted_filetype: {
        id: number;
        description: string;
        extension: string;
    };
}>();

const shared = useSharedProps();

const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header">
                            Τύποι αρχείων που γίνονται δεκτοί στις φόρμες
                        </div>

                        <div class="card-body">
                            <p>
                                Σημείωση: Οι τύποι που θα προσθέσετε
                                σιγουρευτείτε ότι γίνονται δεκτοί από τον
                                διακομιστή ιστού που χρησιμοποιείτε καθώς μπορεί
                                να υπάρχει απαγόρευση για συγκεκριμένους τύπους
                                αρχείων. Στο πλαίσιο των επεκτάσεων μπορείτε να
                                προσθέσετε παραπάνω από μια επέκταση χωρίζοντάς
                                τες με κόμμα πχ. .jpg,.png,.wav
                            </p>

                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <validation-errors />

                            <form
                                :action="
                                    route('admin.accepted_filetype.update', {
                                        accepted_filetype:
                                            props.accepted_filetype.id,
                                    })
                                "
                                method="post"
                            >
                                <input
                                    type="hidden"
                                    name="_method"
                                    value="PUT"
                                />

                                <div class="form-group row mb-3">
                                    <label
                                        for="description"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Περιγραφή</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="description"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.description,
                                            }"
                                            name="description"
                                            :value="
                                                props.accepted_filetype
                                                    .description
                                            "
                                            required
                                            autocomplete="description"
                                            autofocus
                                        />

                                        <field-error field="description" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="extension"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Επεκτάσεις</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="extension"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.extension,
                                            }"
                                            name="extension"
                                            :value="
                                                props.accepted_filetype
                                                    .extension
                                            "
                                            required
                                            autocomplete="extension"
                                            autofocus
                                        />

                                        <field-error field="extension" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="
                                                route(
                                                    'admin.accepted_filetype.index',
                                                )
                                            "
                                            >Ακύρωση</a
                                        >
                                    </div>
                                    <div class="col d-flex justify-content-end">
                                        <button
                                            class="btn btn-primary"
                                            type="submit"
                                        >
                                            Αποθήκευση
                                        </button>
                                    </div>
                                </div>

                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="token"
                                />
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
