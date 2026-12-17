<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/create.blade.php (διαγράφηκε).
 * Τα σφάλματα και οι παλιές τιμές έρχονται από τα shared props.
 */
type Category = { id: number; name: string };

const props = defineProps<{
    categories: Category[];
}>();

const shared = useSharedProps();

const token = csrfToken();

// Ίδιο με το @if (count($categories) == 0) του Blade
const hasCategories = computed(() => props.categories.length > 0);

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
                        <div class="card-header">Σχολεία</div>

                        <div class="card-body">
                            <template v-if="!hasCategories">
                                <p>
                                    Πρέπει πρώτα να δημιουργηθούν κατηγορίες
                                    σχολικών μονάδων.
                                </p>
                                <div class="btn-toolbar pb-2" role="toolbar">
                                    <div class="btn-group me-2">
                                        <a
                                            class="btn btn-success"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.index',
                                                )
                                            "
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-list"
                                            ></i>
                                            Διαχείριση κατηγοριών
                                        </a>
                                    </div>
                                </div>
                            </template>

                            <template v-else>
                                <div
                                    v-if="shared.flash.status"
                                    class="alert alert-success"
                                    role="alert"
                                >
                                    {{ shared.flash.status }}
                                </div>

                                <validation-errors />

                                <form
                                    :action="route('admin.school.store')"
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
                                                :value="oldValue('code')"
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
                                                :value="oldValue('email')"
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
                                                :value="oldValue('telephone')"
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
                                                :value="oldValue('category')"
                                                test-data-id="select-category"
                                            >
                                            </pillbox>

                                            <field-error field="category" />
                                        </div>
                                    </div>

                                    <div class="form-group row mb-3">
                                        <div class="col-2">
                                            <a
                                                class="btn btn-danger"
                                                :href="
                                                    route('admin.school.index')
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
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
