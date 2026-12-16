<script setup lang="ts">
import { computed } from "vue";
import { csrfToken, useSharedProps, type CasIdentity } from "@/shared";
import { route } from "ziggy-js";

const shared = useSharedProps();

// Το `cas` το περνάνε ρητά μόνο οι δημόσιες σελίδες (δες shared.ts) — αν
// λείπει, η navbar δείχνει τον επισκέπτη, όπως χωρίς ταυτότητα CAS.
const fallbackCas: CasIdentity = {
    authenticated: false,
    has_identity: false,
    name: "",
};
const cas = computed(() => shared.value.cas ?? fallbackCas);

// Ίδιοι έλεγχοι με το inc/navbar.blade.php: dropdown μόνο αν υπάρχει
// ταυτότητα (σχολείο ή εκπαιδευτικός), αλλιώς σύνδεση.
const showIdentity = computed(
    () => cas.value.authenticated && cas.value.has_identity,
);

// Το CSRF token υπάρχει ήδη στο root template, όπως το περνούσε το @csrf
const token = csrfToken();
</script>

<template>
    <nav class="navbar navbar-expand-md navbar-dark navbar-laravel bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" :href="route('index')">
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
                <ul class="navbar-nav me-auto"></ul>
                <!-- Right Side Of Navbar -->
                <ul class="navbar-nav ms-auto">
                    <!-- Authentication Links -->
                    <li v-if="showIdentity" class="nav-item dropdown">
                        <a
                            id="navbarDropdown"
                            class="nav-link dropdown-toggle"
                            href="#"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-haspopup="true"
                            aria-expanded="false"
                        >
                            {{ cas.name }}
                            <span class="caret"></span>
                        </a>
                        <div
                            class="dropdown-menu dropdown-menu-right"
                            aria-labelledby="navbarDropdown"
                        >
                            <a
                                class="dropdown-item"
                                :href="route('logout')"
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
                                :action="route('logout')"
                                method="GET"
                                style="display: none"
                            >
                                <input
                                    type="hidden"
                                    name="_token"
                                    :value="token"
                                />
                            </form>
                        </div>
                    </li>
                    <li v-else class="nav-item">
                        <a
                            class="nav-link"
                            :href="route('login')"
                            test-data-id="nav-item-login"
                            >Σύνδεση</a
                        >
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</template>
