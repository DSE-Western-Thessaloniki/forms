<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/school/show.blade.php (διαγράφηκε).
 */
const props = defineProps<{
    school: {
        id: number;
        username: string;
        name: string;
        code: string;
        email: string;
        telephone: string;
        active: boolean;
        categories: { id: number; name: string }[];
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

                            <table class="table table-striped">
                                <tr>
                                    <td>Όνομα χρήστη</td>
                                    <td class="text-center">
                                        {{ props.school.username }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Όνομα</td>
                                    <td class="text-center">
                                        {{ props.school.name }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Κωδικός</td>
                                    <td class="text-center">
                                        {{ props.school.code }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>E-mail</td>
                                    <td class="text-center">
                                        <pre>{{ props.school.email }}</pre>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Τηλέφωνο</td>
                                    <td class="text-center">
                                        <pre>{{ props.school.telephone }}</pre>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Ενεργός</td>
                                    <td class="text-center">
                                        {{
                                            props.school.active ? "Ναι" : "Όχι"
                                        }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Κατηγορίες</td>
                                    <td class="text-center">
                                        <ul>
                                            <li
                                                v-for="category in props.school
                                                    .categories"
                                                :key="category.id"
                                            >
                                                {{ category.name }}
                                            </li>
                                        </ul>
                                    </td>
                                </tr>

                                <tr>
                                    <td class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="route('admin.school.index')"
                                            >Επιστροφή</a
                                        >
                                    </td>
                                    <td class="col d-flex justify-content-end">
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route('admin.school.edit', {
                                                    school: props.school.id,
                                                })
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
