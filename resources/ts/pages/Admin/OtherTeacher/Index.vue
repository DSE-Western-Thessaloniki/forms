<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/other_teacher/index.blade.php.
 */
type OtherTeacher = {
    id: number;
    employeenumber: string;
    name: string;
    email: string;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    last_page: number;
    from: number | null;
};

const props = defineProps<{
    other_teachers: Paginated<OtherTeacher>;
    filter: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Το pagination::bootstrap-4 δεν τυπώνει τίποτα όταν υπάρχει μία μόνο σελίδα
const hasPages = computed(() => props.other_teachers.last_page > 1);

/**
 * Αναζήτηση με τα κριτήρια (ίδια παράμετρο με το Blade). Διαβάζει την τιμή
 * από το ίδιο το form ώστε να στέλνει ό,τι πληκτρολόγησε ο χρήστης.
 */
function search(event: SubmitEvent): void {
    const data = new FormData(event.currentTarget as HTMLFormElement);

    router.get(
        route("admin.other_teacher.index"),
        {
            other_teacher_filter: String(
                data.get("other_teacher_filter") ?? "",
            ),
        },
        {
            only: ["other_teachers", "filter", "flash"],
            preserveState: true,
            preserveScroll: true,
        },
    );
}

/**
 * Μετάβαση σε άλλη σελίδα με partial reload: ζητά μόνο τη λίστα, το φίλτρο
 * και τα μηνύματα, χωρίς να ξαναφορτώνει τα κοινά props.
 */
function goToPage(url: string): void {
    router.get(
        url,
        {},
        {
            only: ["other_teachers", "filter", "flash"],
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
                            Εκπαιδευτικοί εκτός Διεύθυνσης
                        </div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container-fluid">
                                <div
                                    class="btn-toolbar pb-2 justify-content-end"
                                    role="toolbar"
                                >
                                    <form
                                        id="search"
                                        class="form-horizontal"
                                        method="get"
                                        :action="
                                            route('admin.other_teacher.index')
                                        "
                                        @submit.prevent="search"
                                    >
                                        <div class="input-group" role="group">
                                            <input
                                                type="search"
                                                class="form-control"
                                                placeholder="Κριτήρια αναζήτησης..."
                                                name="other_teacher_filter"
                                                :value="props.filter"
                                            />
                                            <button
                                                type="submit"
                                                class="btn btn-primary ms-2"
                                                form="search"
                                            >
                                                Αναζήτηση
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                <div class="row justify-content-md-center">
                                    <p class="text-danger">
                                        <strong
                                            >Τα στοιχεία του παρακάτω πίνακα
                                            συμπληρώνονται και ενημερώνονται
                                            αυτόματα κατά τη σύνδεση των
                                            εκπαιδευτικών σύμφωνα με τα στοιχεία
                                            που είναι καταχωρημένα στο
                                            Πανελλήνιο Σχολικό Δίκτυο.</strong
                                        >
                                    </p>
                                    <table
                                        class="table table-responsive table-bordered text-center"
                                    >
                                        <thead>
                                            <th>Α/Α</th>
                                            <th>ΑΜ/ΑΦΜ</th>
                                            <th>Όνοματεπώνυμο</th>
                                            <th>E-mail</th>
                                        </thead>
                                        <tbody>
                                            <template
                                                v-if="
                                                    props.other_teachers.data
                                                        .length > 0
                                                "
                                            >
                                                <tr
                                                    v-for="(
                                                        otherTeacher, index
                                                    ) in props.other_teachers
                                                        .data"
                                                    :key="otherTeacher.id"
                                                >
                                                    <td class="align-middle">
                                                        {{
                                                            (props
                                                                .other_teachers
                                                                .from ?? 1) +
                                                            index
                                                        }}.
                                                    </td>
                                                    <td class="align-middle">
                                                        {{
                                                            otherTeacher.employeenumber
                                                        }}
                                                    </td>
                                                    <td class="align-middle">
                                                        {{ otherTeacher.name }}
                                                    </td>
                                                    <td class="align-middle">
                                                        {{ otherTeacher.email }}
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr v-else>
                                                <td colspan="4">
                                                    Δεν βρέθηκαν εκπαιδευτικοί
                                                    εκτός Διεύθυνσης
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="row justify-content-md-center">
                                    <Pagination
                                        :links="props.other_teachers.links"
                                        :has-pages="hasPages"
                                        @navigate="goToPage"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
