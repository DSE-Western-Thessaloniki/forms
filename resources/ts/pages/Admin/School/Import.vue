<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/school/import.blade.php (διαγράφηκε).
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
                        <div class="card-header">Σχολεία</div>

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
                                                σχολείων
                                            </div>
                                            <div class="card-body">
                                                Το αρχείο για εισαγωγή πρέπει να
                                                είναι ένα csv αρχείο σε
                                                κωδικοποίηση UTF8 και το οποίο
                                                θα έχει έναν πίνακα με τις
                                                στήλες του να περιέχουν τα
                                                παρακάτω δεδομένα:
                                                <ul>
                                                    <li>Όνομα σχολείου</li>
                                                    <li>Όνομα χρήστη</li>
                                                    <li>Κωδικός ΥΠΑΙΘ</li>
                                                    <li>e-mail</li>
                                                    <li>Τηλέφωνο</li>
                                                    <li>Κατηγορία σχολείου</li>
                                                </ul>
                                                Μπορούμε σε δεύτερο χρόνο από το
                                                ίδιο σημείο να κάνουμε ενημέρωση
                                                των στοιχείων των σχολικών
                                                μονάδων. Αυτό που θα πρέπει να
                                                προσέξουμε είναι ο κωδικός του
                                                σχολείου να είναι ο ίδιος με
                                                αυτόν που είναι ήδη
                                                καταχωρημένος. Στην περίπτωση
                                                που το σχολείο υπάρχει ήδη, η
                                                στήλη "Κατηγορία σχολείου" δεν
                                                λαμβάνεται υπόψη. Αν θέλουμε να
                                                προσθέσουμε μαζικά σχολεία σε
                                                μια κατηγορία αυτό θα πρέπει να
                                                γίνει από τη
                                                <a
                                                    class="link-dark"
                                                    :href="
                                                        route(
                                                            'admin.school.schoolcategory.index',
                                                        )
                                                    "
                                                    >"Διαχείριση κατηγοριών"</a
                                                >.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row mt-2">
                                    <div class="col-12">
                                        <form
                                            enctype="multipart/form-data"
                                            :action="
                                                route('admin.school.import')
                                            "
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
                                                                'admin.school.index',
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
