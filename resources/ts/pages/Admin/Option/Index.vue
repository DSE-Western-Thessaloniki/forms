<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/components/AdminLayout.vue";
import { csrfToken, useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/admin/option/index.blade.php.
 */
const props = defineProps<{
    allow_teacher_login: boolean;
    allow_all_teachers: boolean;
    php_max_filesize: string;
}>();

// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Ίδιος έλεγχος με το @if (Auth::user()->roles->where('name', 'Administrator')->count())
const roles = computed(() => shared.value.auth.user?.roles ?? []);
const isAdministrator = computed(() => roles.value.includes("Administrator"));
</script>

<template>
    <AdminLayout>
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">Επιλογές</div>
                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="container">
                                <template v-if="isAdministrator">
                                    <h3>Γενικές ρυθμίσεις</h3>
                                    <form
                                        :action="route('admin.options.store')"
                                        method="post"
                                    >
                                        <div class="form-check">
                                            <input
                                                id="allow_teacher_login"
                                                :checked="
                                                    props.allow_teacher_login
                                                "
                                                type="checkbox"
                                                class="form-check-input"
                                                name="allow_teacher_login"
                                                value="1"
                                            />
                                            <label for="allow_teacher_login"
                                                >Ενεργοποίηση σύνδεσης
                                                εκπαιδευτικών</label
                                            >
                                        </div>
                                        <div class="form-check">
                                            <input
                                                id="allow_all_teachers"
                                                :checked="
                                                    props.allow_all_teachers
                                                "
                                                type="checkbox"
                                                class="form-check-input"
                                                name="allow_all_teachers"
                                                value="1"
                                            />
                                            <label for="allow_all_teachers"
                                                >Ενεργοποίηση σύνδεσης
                                                εκπαιδευτικών από όλες τις
                                                Διευθύνσεις</label
                                            >
                                        </div>
                                        <button
                                            class="btn btn-primary mt-3"
                                            type="submit"
                                        >
                                            Αποθήκευση
                                        </button>
                                        <input
                                            type="hidden"
                                            name="_token"
                                            :value="csrfToken()"
                                        />
                                    </form>
                                    <hr />
                                    <h3>
                                        Τύποι αρχείων που γίνονται δεκτοί στις
                                        φόρμες
                                    </h3>
                                    <a
                                        class="btn btn-primary"
                                        :href="
                                            route(
                                                'admin.accepted_filetype.index',
                                            )
                                        "
                                        >Ρυθμίσεις τύπων αρχείων φορμών</a
                                    >
                                    <hr />
                                    <h3>
                                        PHP μεταβλητές που επηρεάζουν το μέγιστο
                                        μέγεθος ανεβάσματος αρχείων
                                    </h3>
                                    <ul>
                                        <li>
                                            upload_max_filesize:
                                            {{ props.php_max_filesize }}
                                        </li>
                                        <li>
                                            post_max_size:
                                            {{ props.php_max_filesize }}
                                        </li>
                                    </ul>
                                    Από τις παραπάνω μεταβλητές χρησιμοποιείται
                                    η μικρότερη τιμή ως το μέγιστο μέγεθος
                                    αρχείου που μπορεί να ανέβει στη πλατφόρμα.
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
