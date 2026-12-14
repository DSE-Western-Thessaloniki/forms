<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/teacher/create.blade.php (διαγράφηκε).
 * Τα σφάλματα και οι παλιές τιμές έρχονται από τα shared props.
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
                        <div class="card-header">Εκπαιδευτικοί</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <validation-errors />

                            <form
                                :action="route('admin.teacher.store')"
                                method="post"
                            >
                                <div class="form-group row mb-3">
                                    <label
                                        for="surname"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Επώνυμο</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="surname"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.surname,
                                            }"
                                            name="surname"
                                            :value="oldValue('surname')"
                                            required
                                            autocomplete="surname"
                                            autofocus
                                        />

                                        <field-error field="surname" />
                                    </div>
                                </div>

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
                                            autocomplete="name"
                                            autofocus
                                        />

                                        <field-error field="name" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="am"
                                        class="col-md-4 col-form-label text-md-right"
                                        >ΑΜ</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="am"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid': shared.errors.am,
                                            }"
                                            name="am"
                                            :value="oldValue('am')"
                                            required
                                            autocomplete="am"
                                        />

                                        <field-error field="am" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="afm"
                                        class="col-md-4 col-form-label text-md-right"
                                        >ΑΦΜ</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="afm"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid': shared.errors.afm,
                                            }"
                                            name="afm"
                                            :value="oldValue('afm')"
                                            required
                                            autocomplete="afm"
                                        />

                                        <field-error field="afm" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.teacher.index')"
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
