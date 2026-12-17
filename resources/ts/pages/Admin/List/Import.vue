<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/list/import.blade.php (διαγράφηκε).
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
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">Λίστες</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <validation-errors />

                            <div class="container">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="card text-white bg-info">
                                            <div class="card-header">
                                                Οδηγίες για εισαγωγή αρχείου
                                                λίστας
                                            </div>
                                            <div class="card-body">
                                                Το αρχείο για εισαγωγή πρέπει να
                                                είναι ένα csv αρχείο σε
                                                κωδικοποίηση UTF8 και το οποίο
                                                θα έχει έναν πίνακα με μία
                                                μοναδική στήλη με τα δεδομένα.
                                                Το κελί στην πρώτη γραμμή και
                                                πρώτη στήλη θα χρησιμοποιηθεί ως
                                                όνομα της λίστας. Στην περίπτωση
                                                που το αρχείο έχει παραπάνω από
                                                μία στήλες αυτές θα πρέπει να
                                                είναι οριοθετημένες με τον
                                                χαρακτήρα του ελληνικού
                                                ερωτηματικού (;) και οι
                                                υπόλοιπες στήλες δεν λαμβάνονται
                                                υπόψη.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <form
                                            enctype="multipart/form-data"
                                            :action="route('admin.list.import')"
                                            method="post"
                                        >
                                            <input
                                                type="hidden"
                                                name="_method"
                                                value="put"
                                            />

                                            <div class="form-group row mb-3">
                                                <label
                                                    for="csvfile"
                                                    class="col-md-auto col-form-label text-md-right"
                                                    >Αρχείο για εισαγωγή</label
                                                >

                                                <div class="col-md">
                                                    <input
                                                        accept=".csv,text/csv"
                                                        id="csvfile"
                                                        type="file"
                                                        class="form-control"
                                                        :class="{
                                                            'is-invalid':
                                                                shared.errors
                                                                    .csvfile,
                                                        }"
                                                        name="csvfile"
                                                        :value="
                                                            oldValue('csvfile')
                                                        "
                                                        required
                                                        autocomplete="csvfile"
                                                        autofocus
                                                    />

                                                    <field-error
                                                        field="csvfile"
                                                    />
                                                </div>
                                            </div>

                                            <div class="form-group row mb-3">
                                                <div class="col-2">
                                                    <a
                                                        class="btn btn-danger"
                                                        :href="
                                                            route(
                                                                'admin.list.index',
                                                            )
                                                        "
                                                        >Ακύρωση</a
                                                    >
                                                </div>
                                                <div
                                                    class="col d-flex justify-content-end"
                                                >
                                                    <button
                                                        class="btn btn-primary"
                                                        type="submit"
                                                    >
                                                        Εισαγωγή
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
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
