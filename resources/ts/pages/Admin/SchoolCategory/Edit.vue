<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/schoolcategory/edit.blade.php
 * (διαγράφηκε). Οι τιμές προέρχονται από το μοντέλο (όπως το Blade).
 */
const props = defineProps<{
    schoolcategory: {
        id: number;
        name: string;
    };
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
                                    route(
                                        'admin.school.schoolcategory.update',
                                        {
                                            schoolcategory:
                                                props.schoolcategory.id,
                                        },
                                    )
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
                                            :value="props.schoolcategory.name"
                                            required
                                            autocomplete="name"
                                            autofocus
                                        />

                                        <field-error field="name" />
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
