<script setup lang="ts">
import { computed } from "vue";
import { useSharedProps } from "@/shared";
import { route } from "ziggy-js";

const shared = useSharedProps();
const user = computed(() => shared.value.auth.user);
const roles = computed(() => user.value?.roles ?? []);

const isAuthenticated = computed(() => user.value !== null);

// Ίδιοι έλεγχοι ρόλων με το inc/admin/navbar.blade.php
const canSeeLists = computed(
    () =>
        roles.value.includes("Administrator") || roles.value.includes("Author"),
);
const isAdmin = computed(() => roles.value.includes("Administrator"));

// Το CSRF token υπάρχει ήδη στο root template, όπως το περνούσε το @csrf
const csrfToken =
    document
        .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
        ?.getAttribute("content") ?? "";
</script>

<template>
    <nav class="navbar navbar-expand-md navbar-dark navbar-laravel bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" :href="route('home')">
                {{ shared.appName }}
            </a>
            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-target="#navbarSupportedContent"
                aria-controls="navbarSupportedContent"
                aria-expanded="false"
                aria-label="Εναλλαγή πλοήγησης"
            >
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <!-- Left Side Of Navbar -->
                <ul class="navbar-nav me-auto">
                    <template v-if="isAuthenticated">
                        <li class="nav-item">
                            <a
                                class="nav-link"
                                :class="{
                                    active: route().current('admin.form.*'),
                                }"
                                :href="route('admin.form.index')"
                                test-data-id="nav-item-forms"
                            >
                                Φόρμες
                            </a>
                        </li>
                        <li class="nav-item">
                            <a
                                class="nav-link"
                                :class="{
                                    active: route().current('admin.school.*'),
                                }"
                                :href="route('admin.school.index')"
                                test-data-id="nav-item-schools"
                            >
                                Σχολεία
                            </a>
                        </li>
                        <li v-if="canSeeLists" class="nav-item">
                            <a
                                class="nav-link"
                                :class="{
                                    active: route().current('admin.list.*'),
                                }"
                                :href="route('admin.list.index')"
                                test-data-id="nav-item-lists"
                            >
                                Λίστες
                            </a>
                        </li>
                        <template v-if="isAdmin">
                            <li class="nav-item">
                                <a
                                    class="nav-link"
                                    :class="{
                                        active: route().current('admin.user.*'),
                                    }"
                                    :href="route('admin.user.index')"
                                    test-data-id="nav-item-users"
                                >
                                    Χρήστες
                                </a>
                            </li>
                            <li class="nav-item">
                                <a
                                    class="nav-link"
                                    :class="{
                                        active: route().current(
                                            'admin.teacher.*',
                                        ),
                                    }"
                                    :href="route('admin.teacher.index')"
                                    test-data-id="nav-item-teachers"
                                >
                                    Εκπαιδευτικοί Διεύθυνσης
                                </a>
                            </li>
                            <li class="nav-item">
                                <a
                                    class="nav-link"
                                    :class="{
                                        active: route().current(
                                            'admin.other_teacher.*',
                                        ),
                                    }"
                                    :href="route('admin.other_teacher.index')"
                                    test-data-id="nav-item-other_teachers"
                                >
                                    Εκπαιδευτικοί εκτός Διεύθυνσης
                                </a>
                            </li>
                            <li class="nav-item">
                                <a
                                    class="nav-link"
                                    :class="{
                                        active: route().current(
                                            'admin.options.*',
                                        ),
                                    }"
                                    :href="route('admin.options.index')"
                                    test-data-id="nav-item-options"
                                >
                                    Επιλογές
                                </a>
                            </li>
                        </template>
                    </template>
                </ul>
                <!-- Right Side Of Navbar -->
                <ul class="navbar-nav ms-auto">
                    <!-- Authentication Links -->
                    <li v-if="!isAuthenticated" class="nav-item">
                        <a
                            class="nav-link"
                            :href="route('admin.login')"
                            test-data-id="nav-item-login"
                            >Σύνδεση</a
                        >
                    </li>
                    <li v-else class="nav-item dropdown">
                        <a
                            id="navbarDropdown"
                            class="nav-link dropdown-toggle"
                            href="#"
                            role="button"
                            test-data-id="navbar-dropdown"
                            data-bs-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                        >
                            {{ user?.name }} <span class="caret"></span>
                        </a>
                        <div
                            class="dropdown-menu dropdown-menu-right"
                            aria-labelledby="navbarDropdown"
                        >
                            <a
                                class="dropdown-item"
                                :href="
                                    route(
                                        'admin.user.change_password',
                                        user?.id,
                                    )
                                "
                                test-data-id="navbar-item-change_password"
                            >
                                Αλλαγή κωδικού
                            </a>
                            <a
                                class="dropdown-item"
                                :href="route('admin.logout')"
                                test-data-id="navbar-item-logout"
                                onclick="
                                    event.preventDefault();
                                    document
                                        .getElementById('logout-form')
                                        .submit();
                                "
                            >
                                Αποσύνδεση
                            </a>
                            <form
                                id="logout-form"
                                :action="route('admin.logout')"
                                method="POST"
                                style="display: none"
                            >
                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="csrfToken"
                                />
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</template>
