<script setup lang="ts">
import { Footer, Header } from './layouts'
</script>

<template>
    <div class="relative min-h-screen overflow-hidden">
        <Header />

        <div class="relative z-10 flex flex-1 flex-col justify-center lg:px-0 lg:py-0">
            <slot />
        </div>

        <Footer />
    </div>
</template>
