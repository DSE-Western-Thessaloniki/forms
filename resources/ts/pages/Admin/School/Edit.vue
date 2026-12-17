<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/edit.blade.php (διαγράφηκε).
 * Οι τιμές προέρχονται από το μοντέλο (όπως το Blade).
 */
type Category = { id: number; name: string };

const props = defineProps<{
    school: {
        id: number;
        name: string;
        username: string;
        code: string;
        email: string;
        telephone: string;
        active: boolean;
    };
    categories: Category[];
    /** Ίδιο με το $category_string του Blade: "1,3,4" */
    category_string: string;
}>();

const shared = useSharedProps();

const token = csrfToken();

// Ίδιο με το Auth::user()->isAdministrator() του Blade
const isAdministrator = computed(
    () => shared.value.auth.user?.roles.includes("Administrator") ?? false,
);
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-10">
                    <div class="card">
                        <div class="card-header">Σχολεία</div>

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
                                    route('admin.school.update', {
                                        school: props.school.id,
                                    })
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
                                            :value="props.school.name"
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
                                            :value="props.school.username"
                                            required
                                            autocomplete="username"
                                        />

                                        <field-error field="username" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="code"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Κωδικός Σχολικής Μονάδας</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="code"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.code,
                                            }"
                                            name="code"
                                            :value="props.school.code"
                                            required
                                            autocomplete="code"
                                        />

                                        <field-error field="code" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="email"
                                        class="col-md-4 col-form-label text-md-right"
                                        >E-Mail</label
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
                                            :value="props.school.email"
                                            required
                                            autocomplete="email"
                                        />

                                        <field-error field="email" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="telephone"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Τηλέφωνο</label
                                    >

                                    <div class="col-md-6">
                                        <input
                                            id="telephone"
                                            type="text"
                                            class="form-control"
                                            :class="{
                                                'is-invalid':
                                                    shared.errors.telephone,
                                            }"
                                            name="telephone"
                                            :value="props.school.telephone"
                                            required
                                            autocomplete="telephone"
                                        />

                                        <field-error field="telephone" />
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <label
                                        for="category"
                                        class="col-md-4 col-form-label text-md-right"
                                        >Κατηγορία</label
                                    >

                                    <div class="col-md-6">
                                        <pillbox
                                            :options="props.categories"
                                            name="category"
                                            :value="props.category_string"
                                        >
                                        </pillbox>

                                        <field-error field="category" />
                                    </div>
                                </div>

                                <div class="form-group row align-items-center">
                                    <div class="col-md-4 col-form-label"></div>

                                    <div class="col-md-6">
                                        <div class="form-check">
                                            <input
                                                id="active"
                                                type="checkbox"
                                                class="form-check-input"
                                                name="active"
                                                value="1"
                                                :checked="props.school.active"
                                            />
                                            <label
                                                class="form-check-label"
                                                for="active"
                                                >Ενεργός</label
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group row mb-3">
                                    <div class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.school.index')"
                                            >Ακύρωση</a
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
                        <template v-else>Δεν επιτρέπεται η πρόσβαση</template>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
