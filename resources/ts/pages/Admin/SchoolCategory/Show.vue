<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/schoolcategory/show.blade.php
 * (διαγράφηκε).
 */
const props = defineProps<{
    schoolcategory: {
        id: number;
        name: string;
        schools: { id: number; name: string }[];
    };
}>();

const shared = useSharedProps();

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

                            <table class="table table-striped">
                                <tr>
                                    <td>Όνομα</td>
                                    <td class="text-center">
                                        {{ props.schoolcategory.name }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Id</td>
                                    <td class="text-center">
                                        {{ props.schoolcategory.id }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Σχολικές μονάδες</td>
                                    <td class="text-center">
                                        <ul>
                                            <template
                                                v-for="school in props
                                                    .schoolcategory.schools"
                                                :key="school.id"
                                                >{{
                                                    school.name + " "
                                                }}</template
                                            >
                                        </ul>
                                    </td>
                                </tr>

                                <tr>
                                    <td class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.index',
                                                )
                                            "
                                            >Επιστροφή</a
                                        >
                                    </td>
                                    <td class="col d-flex justify-content-end">
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.edit',
                                                    {
                                                        schoolcategory:
                                                            props.schoolcategory
                                                                .id,
                                                    },
                                                )
                                            "
                                            >Επεξεργασία</a
                                        >
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <template v-else>Δεν επιτρέπεται η πρόσβαση</template>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
