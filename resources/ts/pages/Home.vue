<script setup lang="ts">
import { computed } from "vue";
import AdminLayout from "@/components/AdminLayout.vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

/**
 * Ίδιο markup με το resources/views/home.blade.php.
 */
// Κοινά props (μηνύματα flash από το HandleInertiaRequests middleware)
const shared = useSharedProps();

// Ίδιος έλεγχος με το @if (Auth::user()->isAdministrator())
const roles = computed(() => shared.value.auth.user?.roles ?? []);
const isAdministrator = computed(() => roles.value.includes("Administrator"));
</script>

<template>
    <AdminLayout>
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-header">Πίνακας ελέγχου</div>

                        <div class="card-body">
                            <div
                                v-if="shared.flash.status"
                                class="alert alert-success"
                                role="alert"
                            >
                                {{ shared.flash.status }}
                            </div>

                            <div class="row control-panel">
                                <a
                                    class="btn btn-light col-md-4"
                                    :href="route('admin.form.index')"
                                >
                                    <div class="card">
                                        <div class="row no-gutters">
                                            <div class="col-md-4">
                                                <h1 class="display-3 pt-3">
                                                    <i
                                                        class="fas fa-fw fa-fas fa-file-medical-alt"
                                                    ></i>
                                                </h1>
                                            </div>
                                            <div class="col-md-8">
                                                <div class="card-body">
                                                    <h5 class="card-title">
                                                        Φόρμες
                                                    </h5>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>

                                <template v-if="isAdministrator">
                                    <a
                                        class="btn btn-light col-md-4"
                                        :href="route('admin.school.index')"
                                    >
                                        <div class="card">
                                            <div class="row no-gutters">
                                                <div class="col-md-4">
                                                    <h1 class="display-3 pt-3">
                                                        <i
                                                            class="fas fa-fw fa-fas fa-school"
                                                        ></i>
                                                    </h1>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="card-body">
                                                        <h5 class="card-title">
                                                            Σχολεία
                                                        </h5>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>

                                    <a
                                        class="btn btn-light col-md-4"
                                        :href="route('admin.user.index')"
                                    >
                                        <div class="card">
                                            <div class="row no-gutters">
                                                <div class="col-md-4">
                                                    <h1 class="display-3 pt-3">
                                                        <i
                                                            class="fas fa-fw fa-fas fa-users"
                                                        ></i>
                                                    </h1>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="card-body">
                                                        <h5 class="card-title">
                                                            Χρήστες
                                                        </h5>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
