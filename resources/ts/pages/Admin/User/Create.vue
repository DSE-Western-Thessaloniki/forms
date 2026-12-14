<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/user/create.blade.php (διαγράφηκε).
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
                        <div class="card-header">Χρήστες</div>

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
                                :action="route('admin.user.store')"
                                method="post"
                            >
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
                                        for="username"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Όνομα χρήστη</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="username"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.username,
                                            }"
                                            name="username"
                                            :value="oldValue('username')"
                                            required
                                            autocomplete="username"
                                        />

                                        <field-error field="username" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="email"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Διέυθυνση E-Mail</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="email"
                                            type="email"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.email,
                                            }"
                                            name="email"
                                            :value="oldValue('email')"
                                            required
                                            autocomplete="email"
                                        />

                                        <field-error field="email" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="password"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Κωδικός</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="password"
                                            type="password"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.password,
                                            }"
                                            name="password"
                                            required
                                            autocomplete="new-password"
                                        />

                                        <field-error field="password" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="password-confirm"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Επιβεβαίωση κωδικού</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="password-confirm"
                                            type="password"
                                            class="form-control"
                                            name="password_confirmation"
                                            required
                                            autocomplete="new-password"
                                        />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="password-reset"
                                        class="col-md-4 form-check-label text-md-right"
                                        >Αλλαγή του κωδικού μετά την πρώτη
                                        είσοδο</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="password-reset"
                                            type="checkbox"
                                            class="form-check-input"
                                            name="password_reset"
                                            value="1"
                                            checked
                                        />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.user.index')"
                                            >Άκυρο</a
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
