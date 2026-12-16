<script setup lang="ts">
import { computed } from "vue";
import PublicLayout from "@/components/PublicLayout.vue";
import FieldError from "@/components/FieldError.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο με το resources/views/pages/setup.blade.php (διαγράφηκε).
 *
 * Η φόρμα υποβάλλεται ως φυσική αίτηση (όπως πριν) και τα σφάλματα/τιμές
 * επιστρέφουν στην ίδια σελίδα από τα shared props ($errors / old του Blade).
 */
const props = defineProps<{
    service_name: string;
}>();

const shared = useSharedProps();
const errors = computed(() => shared.value.errors);
const old = computed(
    () => shared.value.old as Record<string, string | undefined>,
);
const token = csrfToken();
</script>

<template>
    <PublicLayout>
        <div class="jumbotron text-center">
            <h1>Φόρμες {{ props.service_name }}</h1>
            <p>
                Καλωσορίσατε στην εφαρμογή καταχώρησης στοιχείων της
                {{ props.service_name }}.
            </p>
        </div>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            Ρύθμιση διαχειριστή συστήματος
                        </div>

                        <div class="card-body">
                            <form method="POST" :action="route('setup')">
                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="token"
                                />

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
                                                    errors.name?.length,
                                            }"
                                            name="name"
                                            :value="old.name ?? ''"
                                            required
                                            autocomplete="name"
                                            autofocus
                                        />

                                        <field-error field="name" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="email"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Διεύθυνση e-mail</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="email"
                                            type="email"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    errors.email?.length,
                                            }"
                                            name="email"
                                            :value="old.email ?? ''"
                                            required
                                            autocomplete="email"
                                        />

                                        <field-error field="email" />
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
                                                    errors.username?.length,
                                            }"
                                            name="username"
                                            :value="old.username ?? ''"
                                            required
                                            autocomplete="username"
                                        />

                                        <field-error field="username" />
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
                                                    errors.password?.length,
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

                                <div class="form-group row mb-0">
                                    <div class="col-md-6 offset-md-4">
                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                        >
                                            Αποθήκευση
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
