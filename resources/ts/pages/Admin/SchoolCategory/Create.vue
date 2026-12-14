<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/schoolcategory/create.blade.php
 * (διαγράφηκε). Τα σφάλματα και οι παλιές τιμές έρχονται από τα shared props.
 */
const shared = useSharedProps();

const token = csrfToken();

// Ίδιο με το Auth::user()->isAdministrator() του Blade
const isAdministrator = computed(
    () => shared.value.auth.user?.roles.includes("Administrator") ?? false,
);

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
                        <div class="card-header">Κατηγορίες</div>

                        <div v-if="isAdministrator" class="card-body">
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
                                    route('admin.school.schoolcategory.store')
                                "
                                method="post"
                            >
                                <p>
                                    Στην παρακάτω φόρμα προαιρετικά μπορούν να
                                    εισαχθούν οι κωδικοί των σχολείων που θα
                                    ενταχθούν στη συγκεκριμένη κατηγορία.
                                </p>

                                <div class="form-group row mb-3">
                                    <label
                                        for="name"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Όνομα</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="name"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.name,
                                            }"
                                            name="name"
                                            :value="oldValue('name')"
                                            required
                                            autocomplete="off"
                                            autofocus
                                        />

                                        <field-error field="name" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="schools"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Σχολεία (προαιρετικό)</label
                                    >

                                    <div class="col-md-6">
                                        <textarea
                                            id="schools"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.schools,
                                            }"
                                            name="schools"
                                            :value="oldValue('schools')"
                                            autocomplete="off"
                                            placeholder="Πχ. 1901901,1901902,..."
                                        ></textarea>

                                        <field-error field="schools" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.index',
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
                        <template v-else>Δεν επιτρέπεται η πρόσβαση</template>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
