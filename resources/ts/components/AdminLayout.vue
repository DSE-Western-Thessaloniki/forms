<script setup lang="ts">
import AdminNavbar from "./AdminNavbar.vue";
import FlashMessages from "./FlashMessages.vue";
import Footer from "./Footer.vue";
</script>

<!--
    Ίδιο markup με το resources/views/layouts/admin/app.blade.php.
    Το id="app" το δίνει πλέον το root template του Inertia.
-->
<template>
    <AdminNavbar />
    <div class="container-fluid flex-shrink-0">
        <main class="py-4">
            <FlashMessages />
            <slot />
        </main>
    </div>
    <Footer />
</template>
