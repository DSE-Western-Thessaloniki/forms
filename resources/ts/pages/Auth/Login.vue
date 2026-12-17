<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/components/AdminLayout.vue";
import FieldError from "@/components/FieldError.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/auth/login.blade.php (διαγράφηκε).
 *
 * Το κέιμενο είναι το μεταφρασμένο από το lang/el.json (το Blade χρησιμοποιούσε
 * __('Login') κ.λπ. με locale el), όπως και στα υπόλοιπα Vue pages.
 * Η φόρμα υποβάλλεται ως φυσική αίτηση (όπως πριν) και τα σφάλματα/τιμές
 * επιστρέφουν στην ίδια σελίδα από τα shared props.
 */
const shared = useSharedProps();
const errors = computed(() => shared.value.errors);
const old = computed(
    () => shared.value.old as Record<string, string | undefined>,
);
const token = csrfToken();
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">Είσοδος</div>

                        <div class="card-body">
                            <form method="POST" :action="route('admin.login')">
                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="token"
                                />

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
                                                    errors.username?.length,
                                            }"
                                            name="username"
                                            :value="old.username ?? ''"
                                            required
                                            autocomplete="username"
                                            autofocus
                                        />

                                        <field-error field="username" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="password"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Κωδικός πρόσβασης</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="password"
                                            type="password"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    errors.password?.length,
                                            }"
                                            name="password"
                                            required
                                            autocomplete="current-password"
                                        />

                                        <field-error field="password" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-md-6 offset-md-4">
                                        <div class="form-check">
                                            <input
                                                class="form-check-input"
                                                type="checkbox"
                                                name="remember"
                                                id="remember"
                                                :checked="
                                                    old.remember !== undefined
                                                "
                                            />

                                            <label
                                                class="form-check-label"
                                                for="remember"
                                            >
                                                Μείνετε συνδεμένοι
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-0">
                                    <div class="col-md-8 offset-md-4">
                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                        >
                                            Είσοδος
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
