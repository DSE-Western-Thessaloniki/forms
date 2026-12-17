<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/user/edit.blade.php (διαγράφηκε).
 * Οι τιμές προέρχονται από το μοντέλο (όπως το Blade) και όχι από το old().
 */
const props = defineProps<{
    user: {
        id: string;
        name: string;
        username: string;
        email: string;
        active: boolean;
        password_reset: boolean;
    };
    roles: string[];
}>();

const shared = useSharedProps();

const token = csrfToken();

// Ίδιο με το Auth::user()->isAdministrator() του Blade (οι ρόλοι μοιράζονται
// από το HandleInertiaRequests middleware).
const isAdministrator = computed(
    () => shared.value.auth.user?.roles.includes("Administrator") ?? false,
);

/**
 * Ίδιο με το @checked(old('...', $user->...)) του Blade: προτιμά την παλιά
 * τιμή αν υπάρχει, αλλιώς χρησιμοποιεί την τιμή του μοντέλου.
 */
function checked(key: string, fallback: unknown): boolean {
    const value = shared.value.old[key];

    return value === undefined ? Boolean(fallback) : Boolean(value);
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
                                :action="
                                    route('admin.user.update', props.user.id)
                                "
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
                                            :value="props.user.name"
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
                                            :value="props.user.username"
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
                                        >Διεύθυνση E-Mail</label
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
                                            :value="props.user.email"
                                            required
                                            autocomplete="email"
                                        />

                                        <field-error field="email" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-md-4"></div>
                                    <div class="col-md-6 offset-sm-1">
                                        <div class="form-check">
                                            <input
                                                type="checkbox"
                                                class="form-check-input"
                                                name="active"
                                                id="active"
                                                value="1"
                                                :checked="
                                                    checked(
                                                        'active',
                                                        props.user.active,
                                                    )
                                                "
                                                :disabled="
                                                    isAdministrator
                                                        ? null
                                                        : true
                                                "
                                            />
                                            <label
                                                for="active"
                                                class="form-check-label"
                                                >Ενεργός</label
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-md-4"></div>
                                    <div class="col-md-6 offset-sm-1">
                                        <div class="form-check">
                                            <input
                                                id="password-reset"
                                                type="checkbox"
                                                class="form-check-input"
                                                name="password_reset"
                                                value="1"
                                                :checked="
                                                    checked(
                                                        'password_reset',
                                                        props.user
                                                            .password_reset,
                                                    )
                                                "
                                            />
                                            <label
                                                for="password-reset"
                                                class="form-check-label"
                                                >Αλλαγή του κωδικού μετά την
                                                πρώτη είσοδο</label
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="form-group row mb-3 justify-content-center"
                                >
                                    <div class="col-10">
                                        <rolecomponent
                                            :current_roles="
                                                JSON.stringify(props.roles)
                                            "
                                            :disabled="
                                                isAdministrator
                                                    ? ''
                                                    : 'disabled'
                                            "
                                        >
                                        </rolecomponent>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="
                                                isAdministrator
                                                    ? route('admin.user.index')
                                                    : route('admin.index')
                                            "
                                            >Άκυρο</a
                                        >
                                    </div>
                                    <div class="col d-flex justify-content-end">
                                        <input
                                            type="hidden"
                                            name="_method"
                                            value="PUT"
                                        />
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
