<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/accepted_filetype/index.blade.php.
 */
type AcceptedFiletype = {
    id: number | string;
    description: string;
    extension: string;
};

const props = defineProps<{
    accepted_filetypes: AcceptedFiletype[];
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();
const token = csrfToken();

/**
 * Διαγραφή με Inertia: ζητά πίσω μόνο τη λίστα και τα μηνύματα, ώστε η σελίδα
 * να ενημερωθεί χωρίς reload. Το form παραμένει κανονικό (ίδιο markup με Blade).
 */
function destroy(acceptedFiletype: AcceptedFiletype): void {
    router.delete(
        route("admin.accepted_filetype.destroy", acceptedFiletype.id),
        {},
        {
            only: ["accepted_filetypes", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}
</script>

<template>
    <AdminLayout>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            Τύποι αρχείων που γίνονται δεκτοί στις φόρμες
                        </div>
                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container">
                                <a
                                    class="btn btn-primary mb-3"
                                    :href="
                                        route('admin.accepted_filetype.create')
                                    "
                                    ><i class="fas fa-fw fa-fas fa-plus"></i>
                                    Προσθήκη νέας αποδεκτής επέκτασης</a
                                >
                                <table
                                    class="table table-striped table-bordered"
                                >
                                    <thead>
                                        <th>Περιγραφή</th>
                                        <th>Επεκτάσεις</th>
                                        <th>Ενέργειες</th>
                                    </thead>
                                    <tbody>
                                        <tr
                                            v-for="acceptedFiletype in props.accepted_filetypes"
                                            :key="acceptedFiletype.id"
                                        >
                                            <td>
                                                {{
                                                    acceptedFiletype.description
                                                }}
                                            </td>
                                            <td>
                                                {{ acceptedFiletype.extension }}
                                            </td>
                                            <td class="d-flex gap-3">
                                                <a
                                                    class="btn btn-primary"
                                                    :href="
                                                        route(
                                                            'admin.accepted_filetype.edit',
                                                            acceptedFiletype.id,
                                                        )
                                                    "
                                                    ><i
                                                        class="fas fa-fw fa-fas fa-pencil"
                                                    ></i>
                                                    Επεξεργασία</a
                                                >
                                                <form
                                                    :action="
                                                        route(
                                                            'admin.accepted_filetype.destroy',
                                                            acceptedFiletype.id,
                                                        )
                                                    "
                                                    method="post"
                                                    class="float-right"
                                                    @submit.prevent="
                                                        destroy(
                                                            acceptedFiletype,
                                                        )
                                                    "
                                                >
                                                    <input
                                                        type="hidden"
                                                        name="_token"
                                                        :value="token"
                                                    />
                                                    <input
                                                        type="hidden"
                                                        name="_method"
                                                        value="DELETE"
                                                    />
                                                    <button
                                                        class="btn btn-danger"
                                                        type="submit"
                                                    >
                                                        <i
                                                            class="fas fa-fw fa-fas fa-trash-alt"
                                                        ></i>
                                                        Διαγραφή
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
