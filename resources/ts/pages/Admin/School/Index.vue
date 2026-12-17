<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/school/index.blade.php.
 */
type Category = {
    id: number;
    name: string;
};

type School = {
    id: number;
    name: string;
    username: string;
    code: string;
    email: string;
    telephone: string;
    active: boolean;
    categories: Category[];
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    last_page: number;
    from: number | null;
};

const props = defineProps<{
    schools: Paginated<School>;
    filter: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Ίδιος έλεγχος με το Auth::user()->roles->where('name', 'Administrator')
const roles = computed(() => shared.value.auth.user?.roles ?? []);
const isAdministrator = computed(() => roles.value.includes("Administrator"));

// Το pagination::bootstrap-4 δεν τυπώνει τίποτα όταν υπάρχει μία μόνο σελίδα
const hasPages = computed(() => props.schools.last_page > 1);

/**
 * Αναζήτηση με τα κριτήρια (ίδια παράμετρο με το Blade). Διαβάζει την τιμή
 * από το ίδιο το form ώστε να στέλνει ό,τι πληκτρολόγησε ο χρήστης.
 */
function search(event: SubmitEvent): void {
    const data = new FormData(event.currentTarget as HTMLFormElement);

    router.get(
        route("admin.school.index"),
        { filter: String(data.get("filter") ?? "") },
        {
            only: ["schools", "filter", "flash"],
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
            only: ["schools", "filter", "flash"],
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
                        <div class="card-header">Σχολεία</div>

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
                                            :href="route('admin.school.create')"
                                            test-data-id="btn-school-create"
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-plus"
                                            ></i>
                                            Δημιουργία σχολικής μονάδας
                                        </a>
                                        <a
                                            class="btn btn-success"
                                            :href="
                                                route(
                                                    'admin.school.schoolcategory.index',
                                                )
                                            "
                                            test-data-id="btn-school-category-index"
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-list"
                                            ></i>
                                            Διαχείριση κατηγοριών
                                        </a>
                                        <a
                                            class="btn btn-secondary"
                                            :href="
                                                route(
                                                    'admin.school.show_import',
                                                )
                                            "
                                        >
                                            <i
                                                class="fas fa-fw fa-fas fa-file-csv"
                                            ></i>
                                            Εισαγωγή δεδομένων σχολικών μονάδων
                                        </a>
                                    </div>
                                    <form
                                        id="search"
                                        class="form-horizontal"
                                        method="get"
                                        :action="route('admin.school.index')"
                                        @submit.prevent="search"
                                    >
                                        <div class="input-group" role="group">
                                            <input
                                                type="text"
                                                class="form-control"
                                                placeholder="Κριτήρια αναζήτησης..."
                                                name="filter"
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
                                    <template
                                        v-if="props.schools.data.length > 0"
                                    >
                                        <div
                                            v-for="(school, index) in props
                                                .schools.data"
                                            :key="school.id"
                                            class="col-xl-4"
                                        >
                                            <div class="card my-2 shadow">
                                                <div
                                                    class="card-header"
                                                    :class="{
                                                        'bg-danger text-white':
                                                            !school.active,
                                                    }"
                                                >
                                                    <strong
                                                        >{{
                                                            (props.schools
                                                                .from ?? 1) +
                                                            index
                                                        }}. {{ school.name
                                                        }}{{ " " }}</strong
                                                    >
                                                    <em v-if="!school.active"
                                                        >(Ανενεργή)</em
                                                    >
                                                </div>
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div
                                                            class="col-lg-auto d-flex flex-column flex-grow-1"
                                                        >
                                                            <div>
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-user"
                                                                ></i>
                                                                Όνομα χρήστη:
                                                                {{
                                                                    school.username
                                                                }}
                                                            </div>
                                                            <div>
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-school"
                                                                ></i>
                                                                Κωδικός ΥΠΑΙΘ:
                                                                {{
                                                                    school.code
                                                                }}
                                                            </div>
                                                            <div>
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-envelope"
                                                                ></i>
                                                                E-mail:
                                                                {{
                                                                    school.email
                                                                }}
                                                            </div>
                                                            <div>
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-phone-alt"
                                                                ></i>
                                                                Τηλέφωνο:
                                                                {{
                                                                    school.telephone
                                                                }}
                                                            </div>
                                                            <div
                                                                class="flex-grow-1"
                                                            >
                                                                <i
                                                                    class="fas fa-fw fa-fas fa-tags"
                                                                ></i>
                                                                Κατηγορίες:
                                                                <span
                                                                    v-for="category in school.categories"
                                                                    :key="
                                                                        category.id
                                                                    "
                                                                    class="rounded bg-warning p-1"
                                                                    ><i
                                                                        class="fas fa-fw fa-fas fa-tag"
                                                                    ></i>
                                                                    {{
                                                                        category.name
                                                                    }}</span
                                                                >
                                                            </div>
                                                        </div>
                                                        <div
                                                            class="col-lg-auto"
                                                        >
                                                            <a
                                                                v-if="
                                                                    isAdministrator
                                                                "
                                                                :href="
                                                                    route(
                                                                        'admin.school.edit',
                                                                        school.id,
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
                                                                        'admin.school.confirmDelete',
                                                                        school.id,
                                                                    )
                                                                "
                                                                ><i
                                                                    class="fas fa-fw fa-fas fa-trash-alt"
                                                                ></i>
                                                                Διαγραφή</a
                                                            >
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template v-else>
                                        Δεν βρέθηκαν σχολικές μονάδες
                                    </template>
                                </div>
                                <div class="row justify-content-md-center">
                                    <Pagination
                                        :links="props.schools.links"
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
