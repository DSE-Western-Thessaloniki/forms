<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import AdminLayout from "@/components/AdminLayout.vue";
import Pagination, { type PaginationLink } from "@/components/Pagination.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/user/index.blade.php.
 */
type Role = {
    id: number;
    name: string;
};

type UserItem = {
    id: number;
    username: string;
    name: string;
    email: string;
    active: boolean;
    roles: Role[];
};

type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    last_page: number;
};

const props = defineProps<{
    users: Paginated<UserItem>;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Ίδιος έλεγχος με το @if (Auth::user()->isAdministrator())
const roles = computed(() => shared.value.auth.user?.roles ?? []);
const isAdministrator = computed(() => roles.value.includes("Administrator"));

// Το pagination::bootstrap-4 δεν τυπώνει τίποτα όταν υπάρχει μία μόνο σελίδα
const hasPages = computed(() => props.users.last_page > 1);

/** Ίδιος έλεγχος με το $user->roles->where('name', ...)->count(). */
function hasRole(user: UserItem, name: string): boolean {
    return user.roles.some((role) => role.name === name);
}

/**
 * Μετάβαση σε άλλη σελίδα με partial reload: ζητά μόνο τη λίστα και τα
 * μηνύματα, χωρίς να ξαναφορτώνει τα κοινά props.
 */
function goToPage(url: string): void {
    router.get(
        url,
        {},
        {
            only: ["users", "flash"],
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
                        <div class="card-header">Χρήστες</div>

                        <template v-if="isAdministrator">
                            <div class="card-body">
                                <div
                                    v-if="shared.flash.status"
                                    class="alert alert-success"
                                    role="alert"
                                >
                                    {{ shared.flash.status }}
                                </div>

                                <div class="btn-toolbar pb-2" role="toolbar">
                                    <div class="btn-group me-2">
                                        <a
                                            class="btn btn-primary"
                                            :href="route('admin.user.create')"
                                        >
                                            <i
                                                class="fas fa-fw fa-plus-circle"
                                            ></i>
                                            Νέος χρήστης
                                        </a>
                                    </div>
                                </div>

                                <div class="row justify-content-md-center">
                                    <template
                                        v-if="props.users.data.length > 0"
                                    >
                                        <div
                                            v-for="user in props.users.data"
                                            :key="user.id"
                                            class="col-xl-4"
                                        >
                                            <div class="card my-2 shadow">
                                                <div
                                                    class="card-header"
                                                    :class="{
                                                        'bg-danger text-white':
                                                            !user.active,
                                                    }"
                                                >
                                                    <a
                                                        :href="
                                                            route(
                                                                'admin.user.show',
                                                                user.id,
                                                            )
                                                        "
                                                        >{{ user.username
                                                        }}{{ " " }}</a
                                                    >
                                                    <em v-if="!user.active"
                                                        >(Ανενεργός)</em
                                                    >
                                                </div>
                                                <div class="card-body">
                                                    <ul
                                                        class="list-group list-group-flush"
                                                    >
                                                        <li
                                                            class="list-group-item"
                                                        >
                                                            <div class="row">
                                                                <div
                                                                    class="col-2"
                                                                >
                                                                    <span
                                                                        v-if="
                                                                            hasRole(
                                                                                user,
                                                                                'Administrator',
                                                                            )
                                                                        "
                                                                        class="text-dark h1"
                                                                        ><i
                                                                            class="fas fa-fw fa-fas fa-user-ninja"
                                                                        ></i
                                                                    ></span>
                                                                    <span
                                                                        v-else-if="
                                                                            hasRole(
                                                                                user,
                                                                                'Author',
                                                                            )
                                                                        "
                                                                        class="text-danger h1"
                                                                        ><i
                                                                            class="fas fa-fw fa-fas fa-user-edit"
                                                                        ></i
                                                                    ></span>
                                                                    <span
                                                                        v-else
                                                                        class="text-success h1"
                                                                        ><i
                                                                            class="fas fa-fw fa-fas fa-user"
                                                                        ></i
                                                                    ></span>
                                                                </div>
                                                                <div
                                                                    class="col-10"
                                                                >
                                                                    <div>
                                                                        Όνομα:
                                                                        {{
                                                                            user.name
                                                                        }}
                                                                    </div>
                                                                    <div>
                                                                        E-mail:
                                                                        {{
                                                                            user.email
                                                                        }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </li>
                                                        <li
                                                            class="list-group-item"
                                                        >
                                                            <div
                                                                class="row justify-content-md-center"
                                                            >
                                                                <a
                                                                    :href="
                                                                        route(
                                                                            'admin.user.edit',
                                                                            user.id,
                                                                        )
                                                                    "
                                                                    class="btn btn-primary m-1 w-auto"
                                                                    ><i
                                                                        class="fas fa-fw fa-fas fa-edit"
                                                                    ></i>
                                                                    Επεξεργασία</a
                                                                >
                                                                <a
                                                                    :href="
                                                                        route(
                                                                            'admin.user.password',
                                                                            user.id,
                                                                        )
                                                                    "
                                                                    class="btn btn-success m-1 w-auto"
                                                                    ><i
                                                                        class="fas fa-fw fa-fas fa-key"
                                                                    ></i>
                                                                    Αλλαγή
                                                                    κωδικού</a
                                                                >
                                                                <a
                                                                    class="btn btn-danger m-1 w-auto"
                                                                    :href="
                                                                        route(
                                                                            'admin.user.confirmDelete',
                                                                            user.id,
                                                                        )
                                                                    "
                                                                    ><i
                                                                        class="fas fa-fw fa-fas fa-trash-alt"
                                                                    ></i>
                                                                    Διαγραφή</a
                                                                >
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                    <template v-else>
                                        Δεν υπάρχουν διαθέσιμοι χρήστες
                                    </template>
                                    <Pagination
                                        :links="props.users.links"
                                        :has-pages="hasPages"
                                        @navigate="goToPage"
                                    />
                                </div>
                            </div>
                        </template>
                        <template v-else> Δεν επιτρέπεται η πρόσβαση </template>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
