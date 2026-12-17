<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/teacher/index.blade.php.
 */
type Teacher = {
    id: number;
    surname: string;
    name: string;
    am: string;
    afm: string;
    active: boolean;
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    last_page: number;
    from: number | null;
};

const props = defineProps<{
    teachers: Paginated<Teacher>;
    filter: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Ίδιος έλεγχος με το Auth::user()->roles->where('name', 'Administrator')
const roles = computed(() => shared.value.auth.user?.roles ?? []);
const isAdministrator = computed(() => roles.value.includes("Administrator"));

// Το pagination::bootstrap-4 δεν τυπώνει τίποτα όταν υπάρχει μία μόνο σελίδα
const hasPages = computed(() => props.teachers.last_page > 1);

/**
 * Αναζήτηση με τα κριτήρια (ίδια παράμετρο με το Blade). Διαβάζει την τιμή
 * από το ίδιο το form ώστε να στέλνει ό,τι πληκτρολόγησε ο χρήστης.
 */
function search(event: SubmitEvent): void {
    const data = new FormData(event.currentTarget as HTMLFormElement);

    router.get(
        route("admin.teacher.index"),
        { teacher_filter: String(data.get("teacher_filter") ?? "") },
        {
            only: ["teachers", "filter", "flash"],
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
            only: ["teachers", "filter", "flash"],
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
                        <div class="card-header">Εκπαιδευτικοί</div>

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
                                    class="btn-toolbar pb-2 justify-content-between"
                                    role="toolbar"
                                >
                                    <div class="btn-group me-2">
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route('admin.teacher.create')
                                            "
                                            test-data-id="btn-teacher-create"
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-plus"
                                            ></i>
                                            Προσθήκη εκπαιδευτικού
                                        </a>
                                        <a
                                            class="btn btn-secondary"
                                            :href="
                                                route(
                                                    'admin.teacher.show_import',
                                                )
                                            "
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-file-csv"
                                            ></i>
                                            Εισαγωγή δεδομένων εκπαιδευτικών
                                        </a>
                                    </div>
                                    <form
                                        id="search"
                                        class="form-horizontal"
                                        method="get"
                                        :action="route('admin.teacher.index')"
                                        @submit.prevent="search"
                                    >
                                        <div class="input-group" role="group">
                                            <input
                                                type="search"
                                                class="form-control"
                                                placeholder="Κριτήρια αναζήτησης..."
                                                name="teacher_filter"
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
                                    <table
                                        class="table table-responsive table-bordered text-center"
                                    >
                                        <thead>
                                            <th>Α/Α</th>
                                            <th>Όνοματεπώνυμο</th>
                                            <th>ΑΜ</th>
                                            <th>ΑΦΜ</th>
                                            <th>Ενέργειες</th>
                                        </thead>
                                        <tbody>
                                            <template
                                                v-if="
                                                    props.teachers.data.length >
                                                    0
                                                "
                                            >
                                                <tr
                                                    v-for="(
                                                        teacher, index
                                                    ) in props.teachers.data"
                                                    :key="teacher.id"
                                                    :class="
                                                        teacher.active
                                                            ? ''
                                                            : 'table-danger'
                                                    "
                                                >
                                                    <td class="align-middle">
                                                        {{
                                                            (props.teachers
                                                                .from ?? 1) +
                                                            index
                                                        }}.
                                                    </td>
                                                    <td class="align-middle">
                                                        {{
                                                            teacher.surname +
                                                            " " +
                                                            teacher.name
                                                        }}
                                                        <em
                                                            v-if="
                                                                !teacher.active
                                                            "
                                                            >(Ανενεργός)</em
                                                        >
                                                    </td>
                                                    <td class="align-middle">
                                                        {{ teacher.am }}
                                                    </td>
                                                    <td class="align-middle">
                                                        {{ teacher.afm }}
                                                    </td>
                                                    <td class="align-middle">
                                                        <div class="d-flex">
                                                            <a
                                                                v-if="
                                                                    isAdministrator
                                                                "
                                                                :href="
                                                                    route(
                                                                        'admin.teacher.edit',
                                                                        teacher.id,
                                                                    )
                                                                "
                                                                class="btn btn-primary m-1"
                                                                ><i
                                                                    class="fas fa-fw fa-fas fa-edit"
                                                                ></i>
                                                                Επεξεργασία</a
                                                            ><br />
                                                            <a
                                                                v-if="
                                                                    isAdministrator
                                                                "
                                                                class="btn btn-danger m-1"
                                                                :href="
                                                                    route(
                                                                        'admin.teacher.confirmDelete',
                                                                        teacher.id,
                                                                    )
                                                                "
                                                                ><i
                                                                    class="fas fa-fw fa-fas fa-trash-alt"
                                                                ></i>
                                                                Διαγραφή</a
                                                            >
                                                        </div>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr v-else>
                                                <td colspan="5">
                                                    Δεν βρέθηκαν εκπαιδευτικοί
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="row justify-content-md-center">
                                    <Pagination
                                        :links="props.teachers.links"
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
