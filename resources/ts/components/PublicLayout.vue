<script setup lang="ts">
import PublicNavbar from "./PublicNavbar.vue";
import FlashMessages from "./FlashMessages.vue";
import Footer from "./Footer.vue";
</script>

<!--
    Ίδιο markup με το resources/views/layouts/app.blade.php.
    Το id="app" το δίνει πλέον το root template του Inertia.
-->
<template>
    <PublicNavbar />
    <div class="container-fluid flex-shrink-0">
        <main class="py-4">
            <FlashMessages />
            <slot />
        </main>
    </div>
    <Footer />
</template>
