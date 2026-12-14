<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/school/schoolcategory/index.blade.php.
 * Οι μετρήσεις (ενεργά/ανενεργά σχολεία) προέρχονται από τον controller,
 * αντί για τα @php blocks του Blade.
 */
type School = {
    id: number;
    name: string;
    active: boolean;
};

type SchoolCategory = {
    id: number;
    name: string;
    active_schools_count: number;
    inactive_schools_count: number;
    schools: School[];
};

const props = defineProps<{
    categories: SchoolCategory[];
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();
const token = csrfToken();

/**
 * Διαγραφή με Inertia: ζητά πίσω μόνο τη λίστα και τα μηνύματα, ώστε η σελίδα
 * να ενημερωθεί χωρίς reload. Το form παραμένει κανονικό (ίδιο markup με Blade).
 */
function destroy(category: SchoolCategory): void {
    router.delete(
        route("admin.school.schoolcategory.destroy", category.id),
        {},
        {
            only: ["categories", "flash"],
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
                        <div class="card-header">Κατηγορίες</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container">
                                <div class="btn-toolbar pb-2" role="toolbar">
                                    <div class="btn-group me-2">
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.create',
                                                )
                                            "
                                            test-data-id="btn-school-category-create"
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-plus"
                                            ></i>
                                            Δημιουργία Κατηγορίας
                                        </a>
                                    </div>
                                </div>

                                <div class="card">
                                    <div class="card-header">Κατηγορίες</div>
                                    <div class="card-body">
                                        <ul class="list-group list-group-flush">
                                            <li
                                                v-for="(
                                                    category, index
                                                ) in props.categories"
                                                :key="category.id"
                                                class="list-group-item"
                                            >
                                                <div class="row">
                                                    <div
                                                        class="col-md-2"
                                                        :test-data-id="
                                                            'category-' +
                                                            category.id
                                                        "
                                                    >
                                                        {{ index + 1 }}.
                                                        <a
                                                            :href="
                                                                route(
                                                                    'admin.school.schoolcategory.show',
                                                                    category.id,
                                                                )
                                                            "
                                                            >{{
                                                                category.name
                                                            }}</a
                                                        >{{ " " }}
                                                        <span
                                                            class="badge bg-success"
                                                            >{{
                                                                category.active_schools_count
                                                            }}</span
                                                        >{{ " " }}
                                                        <span
                                                            v-if="
                                                                category.inactive_schools_count >
                                                                0
                                                            "
                                                            class="badge bg-danger"
                                                            >{{
                                                                category.inactive_schools_count
                                                            }}</span
                                                        >
                                                    </div>
                                                    <div class="col-md-8">
                                                        <template
                                                            v-for="school in category.schools"
                                                            :key="school.id"
                                                        >
                                                            <label
                                                                :class="
                                                                    school.active
                                                                        ? 'rounded bg-success m-1 p-1'
                                                                        : 'rounded bg-danger m-1 p-1'
                                                                "
                                                                >{{
                                                                    school.name
                                                                }}</label
                                                            >{{ " " }}
                                                        </template>
                                                    </div>
                                                    <div class="col-md-2">
                                                        <a
                                                            :href="
                                                                route(
                                                                    'admin.school.schoolcategory.edit',
                                                                    category.id,
                                                                )
                                                            "
                                                            class="btn btn-primary m-1"
                                                            >Επεξεργασία</a
                                                        ><br />
                                                        <form
                                                            :action="
                                                                route(
                                                                    'admin.school.schoolcategory.destroy',
                                                                    category.id,
                                                                )
                                                            "
                                                            method="post"
                                                            @submit.prevent="
                                                                destroy(
                                                                    category,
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
                                                                class="btn btn-danger m-1"
                                                                type="submit"
                                                            >
                                                                Διαγραφή
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </li>
                                            <li
                                                v-if="
                                                    props.categories.length ===
                                                    0
                                                "
                                                class="list-group-item"
                                            >
                                                Δεν βρέθηκαν κατηγορίες
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
