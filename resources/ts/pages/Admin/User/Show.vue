<script setup lang="ts">
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";
import { computed } from "vue";

/**
 * Ίδιο markup με το resources/views/admin/user/show.blade.php (διαγράφηκε).
 */
const props = defineProps<{
    user: {
        id: string;
        username: string;
        name: string;
        email: string;
        active: boolean;
        roles: string[];
    };
}>();

const shared = useSharedProps();

// Ίδιο με το Auth::user()->isAdministrator() του Blade (οι ρόλοι μοιράζονται
// από το HandleInertiaRequests middleware) — καθορίζει και το @can('viewAny').
const isAdministrator = computed(
    () => shared.value.auth.user?.roles.includes("Administrator") ?? false,
);

/** Ίδιο με το @php block του Blade που μετατρέπει τον ρόλο σε ελληνική ονομασία. */
function roleLabel(role: string): string {
    if (role === "Administrator") {
        return "Διαχειριστής";
    }
    if (role === "Author") {
        return "Συγγραφέας";
    }
    if (role === "User") {
        return "Χρήστης";
    }

    return "";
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

                            <table class="table table-striped">
                                <tr>
                                    <td>Όνομα χρήστη</td>
                                    <td class="text-center">
                                        {{ props.user.username }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Όνομα</td>
                                    <td class="text-center">
                                        {{ props.user.name }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>E-mail</td>
                                    <td class="text-center">
                                        <pre>{{ props.user.email }}</pre>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Ενεργός</td>
                                    <td class="text-center">
                                        {{ props.user.active ? "Ναι" : "Όχι" }}
                                    </td>
                                </tr>

                                <tr>
                                    <td>Ρόλοι</td>
                                    <td class="text-center">
                                        <ul class="role-list">
                                            <li
                                                v-for="(role, index) in props
                                                    .user.roles"
                                                :key="index"
                                            >
                                                {{ roleLabel(role) }}
                                            </li>
                                        </ul>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="col-2">
                                        <a
                                            class="btn btn-danger"
                                            :href="
                                                isAdministrator
                                                    ? route('admin.user.index')
                                                    : route('admin.index')
                                            "
                                            >Ακύρωση</a
                                        >
                                    </td>
                                    <td class="col d-flex justify-content-end">
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route('admin.user.edit', {
                                                    user: props.user.id,
                                                })
                                            "
                                            >{{ "Επεξεργασία" }}</a
                                        >
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
