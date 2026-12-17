<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/accepted_filetype/create.blade.php
 * (διαγράφηκε). Τα σφάλματα και οι παλιές τιμές έρχονται από τα shared props.
 */
const shared = useSharedProps();

const token = csrfToken();

/** Ίδιο με το old() του Blade: η τιμή που έστειλε ο χρήστης πριν το redirect. */
function oldValue(key: string): string {
    const value = shared.value.old[key];

    return value === undefined || value === null ? "" : String(value);
}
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
                                :action="route('admin.accepted_filetype.store')"
                                method="post"
                            >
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
                                            :value="oldValue('description')"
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
                                            :value="oldValue('extension')"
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
