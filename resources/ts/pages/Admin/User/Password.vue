<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/user/password.blade.php (διαγράφηκε).
 *
 * Σημείωση: η παλιά φόρμα έστελνε POST σε PUT-only διαδρομή (change_password)
 * και έπαιρνε 405 — προϋπάρχον σφάλμα· προστέθηκε το κρυφό _method=PUT ώστε
 * η φόρμα να λειτουργεί (δεν αλλάζει το ορατό markup).
 */
const props = defineProps<{
    user: {
        id: string;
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
                        <div class="card-header">Αλλαγή Κωδικού</div>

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
                                :action="
                                    route('admin.user.change_password', {
                                        user: props.user.id,
                                    })
                                "
                                method="post"
                            >
                                <div class="form-group row mb-3">
                                    <label
                                        for="password"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Νέος κωδικός</label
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
                                        >Επιβεβαίωση νέου κωδικού</label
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
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.user.index')"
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
                                    name="_method"
                                    value="PUT"
                                />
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
